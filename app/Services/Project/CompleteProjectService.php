<?php

namespace App\Services\Project;

use App\Enums\Status\OrderCloseReason;
use App\Enums\Status\OrderStatus;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\TermStatus;
use App\Models\TransProjectHd;
use Illuminate\Support\Facades\DB;

class CompleteProjectService
{
    public function execute(TransProjectHd $project): void
    {
        DB::transaction(function () use ($project): void {
            [$order, $project] = ProjectMutation::lockProject($project);
            $status = ProjectStatus::from($project->status->code);

            if (in_array($status, [ProjectStatus::Blocked, ProjectStatus::Cancelled], true)) {
                return;
            }

            $target = $project->progress_percentage === 100 ? ProjectStatus::Completed : ProjectStatus::OnProgress;
            if ($status !== $target) {
                $project->update(['status_id' => ProjectMutation::statusId(ProjectStatus::type()->value, $target->value)]);
            }

            if ($target !== ProjectStatus::Completed || $order->status?->code !== OrderStatus::Open->value) {
                return;
            }

            $terms = $order->terms()->lockForUpdate()->get(['id', 'status_id']);
            $paidStatusId = ProjectMutation::statusId(TermStatus::type()->value, TermStatus::Paid->value);

            if ($terms->isNotEmpty() && $terms->every(fn ($term): bool => (int) $term->status_id === $paidStatusId)) {
                $order->update([
                    'status_id' => ProjectMutation::statusId(OrderStatus::type()->value, OrderStatus::Closed->value),
                    'close_reason' => OrderCloseReason::Completed->value,
                    'close_notes' => null,
                ]);
            }
        });
    }
}
