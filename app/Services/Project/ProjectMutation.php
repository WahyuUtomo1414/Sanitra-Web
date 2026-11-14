<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\ProjectStatus;
use App\Models\MsStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use DomainException;

final class ProjectMutation
{
    /** @return array{TransSalesOrderHd, TransProjectHd} */
    public static function lockProject(TransProjectHd $project): array
    {
        $order = TransSalesOrderHd::query()->lockForUpdate()->findOrFail($project->order_hd_id);

        return [$order, $order->project()->lockForUpdate()->findOrFail($project->id)];
    }

    public static function ensureRunning(TransProjectHd $project): void
    {
        match ($project->status?->code) {
            ProjectStatus::OnProgress->value => null,
            ProjectStatus::Blocked->value => throw new DomainException('Project sedang terkendala. Selesaikan kendala sebelum mengubah tahap.'),
            default => throw new DomainException('Project tidak sedang berjalan.'),
        };
    }

    public static function statusId(string $type, string $code): int
    {
        return (int) MsStatus::query()->where('type', $type)->where('code', $code)->where('active', true)->firstOrFail()->id;
    }

    /** @param array{before: int, after: int} $progress */
    public static function record(TransProjectHd $project, ?TransProjectDt $stage, ProjectMonitoringLogType $type, int $before, int $after, array $progress, ?string $notes): void
    {
        $project->monitoring()->create([
            'project_dt_id' => $stage?->id,
            'status_before_id' => $before,
            'status_after_id' => $after,
            'log_type' => $type,
            'progress_before' => $progress['before'],
            'progress_after' => $progress['after'],
            'notes' => $notes,
            'created_by' => auth()->id(),
        ]);
    }

    public static function recordIssueTransition(TransProjectHd $project, ProjectStatus $status, string $notes): void
    {
        $before = $project->status_id;
        $after = self::statusId(ProjectStatus::type()->value, $status->value);
        $project->update(['status_id' => $after]);

        self::record($project, null, ProjectMonitoringLogType::Status, $before, $after, [
            'before' => $project->progress_percentage,
            'after' => $project->progress_percentage,
        ], $notes);
    }
}
