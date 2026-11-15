<?php

namespace Database\Factories;

use App\Models\MsBastItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MsBastItem> */
class MsBastItemFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['code' => fake()->unique()->numerify('BI####'), 'question' => fake()->sentence(), 'allow_photo' => false];
    }
}
