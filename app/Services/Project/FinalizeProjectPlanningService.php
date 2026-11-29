<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\PlanningStatus;
use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use App\Services\SalesOrder\CheckTermReadyToBillService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Paket B (KS-11, KS-12): mengunci planning Draft sebagai baseline dan membuat tahap
 * pelaksanaan dari planning, dalam satu transaksi.
 */
class FinalizeProjectPlanningService
{
    public function __construct(
        private RecalculateProjectProgressService $recalculate,
        private CheckTermReadyToBillService $checkTerms,
        private CompleteProjectService $complete,
    ) {}

    public function execute(TransProjectPlanningHd $planning): TransProjectPlanningHd
    {
        return DB::transaction(function () use ($planning): TransProjectPlanningHd {
            [$order, $project] = ProjectMutation::lockProject($planning->project);
            ProjectMutation::ensureRunning($project);
            $planning = TransProjectPlanningHd::query()->with('status')->lockForUpdate()->findOrFail($planning->getKey());

            if ($planning->status?->code !== PlanningStatus::Draft->value) {
                throw new DomainException('Planning sudah difinalisasi.');
            }

            $isRevision = $project->stages()->exists();
            if ($isRevision && $planning->version <= 1) {
                throw new DomainException('Project sudah memiliki tahap pelaksanaan.');
            }

            $missing = $this->missingRequirements($planning, $project);
            if ($missing !== []) {
                throw ValidationException::withMessages(['planning' => $missing]);
            }

            $planning->update([
                'status_id' => ProjectMutation::statusId(PlanningStatus::type()->value, PlanningStatus::Final->value),
                'finalized_at' => now(),
                'finalized_by' => auth()->id(),
            ]);

            if ($isRevision) {
                $summary = $this->syncRevision($planning, $project);
                $progress = $this->recalculate->execute($project);
                ProjectMutation::record($project, null, ProjectMonitoringLogType::Planning, $project->status_id, $project->status_id, $progress,
                    sprintf('Revisi planning versi %d difinalisasi: %s', $planning->version, $summary));
                $this->checkTerms->execute($order, $progress['after']);
                $this->complete->execute($project);

                return $planning->refresh();
            }

            $draftStageStatus = ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Draft->value);
            $stages = $planning->stages()->get();

            $executionIds = [];

            // Urutan datar: tahap induk selalu dibuat sebelum sub-pekerjaannya, sehingga parent_id bisa dipetakan.
            foreach ($stages as $stage) {
                $executionIds[$stage->id] = $project->stages()->create([
                    'parent_id' => $stage->parent_id !== null ? $executionIds[$stage->parent_id] ?? null : null,
                    'planning_dt_id' => $stage->id,
                    'project_workflow_id' => $stage->project_workflow_id,
                    'sequence' => $stage->sequence,
                    'work_name' => $stage->work_name,
                    'work_detail' => $stage->work_detail,
                    'progress_weight' => $stage->progress_weight,
                    'start_date' => $stage->start_date,
                    'end_date' => $stage->end_date,
                    'editable' => true,
                    'status_id' => $draftStageStatus,
                ])->id;
            }

            $progress = $this->recalculate->execute($project);
            ProjectMutation::record($project, null, ProjectMonitoringLogType::Planning, $project->status_id, $project->status_id, $progress,
                sprintf('Planning versi %d difinalisasi; %d tahap pelaksanaan dibuat.', $planning->version, $stages->count()));
            $this->checkTerms->execute($order, $progress['after']);

            return $planning->refresh();
        });
    }

    /**
     * Revisi difinalisasi: tahap pelaksanaan disesuaikan dengan revisi (06 §6.2). Baris dicocokkan lewat
     * `revised_from_id` → tahap pelaksanaan yang `planning_dt_id`-nya baris versi sebelumnya. Status centang,
     * tanggal selesai, dan kunci invoice baris yang cocok dipertahankan. Ditolak bila revisi menghapus baris
     * yang sudah selesai atau ditagih, atau mengubah bobot tahap yang sudah ditagih.
     *
     * @return string Ringkasan perubahan untuk log monitoring.
     */
    private function syncRevision(TransProjectPlanningHd $planning, TransProjectHd $project): string
    {
        $planningStages = $planning->stages()->get();
        $executions = $project->stages()->lockForUpdate()->get();
        $executionByPlanning = $executions->keyBy('planning_dt_id');
        $draftStatus = ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Draft->value);

        $matched = [];
        foreach ($planningStages as $stage) {
            $execution = $stage->revised_from_id !== null ? $executionByPlanning->get($stage->revised_from_id) : null;
            if ($execution !== null) {
                $matched[$stage->id] = $execution;
            }
        }

        $problems = [];
        $matchedIds = collect($matched)->map->id;
        $removed = $executions->reject(fn (TransProjectDt $execution): bool => $matchedIds->contains($execution->id));
        foreach ($removed as $execution) {
            if ($execution->isChecked() || $execution->isLocked()) {
                $problems[] = sprintf('"%s" sudah %s sehingga tidak boleh dihapus di revisi.', $execution->work_name, $execution->isLocked() ? 'ditagih' : 'selesai');
            }
        }

        foreach ($planningStages as $stage) {
            $execution = $matched[$stage->id] ?? null;
            if ($execution !== null && $execution->isLocked() && $stage->parent_id === null && (int) $execution->progress_weight !== (int) $stage->progress_weight) {
                $problems[] = sprintf('Bobot "%s" sudah ditagih sehingga tidak boleh diubah (%d%% → %d%%).', $stage->work_name, $execution->progress_weight, $stage->progress_weight);
            }
        }

        if ($problems !== []) {
            throw ValidationException::withMessages(['planning' => $problems]);
        }

        // Unique (project_hd_id, sequence) juga mengenai baris terhapus: pindahkan semua ke angka sementara dulu.
        $temporary = (int) $project->stages()->withTrashed()->max('sequence') + $project->stages()->withTrashed()->count();
        foreach ($project->stages()->withTrashed()->pluck('id') as $id) {
            TransProjectDt::withTrashed()->whereKey($id)->update(['sequence' => ++$temporary]);
        }

        foreach ($removed as $execution) {
            $execution->delete();
        }

        $executionIds = [];
        $created = 0;
        foreach ($planningStages as $stage) {
            $attributes = [
                'parent_id' => $stage->parent_id !== null ? $executionIds[$stage->parent_id] ?? null : null,
                'planning_dt_id' => $stage->id,
                'project_workflow_id' => $stage->project_workflow_id,
                'sequence' => $stage->sequence,
                'work_name' => $stage->work_name,
                'work_detail' => $stage->work_detail,
                'progress_weight' => $stage->parent_id !== null ? 0 : $stage->progress_weight,
                'start_date' => $stage->start_date,
                'end_date' => $stage->end_date,
            ];

            $execution = $matched[$stage->id] ?? null;
            if ($execution !== null) {
                // Muat ulang: sequence di DB sudah angka sementara, sedangkan model di memori masih memegang angka lama.
                $execution->refresh()->update($attributes);
            } else {
                $execution = $project->stages()->create([...$attributes, 'editable' => true, 'status_id' => $draftStatus]);
                $created++;
            }

            $executionIds[$stage->id] = $execution->id;
        }

        // Status tahap induk mengikuti sub-pekerjaannya setelah struktur berubah.
        $project->stages()->whereNotNull('parent_id')->get()->unique('parent_id')
            ->each(fn (TransProjectDt $child) => StageTree::syncParentCompletion($child));

        return sprintf('%d baris disesuaikan, %d ditambah, %d dihapus.', count($matched), $created, $removed->count());
    }

    /**
     * Satu sumber aturan kelengkapan finalisasi (KS-11), dipakai juga halaman Planning
     * untuk daftar masalah. Kosong berarti siap difinalisasi.
     *
     * @return list<string>
     */
    public function missingRequirements(TransProjectPlanningHd $planning, ?TransProjectHd $project = null): array
    {
        $project ??= $planning->project;
        $stages = $planning->stages()->get();

        if ($stages->isEmpty()) {
            return ['Planning harus memiliki minimal satu tahap.'];
        }

        $messages = [];
        $total = (int) $stages->whereNull('parent_id')->sum('progress_weight');
        if ($total !== 100) {
            $messages[] = sprintf('Total bobot %d%%, harus 100%%.', $total);
        }

        $projectStart = $project->start_date->toDateString();
        $projectEnd = $project->end_date->toDateString();
        $numbers = TransProjectPlanningDt::displayNumbers($stages);
        $parentIds = $stages->whereNotNull('parent_id')->pluck('parent_id')->unique();

        $undated = [];

        // Tanggal hanya diperiksa di baris daun; tanggal tahap yang punya sub-pekerjaan dihitung dari sub-pekerjaannya.
        foreach ($stages->values() as $index => $stage) {
            /** @var TransProjectPlanningDt $stage */
            if ($parentIds->contains($stage->id)) {
                continue;
            }

            $number = $numbers[$stage->id] ?? (string) ($index + 1);

            if ($stage->start_date === null || $stage->end_date === null) {
                $undated[$index] = $number;

                continue;
            }

            if ($stage->end_date->lt($stage->start_date)) {
                $messages[] = sprintf('Tanggal Selesai pada tahap %s sebelum Tanggal Mulai.', $number);
            }

            foreach (['start_date' => 'Tanggal Mulai', 'end_date' => 'Tanggal Selesai'] as $field => $label) {
                $date = $stage->{$field}->toDateString();
                if ($date < $projectStart || $date > $projectEnd) {
                    $messages[] = sprintf('%s pada tahap %s berada di luar periode project.', $label, $number);
                }
            }
        }

        if ($undated !== []) {
            $messages[] = sprintf('Tahap %s belum punya tanggal.', $this->positionRanges($undated));
        }

        return $messages;
    }

    /**
     * Ringkas baris berurutan menjadi rentang nomor tampilan, mis. baris 0, 1, 2, 5 bernomor 1.1, 1.2, 2, 4
     * → "1.1–2, 4". Kunci = posisi baris dalam urutan datar, nilai = nomor tampilan.
     *
     * @param  array<int, string>  $positions
     */
    private function positionRanges(array $positions): string
    {
        $ranges = [];
        $start = $previous = null;

        foreach ([...array_keys($positions), null] as $position) {
            if ($position !== null && $previous !== null && $position === $previous + 1) {
                $previous = $position;

                continue;
            }

            if ($start !== null) {
                $ranges[] = $start === $previous ? $positions[$start] : $positions[$start].'–'.$positions[$previous];
            }

            $start = $previous = $position;
        }

        return implode(', ', $ranges);
    }
}
