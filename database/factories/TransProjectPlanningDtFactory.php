<?php

namespace Database\Factories;

use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransProjectPlanningDt> */
class TransProjectPlanningDtFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'planning_hd_id' => TransProjectPlanningHd::factory(),
            'project_workflow_id' => null,
            'sequence' => 1,
            'work_name' => 'Tahap Planning Contoh',
            'work_detail' => [fake()->sentence()],
            'progress_weight' => 100,
            'start_date' => null,
            'end_date' => null,
        ];
    }
}
