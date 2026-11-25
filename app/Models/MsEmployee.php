<?php

namespace App\Models;

use App\Enums\EmployeePosition;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsEmployee extends Model
{
    use AuditedBySoftDelete, LogsMasterActivity, SoftDeletes;

    protected $table = 'ms_employee';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** Karyawan aktif dengan jabatan tertentu (misalnya Operator atau Supervisor untuk kontrak layanan). */
    public function scopeActiveWithPosition(Builder $query, EmployeePosition $position): void
    {
        $query->where('active', true)->where('position', $position->value);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(MsCompany::class, 'company_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'employee_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(MsDocument::class, 'reference', 'ref_type', 'ref_id');
    }
}
