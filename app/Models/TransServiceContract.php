<?php

namespace App\Models;

use App\Enums\ServiceType;
use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * Kontrak layanan Support Service: satu per project, periode per bulan kalender (docs/task/support-service).
 */
class TransServiceContract extends Model
{
    use AuditedBySoftDelete, LogsMasterActivity, SoftDeletes;

    /** Nama hari ISO 1–7 untuk pilihan hari layanan Half Service. */
    public const DAY_NAMES = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $table = 'trans_service_contract';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'renewal_reminder_date' => 'date',
            'renewal_reminded_at' => 'datetime',
            'service_type' => ServiceType::class,
            'service_days' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(TransProjectHd::class, 'project_hd_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'supervisor_employee_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }

    public function operators(): HasMany
    {
        return $this->hasMany(TransServiceContractOperator::class, 'contract_id');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(TransServicePeriod::class, 'contract_id')->orderBy('period_no');
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(TransServiceDailyHd::class, 'contract_id');
    }

    /** Kontrak aktif yang menugaskan karyawan ini sebagai operator dan penugasannya belum berakhir. */
    public function scopeAssignedTo(Builder $query, MsEmployee $employee): void
    {
        $query
            ->whereHas('status', fn (Builder $status) => $status->where('type', ServiceContractStatus::type()->value)->where('code', ServiceContractStatus::Active->value))
            ->whereHas('operators', fn (Builder $operators) => $operators->where('employee_id', $employee->id)
                ->where(fn (Builder $active) => $active->whereNull('end_date')->orWhereDate('end_date', '>=', today())));
    }

    public function isServiceDay(CarbonInterface $date): bool
    {
        if ($this->service_type !== ServiceType::Half) {
            return true;
        }

        return in_array($date->isoWeekday(), array_map('intval', $this->service_days ?? []), true);
    }

    public function serviceDaysLabel(): string
    {
        if ($this->service_type !== ServiceType::Half) {
            return 'Setiap hari';
        }

        return collect($this->service_days ?? [])->map(fn ($day): string => self::DAY_NAMES[(int) $day] ?? '-')->implode(', ');
    }

    public function primaryOperator(?CarbonInterface $on = null): ?TransServiceContractOperator
    {
        $on ??= now();

        return $this->operators()->with('employee')->where('is_primary', true)
            ->whereDate('start_date', '<=', $on)
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $on))
            ->first();
    }

    public function operatorOn(MsEmployee|int $employee, CarbonInterface $date): ?TransServiceContractOperator
    {
        return $this->operators()->where('employee_id', $employee instanceof MsEmployee ? $employee->id : $employee)
            ->whereDate('start_date', '<=', $date)
            ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $date))
            ->first();
    }

    public function periodOn(CarbonInterface $date): ?TransServicePeriod
    {
        return $this->periods()->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->first();
    }

    public function closedPeriodCount(): int
    {
        return $this->periods()->whereHas('status', fn ($query) => $query
            ->where('type', ServicePeriodStatus::type()->value)
            ->where('code', ServicePeriodStatus::Closed->value))->count();
    }

    /**
     * Hari layanan pada periode yang masih berjalan, sampai `$until`, yang belum punya LKH sama sekali (SRS 3.8,
     * Pantau Kepatuhan Jadwal).
     *
     * @return Collection<int, string> Tanggal Y-m-d.
     */
    public function serviceDaysWithoutReport(CarbonInterface $until): Collection
    {
        $periods = $this->periods()->whereHas('status', fn ($query) => $query
            ->where('type', ServicePeriodStatus::type()->value)
            ->where('code', ServicePeriodStatus::Running->value))
            ->whereDate('start_date', '<=', $until)
            ->get();

        if ($periods->isEmpty()) {
            return collect();
        }

        $reported = $this->dailyReports()->filled()
            ->whereDate('report_date', '>=', $periods->min('start_date'))
            ->whereDate('report_date', '<=', $until)
            ->pluck('report_date')
            ->map(fn (CarbonInterface $date): string => $date->toDateString())
            ->all();

        return $periods->flatMap(function (TransServicePeriod $period) use ($until): array {
            $start = $period->start_date->max($this->start_date);
            $end = $period->end_date->min($until)->min($this->end_date);

            return $start->gt($end) ? [] : collect(CarbonPeriod::create($start, $end))
                ->filter(fn (CarbonInterface $date): bool => $this->isServiceDay($date))
                ->map(fn (CarbonInterface $date): string => $date->toDateString())
                ->all();
        })->reject(fn (string $date): bool => in_array($date, $reported, true))->unique()->sort()->values();
    }
}
