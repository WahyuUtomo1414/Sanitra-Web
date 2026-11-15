<?php

namespace App\Models;

use App\Enums\BastAnswer;
use App\Traits\AuditedBySoftDelete;
use Database\Factories\TransBastDtFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransBastDt extends Model
{
    /** @use HasFactory<TransBastDtFactory> */
    use AuditedBySoftDelete, HasFactory, SoftDeletes;

    protected $table = 'trans_bast_dt';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean', 'allow_photo' => 'boolean', 'answer' => BastAnswer::class];
    }

    public function bast(): BelongsTo
    {
        return $this->belongsTo(TransBastHd::class, 'bast_hd_id');
    }

    public function bastItem(): BelongsTo
    {
        return $this->belongsTo(MsBastItem::class, 'bast_item_id')->withTrashed();
    }
}
