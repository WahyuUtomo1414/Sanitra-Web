<?php

namespace App\Models;

use App\Enums\Status\ServiceDailyStatus;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Lembar Kerja Harian: satu per kontrak per tanggal layanan.
 */
class TransServiceDailyHd extends Model
{
    use AuditedBySoftDelete, LogsMasterActivity, SoftDeletes;

    protected $table = 'trans_service_daily_hd';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(TransServiceContract::class, 'contract_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(TransServicePeriod::class, 'period_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'operator_employee_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransServiceDailyDt::class, 'daily_hd_id')
            ->orderBy('section')->orderBy('group_sequence')->orderBy('sequence')->orderBy('id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(MsDocument::class, 'reference', 'ref_type', 'ref_id');
    }

    public function statusEnum(): ?ServiceDailyStatus
    {
        return ServiceDailyStatus::tryFrom((string) $this->status?->code);
    }
}
