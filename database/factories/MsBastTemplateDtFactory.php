<?php

namespace Database\Factories;

use App\Models\MsBastItem;
use App\Models\MsBastTemplate;
use App\Models\MsBastTemplateDt;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MsBastTemplateDt> */
class MsBastTemplateDtFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'template_id' => MsBastTemplate::factory(),
            'bast_item_id' => MsBastItem::factory(),
            'sequence' => 1,
            'is_required' => true,
        ];
    }
}
