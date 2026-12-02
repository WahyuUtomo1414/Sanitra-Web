<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsItemCategory extends Model
{
    use AuditedBySoftDelete, BlocksDeletingWhenReferenced, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_item_category';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MsItem::class, 'item_category_id');
    }

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'ms_item' => ['item_category_id'],
        ];
    }
}
