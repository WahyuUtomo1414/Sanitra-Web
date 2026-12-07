<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Database\Factories\TransBastFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransBast extends Model
{
    /** @use HasFactory<TransBastFactory> */
    use AuditedBySoftDelete, HasFactory, LogsMasterActivity, SoftDeletes;

    protected $table = 'trans_bast';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
        ];
    }

    public function reference(): MorphTo
    {
        return $this->morphTo('reference', 'ref_type', 'ref_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(TransProjectDt::class, 'project_dt_id')->withTrashed();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(MsClient::class, 'client_id');
    }

    public function handoverBy(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'handover_by');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }
}
