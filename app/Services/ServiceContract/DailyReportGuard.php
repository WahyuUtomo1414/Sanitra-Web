<?php

namespace App\Services\ServiceContract;

use App\Enums\RoleName;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Models\TransServiceContract;
use App\Models\TransServiceDailyHd;
use App\Models\TransServicePeriod;
use App\Models\User;
use DomainException;

/**
 * Penjaga bersama Lembar Kerja Harian: layanan tidak ditangguhkan, periode masih berjalan, dan pemilik lembar.
 */
final class DailyReportGuard
{
    /** Batas pengisian LKH untuk tanggal yang terlewat (pertanyaan terbuka Q3, bawaan 3 hari). */
    public const MAX_BACKDATE_DAYS = 3;

    public static function ensureServiceRunning(TransServiceContract $contract): void
    {
        $contract->loadMissing(['status', 'project.status']);

        if ($contract->status?->code !== ServiceContractStatus::Active->value) {
            throw new DomainException('Kontrak layanan tidak aktif.');
        }

        match ($contract->project?->status?->code) {
            ProjectStatus::OnProgress->value => null,
            ProjectStatus::Blocked->value => throw new DomainException('Layanan sedang ditangguhkan. LKH tidak dapat diisi.'),
            default => throw new DomainException('Project tidak sedang berjalan.'),
        };
    }

    public static function ensurePeriodRunning(TransServicePeriod $period): void
    {
        $period->loadMissing('status');

        match ($period->status?->code) {
            ServicePeriodStatus::Running->value => null,
            ServicePeriodStatus::Closed->value => throw new DomainException('Periode layanan sudah ditutup. LKH tidak dapat diubah.'),
            default => throw new DomainException('Periode layanan belum dimulai.'),
        };
    }

    public static function isSuperAdmin(?User $user): bool
    {
        return (bool) $user?->hasRole(RoleName::SuperAdmin->value);
    }

    public static function ensureOwner(TransServiceDailyHd $report, ?User $user): void
    {
        if (self::isSuperAdmin($user)) {
            return;
        }

        if ($user?->employee_id === null || (int) $user->employee_id !== (int) $report->operator_employee_id) {
            throw new DomainException('LKH hanya dapat diubah oleh operator yang mengisinya.');
        }
    }
}
