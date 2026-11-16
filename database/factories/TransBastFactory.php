<?php

namespace Database\Factories;

use App\Models\MsStatus;
use App\Models\TransBast;
use App\Models\TransProjectHd;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransBast> */
class TransBastFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('BAST/'.now()->format('y/m').'/####'),
            'transaction_date' => today()->toDateString(),
            'ref_type' => 'project',
            'ref_id' => TransProjectHd::factory(),
            'client_id' => fn (array $attributes): int => TransProjectHd::query()->findOrFail($attributes['ref_id'])->client_id,
            'work_name' => fake()->sentence(4),
            'period_start' => today()->subMonth()->toDateString(),
            'period_end' => today()->toDateString(),
            'work_report' => fake()->sentence(),
            'place' => 'Tangerang Selatan',
            'handover_by' => fn (array $attributes): int => TransProjectHd::query()->findOrFail($attributes['ref_id'])->pic_employee_id,
            'receiver_name' => fake()->name(),
            'receiver_position' => fake()->jobTitle(),
            'status_id' => MsStatus::query()->where('type', 'bast')->where('code', 'draft')->firstOrFail()->id,
        ];
    }
}
