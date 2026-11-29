<?php

namespace App\Services\Project;

use App\Enums\Status\PlanningStatus;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Salin planning dari project Konstruksi lain (06 §6.4): tahap, sub-pekerjaan, bobot, poin, dan catatan.
 * Tanggal digeser sejauh selisih tanggal mulai kedua project, lalu dipotong ke periode project tujuan.
 * Isi planning Draft tujuan diganti seluruhnya.
 */
class CopyProjectPlanningService
{
    public function __construct(private SaveProjectPlanningService $save) {}

    public function execute(TransProjectPlanningHd $target, TransProjectHd $sourceProject): int
    {
        $source = $sourceProject->finalPlanning()->first() ?? $sourceProject->planning()->first();
        if ($source === null || $source->is($target)) {
            throw new DomainException('Project sumber tidak punya planning lain untuk disalin.');
        }

        $targetProject = $target->project;
        if (! $sourceProject->isConstruction() || $sourceProject->projectType?->category !== $targetProject->projectType?->category) {
            throw new DomainException('Hanya planning project Konstruksi yang bisa disalin.');
        }

        $shift = (int) CarbonImmutable::parse($sourceProject->start_date)->diffInDays(CarbonImmutable::parse($targetProject->start_date), false);
        $periodStart = CarbonImmutable::parse($targetProject->start_date);
        $periodEnd = CarbonImmutable::parse($targetProject->end_date);
        $clamp = fn (?CarbonImmutable $date): ?string => $date?->addDays($shift)->max($periodStart)->min($periodEnd)->toDateString();

        return DB::transaction(function () use ($target, $source, $clamp): int {
            $target = TransProjectPlanningHd::query()->with('status')->lockForUpdate()->findOrFail($target->getKey());
            if ($target->status?->code !== PlanningStatus::Draft->value) {
                throw new DomainException('Planning final tidak dapat diubah.');
            }

            foreach ($target->stages()->whereNull('parent_id')->get() as $stage) {
                $this->save->deleteStage($target, $stage);
            }

            $parentIds = [];
            $count = 0;
            foreach ($source->stages()->get() as $stage) {
                /** @var TransProjectPlanningDt $stage */
                $copy = $this->save->saveStage($target, [
                    'parent_id' => $stage->parent_id !== null ? $parentIds[$stage->parent_id] ?? null : null,
                    'work_name' => $stage->work_name,
                    'progress_weight' => $stage->progress_weight,
                    'start_date' => $clamp($stage->start_date !== null ? CarbonImmutable::parse($stage->start_date) : null),
                    'end_date' => $clamp($stage->end_date !== null ? CarbonImmutable::parse($stage->end_date) : null),
                    'work_detail' => $stage->work_detail,
                    'notes' => $stage->notes,
                ]);

                if ($stage->parent_id === null) {
                    $parentIds[$stage->id] = $copy->id;
                }
                $count++;
            }

            return $count;
        });
    }
}
