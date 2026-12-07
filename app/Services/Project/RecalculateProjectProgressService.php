<?php

namespace App\Services\Project;

use App\Enums\Status\ProjectStageStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use Illuminate\Support\Facades\DB;

class RecalculateProjectProgressService
{
    /**
     * Konsultan/Konstruksi: jumlah bobot tahap selesai. Support Service: periode ditutup ÷ jumlah periode kontrak.
     *
     * @return array{before: int, after: int}
     */
    public function execute(TransProjectHd $project): array
    {
        return DB::transaction(function () use ($project): array {
            [, $project] = ProjectMutation::lockProject($project);
            $before = $project->progress_percentage;

            if ($project->isSupportService()) {
                $contract = $project->serviceContract;
                $after = $contract === null || $contract->period_count === 0
                    ? 0
                    : intdiv($contract->closedPeriodCount() * 100, $contract->period_count);

                $project->update(['progress_percentage' => $after, 'progress_exact' => $after]);

                return ['before' => $before, 'after' => $after];
            }

            $completedId = ProjectMutation::statusId(ProjectStageStatus::type()->value, ProjectStageStatus::Completed->value);

            $after = $project->isConstruction()
                ? $this->constructionProgress($project, $completedId)
                : (int) $project->stages()->where('status_id', $completedId)->sum('progress_weight');

            // Konsultan memakai nilai bulat yang sama, jadi progress_exact dihitung setelah kolom bulat diisi.
            $project->progress_percentage = $after;
            $project->progress_exact = $project->computeExactProgress();
            $project->save();

            return ['before' => $before, 'after' => $after];
        });
    }

    /**
     * Konstruksi (K6): Σ bobot efektif baris daun yang selesai, dibulatkan ke bawah agar termin tidak siap
     * tagih sebelum waktunya. Dibulatkan 6 desimal dulu supaya 33,33…×3 tetap 100, bukan 99.
     * Project lama yang datar (tanpa sub-pekerjaan) menghasilkan angka yang sama dengan rumus lama.
     */
    private function constructionProgress(TransProjectHd $project, int $completedId): int
    {
        $stages = $project->stages()->get(['id', 'parent_id', 'progress_weight', 'status_id']);
        $weights = TransProjectDt::effectiveWeights($stages);

        $total = $stages
            ->filter(fn (TransProjectDt $stage): bool => (int) $stage->status_id === $completedId)
            ->sum(fn (TransProjectDt $stage): float => $weights[$stage->id] ?? 0.0);

        return min(100, (int) floor(round($total, 6)));
    }
}
