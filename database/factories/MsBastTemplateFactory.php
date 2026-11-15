<?php

namespace Database\Factories;

use App\Models\MsBastTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MsBastTemplate> */
class MsBastTemplateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['code' => fake()->unique()->numerify('TPL####'), 'name' => fake()->words(3, true), 'document_title' => 'Berita Acara Serah Terima'];
    }
}
