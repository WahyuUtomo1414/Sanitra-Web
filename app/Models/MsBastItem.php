<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Butir pemeriksaan BAST yang dapat dipakai ulang di beberapa template (SRS v2.0 §3.9.1). */
class MsBastItem extends Model
{
    use AuditedBySoftDelete, BlocksDeletingWhenReferenced, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_bast_item';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'allow_photo' => 'boolean'];
    }

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'ms_bast_template_dt' => ['bast_item_id'],
            'trans_bast_dt' => ['bast_item_id'],
        ];
    }
}
