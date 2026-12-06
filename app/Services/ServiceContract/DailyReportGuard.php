<?php

namespace App\Services\ServiceContract;

use App\Enums\RoleName;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Models\TransServiceContract;
use App\Models\TransServiceDailyHd;
use App\Models\TransServicePeriod;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;

/**
 * Penjaga bersama Lembar Kerja Harian: layanan tidak ditangguhkan, periode masih berjalan, dan pemilik lembar.
 */
final class DailyReportGuard
{
    public const PAST_DATE_MESSAGE = 'LKH hanya dapat diisi pada hari yang sama. Tanggal yang sudah lewat tidak dapat diisi.';

    /**
     * LKH hanya diisi pada tanggalnya sendiri (keputusan pemilik project, 6 Desember 2026): tidak boleh mundur atau maju.
     * Hari layanan yang terlewat dibiarkan tanpa LKH.
     */
    public static function ensureToday(CarbonInterface $date): void
    {
        if ($date->isSameDay(today())) {
            return;
        }

        throw new DomainException($date->isAfter(today())
            ? 'LKH tidak dapat diisi untuk tanggal yang akan datang.'
            : self::PAST_DATE_MESSAGE);
    }

    /**
     * Draft yang tanggalnya sudah lewat tidak dapat diisi atau dikirim lagi. LKH Ditolak tetap boleh diperbaiki karena
     * isinya sudah dikirim tepat waktu.
     */
    public static function isFillingClosed(TransServiceDailyHd $report): bool
    {
        return $report->statusEnum() === ServiceDailyStatus::Draft && ! $report->report_date->isToday();
    }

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
