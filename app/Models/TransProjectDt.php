<?php

namespace App\Models;

use App\Enums\Status\ProjectStageStatus;
use App\Traits\AuditedBySoftDelete;
use App\Traits\HasTwoLevelStages;
use App\Traits\LogsMasterActivity;
use Database\Factories\TransProjectDtFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransProjectDt extends Model
{
    /** @use HasFactory<TransProjectDtFactory> */
    use AuditedBySoftDelete, HasFactory, HasTwoLevelStages, LogsMasterActivity, SoftDeletes;

    protected $table = 'trans_project_dt';

    protected $guarded = ['id'];

    public static function stageOwnerColumn(): string
    {
        return 'project_hd_id';
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'checked_at' => 'date',
            'editable' => 'boolean',
            'progress_weight' => 'integer',
            'sequence' => 'integer',
            'work_detail' => 'array',
        ];
    }

    public function isLocked(): bool
    {
        return ! $this->editable;
    }

    public function isManual(): bool
    {
        return $this->project_workflow_id === null;
    }

    /**
     * Tahap Konstruksi dicentang = status `completed` (tidak ada kolom is_checked).
     */
    public function isChecked(): bool
    {
        return $this->status?->code === ProjectStageStatus::Completed->value;
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(TransProjectHd::class, 'project_hd_id');
    }

    public function planningStage(): BelongsTo
    {
        return $this->belongsTo(TransProjectPlanningDt::class, 'planning_dt_id');
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(MsProjectWorkflow::class, 'project_workflow_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }

    public function monitoring(): HasMany
    {
        return $this->hasMany(TransProjectMonitoring::class, 'project_dt_id');
    }
}
