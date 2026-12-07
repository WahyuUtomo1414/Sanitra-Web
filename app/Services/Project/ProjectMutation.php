<?php

namespace App\Services\Project;

use App\Enums\ProjectMonitoringLogType;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\TermStatus;
use App\Models\MsStatus;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use DomainException;
use Illuminate\Database\Eloquent\Builder;

final class ProjectMutation
{
    public const FUTURE_COMPLETION_MESSAGE = 'Tanggal selesai tidak boleh di masa depan.';

    /** Tanggal selesai di masa depan hanya boleh saat saklar uji `sanitra.allow_future_completion_date` aktif. */
    public static function allowsFutureCompletionDate(): bool
    {
        return (bool) config('sanitra.allow_future_completion_date');
    }

    /** @return list<string> */
    public static function completedDateRules(): array
    {
        return self::allowsFutureCompletionDate()
            ? ['nullable', 'date']
            : ['nullable', 'date', 'before_or_equal:today'];
    }

    /** Batas kalender: akhir hari ini, atau tanpa batas saat saklar uji aktif. */
    public static function completedDateMax(): ?string
    {
        return self::allowsFutureCompletionDate() ? null : today()->endOfDay()->toDateTimeString();
    }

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

    /**
     * Progres tidak boleh turun di bawah ambang termin yang sudah Lunas (keputusan pemilik project, 6 Desember 2026),
     * termasuk lewat override. Dipanggil setelah progres dihitung ulang di dalam transaksi, sehingga penolakan ini
     * membatalkan seluruh perubahan.
     *
     * @param  array{before: int, after: int}  $progress
     */
    public static function ensureNotBelowPaidTerms(TransSalesOrderHd $order, array $progress): void
    {
        if ($progress['after'] >= $progress['before']) {
            return;
        }

        $paidThreshold = $order->terms()
            ->whereHas('status', fn (Builder $query): Builder => $query
                ->where('type', TermStatus::type()->value)
                ->where('code', TermStatus::Paid->value))
            ->max('progress_threshold');

        if ($paidThreshold !== null && $progress['after'] < (int) $paidThreshold) {
            throw new DomainException(sprintf(
                'Termin dengan progres %d%% sudah lunas, sehingga progres project tidak boleh turun di bawah %d%% (perubahan ini membuatnya %d%%).',
                $paidThreshold, $paidThreshold, $progress['after'],
            ));
        }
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
