<?php

namespace App\Models;

use App\Enums\Status\ProjectIssueStatus;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Database\Factories\TransProjectIssueFactory;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransProjectIssue extends Model
{
    /** @use HasFactory<TransProjectIssueFactory> */
    use AuditedBySoftDelete, HasFactory, LogsMasterActivity, SoftDeletes;

    protected $table = 'trans_project_issue';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'resolved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $issue): void {
            $wasResolved = MsStatus::withTrashed()
                ->whereKey($issue->getOriginal('status_id'))
                ->where('type', ProjectIssueStatus::type()->value)
                ->where('code', ProjectIssueStatus::Resolved->value)
                ->exists();

            if ($wasResolved) {
                throw new DomainException('Kendala yang sudah terselesaikan tidak dapat diubah.');
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(TransProjectHd::class, 'project_hd_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(TransProjectDt::class, 'project_dt_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(MsDocument::class, 'reference', 'ref_type', 'ref_id');
    }
}
