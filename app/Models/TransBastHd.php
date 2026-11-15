<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use Database\Factories\TransBastHdFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransBastHd extends Model
{
    /** @use HasFactory<TransBastHdFactory> */
    use AuditedBySoftDelete, HasFactory, SoftDeletes;

    protected $table = 'trans_bast_hd';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['transaction_date' => 'date'];
    }

    public function reference(): MorphTo
    {
        return $this->morphTo('reference', 'ref_type', 'ref_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MsBastTemplate::class, 'template_id')->withTrashed();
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

    public function items(): HasMany
    {
        return $this->hasMany(TransBastDt::class, 'bast_hd_id')->orderBy('sequence');
    }
}
