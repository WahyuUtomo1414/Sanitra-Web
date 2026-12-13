<?php

namespace App\Models;

use App\Enums\BastAnswer;
use App\Traits\AuditedBySoftDelete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Isian satu butir pemeriksaan pada dokumen BAST. Teks, tanda wajib, dan izin foto disalin dari template. */
class TransBastDt extends Model
{
    use AuditedBySoftDelete, SoftDeletes;

    protected $table = 'trans_bast_dt';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'allow_photo' => 'boolean', 'answer' => BastAnswer::class];
    }

    public function bast(): BelongsTo
    {
        return $this->belongsTo(TransBast::class, 'bast_id');
    }

    public function bastItem(): BelongsTo
    {
        return $this->belongsTo(MsBastItem::class, 'bast_item_id')->withTrashed();
    }
}
