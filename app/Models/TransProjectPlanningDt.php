<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\HasTwoLevelStages;
use Database\Factories\TransProjectPlanningDtFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tahap planning project Konstruksi (paket B). Menjadi sumber tahap pelaksanaan
 * saat planning difinalisasi, dan sumber rencana Kurva S.
 */
class TransProjectPlanningDt extends Model
{
    /** @use HasFactory<TransProjectPlanningDtFactory> */
    use AuditedBySoftDelete, HasFactory, HasTwoLevelStages, SoftDeletes;

    protected $table = 'trans_project_planning_dt';

    protected $guarded = ['id'];

    public static function stageOwnerColumn(): string
    {
        return 'planning_hd_id';
    }

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'work_detail' => 'array',
            'progress_weight' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function planning(): BelongsTo
    {
        return $this->belongsTo(TransProjectPlanningHd::class, 'planning_hd_id');
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(MsProjectWorkflow::class, 'project_workflow_id');
    }

    /** Baris versi planning sebelumnya yang disalin ke revisi ini. */
    public function revisedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'revised_from_id');
    }

    public function executionStage(): HasOne
    {
        return $this->hasOne(TransProjectDt::class, 'planning_dt_id');
    }

    /**
     * Jumlah hari tahap, termasuk hari mulai dan selesai. Nol bila tanggal belum lengkap.
     */
    public function durationDays(): int
    {
        if ($this->start_date === null || $this->end_date === null) {
            return 0;
        }

        return (int) $this->start_date->diffInDays($this->end_date) + 1;
    }
}
