<?php

namespace Database\Factories;

use App\Models\MsBastItem;
use App\Models\TransBastDt;
use App\Models\TransBastHd;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransBastDt> */
class TransBastDtFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'bast_hd_id' => TransBastHd::factory(),
            'bast_item_id' => MsBastItem::factory(),
            'sequence' => 1,
            'question' => fake()->sentence(),
            'is_required' => true,
            'allow_photo' => false,
        ];
    }
}
