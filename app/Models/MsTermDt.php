<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsTermDt extends Model
{
    use AuditedBySoftDelete, SoftDeletes;

    protected $table = 'ms_term_dt';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_retention' => 'boolean',
            'percentage' => 'integer',
            'progress_threshold' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MsTermHd::class, 'term_hd_id');
    }
}
