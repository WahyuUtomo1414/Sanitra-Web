<?php

namespace App\Models;

use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Template BAST (misalnya BAST I, BAST II): daftar butir, urutan, dan tanda wajib (SRS v2.0 §3.9.2). */
class MsBastTemplate extends Model
{
    use AuditedBySoftDelete, BlocksDeletingWhenReferenced, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_bast_template';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function projectType(): BelongsTo
    {
        return $this->belongsTo(MsProjectType::class, 'project_type_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(MsBastTemplateDt::class, 'template_id')->orderBy('sequence');
    }

    /**
     * Template aktif yang berlaku untuk tipe project: tanpa tipe (semua tipe) atau tipe yang sama.
     *
     * @param  Builder<self>  $query
     */
    public function scopeUsableFor(Builder $query, ?int $projectTypeId): void
    {
        $query->where('active', true)
            ->where(fn (Builder $query) => $query->whereNull('project_type_id')->orWhere('project_type_id', $projectTypeId));
    }

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'trans_bast' => ['template_id'],
        ];
    }
}
