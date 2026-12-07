<?php

namespace App\Models;

use App\Enums\Status\PlanningStatus;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Database\Factories\TransProjectPlanningHdFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Planning (baseline) project Konstruksi, paket B. Setiap project Konstruksi baru
 * dibuat dengan planning versi 1 Draft.
 */
class TransProjectPlanningHd extends Model
{
    /** @use HasFactory<TransProjectPlanningHdFactory> */
    use AuditedBySoftDelete, HasFactory, LogsMasterActivity, SoftDeletes;

    protected $table = 'trans_project_planning_hd';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'finalized_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(TransProjectHd::class, 'project_hd_id');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(TransProjectPlanningDt::class, 'planning_hd_id')->orderBy('sequence');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }

    public function finalizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function isFinal(): bool
    {
        return $this->status?->code === PlanningStatus::Final->value;
    }

    public function totalWeight(): int
    {
        return (int) $this->stages()->sum('progress_weight');
    }
}
