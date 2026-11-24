<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Template Termin. Barisnya disalin ke termin quotation, bukan ditautkan (docs/task/termin/README.md).
 */
class MsTermHd extends Model
{
    use AuditedBySoftDelete, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_term_hd';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'category' => ProjectCategory::class,
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(MsTermDt::class, 'term_hd_id')->orderBy('sequence');
    }

    /**
     * Template aktif yang boleh dipakai untuk alur kerja tertentu: kategori kosong (berlaku umum) atau sama.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUsableFor(Builder $query, ?ProjectCategory $category): void
    {
        $query->where('active', true)
            ->where(fn (Builder $query): Builder => $query->whereNull('category')
                ->when($category !== null, fn (Builder $query): Builder => $query->orWhere('category', $category->value)));
    }
}
