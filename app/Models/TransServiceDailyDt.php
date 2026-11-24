<?php

namespace App\Models;

use App\Enums\ServiceChecklistSection;
use App\Enums\ServiceCondition;
use App\Enums\ServiceWorkStatus;
use App\Traits\AuditedBySoftDelete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Baris pekerjaan LKH. Nama grup dan pekerjaan disalin dari master agar LKH lama tidak berubah.
 */
class TransServiceDailyDt extends Model
{
    use AuditedBySoftDelete, SoftDeletes;

    protected $table = 'trans_service_daily_dt';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'section' => ServiceChecklistSection::class,
            'condition' => ServiceCondition::class,
            'work_status' => ServiceWorkStatus::class,
            'is_single_row' => 'boolean',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(TransServiceDailyHd::class, 'daily_hd_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(MsServiceChecklistDt::class, 'checklist_dt_id');
    }
}
