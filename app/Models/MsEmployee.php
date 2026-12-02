<?php

namespace App\Models;

use App\Enums\EmployeePosition;
use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MsEmployee extends Model
{
    use AuditedBySoftDelete, BlocksDeletingWhenReferenced, LogsMasterActivity, SoftDeletes;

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

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'users' => ['employee_id'],
            'ms_client' => ['pic_employee_id'],
            'ms_company' => ['pic_employee_id'],
            'trans_project_hd' => ['pic_employee_id'],
            'trans_bast' => ['handover_by'],
            'trans_service_contract' => ['supervisor_employee_id'],
            'trans_service_contract_operator' => ['employee_id'],
            'trans_service_daily_hd' => ['operator_employee_id'],
        ];
    }
}
