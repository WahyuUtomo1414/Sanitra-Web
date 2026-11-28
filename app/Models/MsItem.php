<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsItem extends Model
{
    use AuditedBySoftDelete, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_item';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'project_category' => ProjectCategory::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MsItemCategory::class, 'item_category_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(MsItemUnit::class, 'item_id');
    }

    /**
     * Item aktif yang boleh dipakai di quotation alur kerja $category: item khusus alur itu ditambah item
     * tanpa alur kerja (berlaku untuk semua).
     */
    public function scopeUsableFor(Builder $query, ?ProjectCategory $category): void
    {
        $query->where('active', true)
            ->where(fn (Builder $query): Builder => $query->whereNull('project_category')
                ->when($category !== null, fn (Builder $query): Builder => $query->orWhere('project_category', $category->value)));
    }
}
