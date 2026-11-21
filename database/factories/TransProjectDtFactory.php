<?php

namespace Database\Factories;

use App\Models\MsProjectWorkflow;
use App\Models\MsStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransProjectDt>
 */
class TransProjectDtFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_hd_id' => TransProjectHd::factory(),
            'project_workflow_id' => MsProjectWorkflow::query()->firstOrFail()->id,
            'sequence' => 1,
            'work_name' => 'Tahap Contoh',
            'work_detail' => [fake()->sentence(), fake()->sentence()],
            'progress_weight' => 100,
            'status_id' => MsStatus::query()->where('type', 'project_dt')->where('code', 'draft')->firstOrFail()->id,
            'editable' => true,
        ];
    }

    /**
     * Tahap Konstruksi yang sudah dicentang selesai.
     */
    public function checked(): static
    {
        return $this->state(fn (): array => [
            'status_id' => MsStatus::query()->where('type', 'project_dt')->where('code', 'completed')->firstOrFail()->id,
            'checked_at' => now()->toDateString(),
            'checked_by' => User::factory(),
        ]);
    }
}
