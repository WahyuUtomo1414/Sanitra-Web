<?php

namespace App\Models;

use App\Enums\ServiceChecklistSection;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Grup daftar pekerjaan IPAL (contoh: A.1 Bak Influent). Disalin ke LKH saat lembar dibuat.
 */
class MsServiceChecklistHd extends Model
{
    use AuditedBySoftDelete, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_service_checklist_hd';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_single_row' => 'boolean',
            'section' => ServiceChecklistSection::class,
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(MsServiceChecklistDt::class, 'checklist_hd_id')->orderBy('sequence');
    }

    /** @param  Builder<self>  $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('section')->orderBy('sequence');
    }
}
