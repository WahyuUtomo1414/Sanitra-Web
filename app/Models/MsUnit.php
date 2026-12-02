<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsUnit extends Model
{
    use AuditedBySoftDelete, BlocksDeletingWhenReferenced, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_unit';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'ms_item_unit' => ['unit_id'],
            'trans_sales_quotation_dt' => ['unit_id'],
            'trans_sales_order_dt' => ['unit_id'],
        ];
    }
}
