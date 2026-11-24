<?php

namespace App\Services\ServiceContract;

use App\Enums\Status\ServicePeriodStatus;
use App\Models\TransSalesTerm;
use App\Models\TransServiceContract;
use App\Services\Project\ProjectMutation;
use App\Services\Quotation\TermScheduleRules;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Aturan tanggal kontrak Support Service: pelaksanaan mulai tanggal 1, berakhir di akhir bulan,
 * minimal 12 bulan, dan satu periode bulan kalender per termin bulanan SO.
 */
final class ServicePeriodPlanner
{
    /** Pengingat perpanjangan dikirim sekian bulan sebelum kontrak berakhir. */
    public const RENEWAL_REMINDER_MONTHS = 3;

    public static function monthCount(CarbonImmutable $start, CarbonImmutable $end): int
    {
        return (($end->year - $start->year) * 12) + ($end->month - $start->month) + 1;
    }

    /**
     * Validasi tanggal kontrak dan kembalikan jumlah bulan.
     */
    public static function validateDates(CarbonImmutable $contractDate, CarbonImmutable $start, CarbonImmutable $end): int
    {
        if ($start->day !== 1) {
            throw ValidationException::withMessages(['start_date' => 'Pelaksanaan wajib dimulai tanggal 1.']);
        }

        if ($start->lt($contractDate->startOfMonth())) {
            throw ValidationException::withMessages(['start_date' => 'Pelaksanaan tidak boleh dimulai sebelum bulan tanggal kontrak.']);
        }

        if (! $end->isSameDay($end->endOfMonth())) {
            throw ValidationException::withMessages(['end_date' => 'Akhir pelaksanaan wajib tanggal terakhir bulan.']);
        }

        if ($end->lte($start)) {
            throw ValidationException::withMessages(['end_date' => 'Akhir pelaksanaan harus setelah tanggal mulai.']);
        }

        $months = self::monthCount($start, $end);

        if ($months < TermScheduleRules::MIN_MONTHLY_TERMS) {
            throw ValidationException::withMessages(['end_date' => 'Masa kontrak minimal 12 bulan.']);
        }

        return $months;
    }

    public static function renewalReminderDate(CarbonImmutable $end): CarbonImmutable
    {
        return $end->subMonthsNoOverflow(self::RENEWAL_REMINDER_MONTHS);
    }

    /**
     * Termin SO urut sequence; jumlahnya wajib sama dengan jumlah bulan kontrak.
     *
     * @return Collection<int, TransSalesTerm>
     */
    public static function orderTerms(TransServiceContract $contract, int $months): Collection
    {
        $terms = $contract->project->order->terms()->orderBy('sequence')->get();

        if ($terms->count() !== $months) {
            throw new DomainException(sprintf(
                'Jumlah termin sales order (%d) harus sama dengan jumlah bulan kontrak (%d).',
                $terms->count(),
                $months,
            ));
        }

        return $terms;
    }

    /**
     * Buat semua periode berstatus Terjadwal, dipasangkan berurutan dengan termin bulanan.
     */
    public static function createPeriods(TransServiceContract $contract): void
    {
        $start = CarbonImmutable::parse($contract->start_date);
        $terms = self::orderTerms($contract, $contract->period_count);
        $scheduledId = ProjectMutation::statusId(ServicePeriodStatus::type()->value, ServicePeriodStatus::Scheduled->value);

        foreach ($terms->values() as $index => $term) {
            $periodStart = $start->addMonthsNoOverflow($index)->startOfMonth();

            $contract->periods()->create([
                'period_no' => $index + 1,
                'start_date' => $periodStart->toDateString(),
                'end_date' => $periodStart->endOfMonth()->toDateString(),
                'sales_term_id' => $term->id,
                'status_id' => $scheduledId,
            ]);
        }
    }
}
