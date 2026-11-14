<?php

namespace Database\Factories;

use App\Enums\Status\ProjectIssueStatus;
use App\Models\MsStatus;
use App\Models\TransProjectHd;
use App\Models\TransProjectIssue;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TransProjectIssue> */
class TransProjectIssueFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'project_hd_id' => TransProjectHd::factory(),
            'issue_date' => today()->toDateString(),
            'description' => fake()->sentence(),
            'status_id' => MsStatus::query()
                ->where('type', ProjectIssueStatus::type()->value)
                ->where('code', ProjectIssueStatus::Open->value)
                ->firstOrFail()->id,
        ];
    }
}
