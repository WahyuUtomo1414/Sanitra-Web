<?php

namespace App\Models;

use App\Enums\BastKind;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Database\Factories\TransBastFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /** Jenis BAST dihitung dari template: tanpa template berarti Langsung. Dibaca sebagai `$bast->kind`. */
    protected function kind(): Attribute
    {
        return Attribute::get(fn (): BastKind => BastKind::of($this->template_id));
    }

    public function reference(): MorphTo
    {
        return $this->morphTo('reference', 'ref_type', 'ref_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(TransProjectDt::class, 'project_dt_id')->withTrashed();
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MsBastTemplate::class, 'template_id')->withTrashed();
    }

    /** Butir pemeriksaan hasil salinan template. BAST lama tanpa template tidak punya butir. */
    public function items(): HasMany
    {
        return $this->hasMany(TransBastDt::class, 'bast_id')->orderBy('sequence');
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
