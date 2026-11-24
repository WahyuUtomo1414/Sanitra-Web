<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsServiceChecklistDt extends Model
{
    use AuditedBySoftDelete, SoftDeletes;

    protected $table = 'ms_service_checklist_dt';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(MsServiceChecklistHd::class, 'checklist_hd_id');
    }
}
