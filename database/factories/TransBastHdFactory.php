<?php

namespace Database\Factories;

use App\Models\MsBastTemplate;
use App\Models\MsStatus;
use App\Models\TransBastHd;
use App\Models\TransProjectHd;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransBastHd> */
class TransBastHdFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('BAST/'.now()->format('y/m').'/####'),
            'transaction_date' => today()->toDateString(),
            'ref_type' => 'project',
            'ref_id' => TransProjectHd::factory(),
            'template_id' => MsBastTemplate::factory(),
            'client_id' => fn (array $attributes): int => TransProjectHd::query()->findOrFail($attributes['ref_id'])->client_id,
            'handover_by' => fn (array $attributes): int => TransProjectHd::query()->findOrFail($attributes['ref_id'])->pic_employee_id,
            'receiver_name' => fake()->name(),
            'receiver_position' => fake()->jobTitle(),
            'status_id' => MsStatus::query()->where('type', 'bast')->where('code', 'draft')->firstOrFail()->id,
        ];
    }
}
