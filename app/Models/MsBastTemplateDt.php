<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsBastTemplateDt extends Model
{
    use AuditedBySoftDelete, SoftDeletes;

    protected $table = 'ms_bast_template_dt';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'is_required' => 'boolean', 'allow_photo' => 'boolean'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MsBastTemplate::class, 'template_id');
    }

    public function bastItem(): BelongsTo
    {
        return $this->belongsTo(MsBastItem::class, 'bast_item_id')->withTrashed();
    }
}
