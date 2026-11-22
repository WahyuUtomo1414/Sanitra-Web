<?php

namespace Database\Factories;

use App\Enums\Status\PlanningStatus;
use App\Models\MsStatus;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransProjectPlanningHd> */
class TransProjectPlanningHdFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'project_hd_id' => TransProjectHd::factory(),
            'version' => 1,
            'status_id' => MsStatus::query()
                ->where('type', PlanningStatus::type()->value)
                ->where('code', PlanningStatus::Draft->value)
                ->firstOrFail()->id,
        ];
    }

    /**
     * Planning Draft berisi dua tahap (bobot 40 dan 60, total 100) yang tanggalnya
     * membagi periode project menjadi dua bagian.
     */
    public function withStages(): static
    {
        return $this->afterCreating(function (TransProjectPlanningHd $planning): void {
            $project = $planning->project;
            $start = $project->start_date->copy();
            $end = $project->end_date->copy();
            $middle = $start->copy()->addDays(intdiv((int) $start->diffInDays($end), 2));

            TransProjectPlanningDt::factory()->for($planning, 'planning')->create([
                'sequence' => 1,
                'progress_weight' => 40,
                'start_date' => $start->toDateString(),
                'end_date' => $middle->toDateString(),
            ]);
            TransProjectPlanningDt::factory()->for($planning, 'planning')->create([
                'sequence' => 2,
                'progress_weight' => 60,
                'start_date' => $middle->toDateString(),
                'end_date' => $end->toDateString(),
            ]);
        });
    }
}
