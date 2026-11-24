<?php

namespace App\Models;

use App\Enums\ServiceType;
use App\Enums\Status\ServicePeriodStatus;
use App\Traits\AuditedBySoftDelete;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Kontrak layanan Support Service: satu per project, periode per bulan kalender (docs/task/support-service).
 */
class TransServiceContract extends Model
{
    use AuditedBySoftDelete, SoftDeletes;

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
}
