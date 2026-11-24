<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\Status\PlanningStatus;
use App\Enums\Status\ProjectIssueStatus;
use App\Enums\Status\TermStatus;
use App\Traits\AuditedBySoftDelete;
use Database\Factories\TransProjectHdFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransProjectHd extends Model
{
    /** @use HasFactory<TransProjectHdFactory> */
    use AuditedBySoftDelete, HasFactory, SoftDeletes;

    protected $table = 'trans_project_hd';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'progress_percentage' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(TransSalesOrderHd::class, 'order_hd_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(MsClient::class, 'client_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(MsCompany::class, 'company_id');
    }

    public function projectType(): BelongsTo
    {
        return $this->belongsTo(MsProjectType::class, 'project_type_id');
    }

    /**
     * Project Konstruksi memakai checklist tahap. Ditentukan dari kategori tipe project, bukan namanya.
     */
    public function isConstruction(): bool
    {
        return (bool) $this->projectType?->isConstruction();
    }

    /**
     * Project Support Service memakai kontrak layanan dan periode bulanan, tanpa tahap.
     */
    public function isSupportService(): bool
    {
        return $this->projectType?->category === ProjectCategory::SupportService;
    }

    public function serviceContract(): HasOne
    {
        return $this->hasOne(TransServiceContract::class, 'project_hd_id');
    }

    public function picEmployee(): BelongsTo
    {
        return $this->belongsTo(MsEmployee::class, 'pic_employee_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(TransProjectDt::class, 'project_hd_id');
    }

    public function monitoring(): HasMany
    {
        return $this->hasMany(TransProjectMonitoring::class, 'project_hd_id');
    }

    public function basts(): MorphMany
    {
        return $this->morphMany(TransBast::class, 'reference', 'ref_type', 'ref_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(TransProjectIssue::class, 'project_hd_id');
    }

    /**
     * Planning versi terbaru (paket B). Paket ini hanya membuat versi 1 (KS-14).
     */
    public function planning(): HasOne
    {
        return $this->hasOne(TransProjectPlanningHd::class, 'project_hd_id')->latestOfMany('version');
    }

    public function hasFinalPlanning(): bool
    {
        return $this->planning()
            ->whereHas('status', fn ($query) => $query
                ->where('type', PlanningStatus::type()->value)
                ->where('code', PlanningStatus::Final->value))
            ->exists();
    }

    public function hasBilledTerm(): bool
    {
        return $this->order->terms()
            ->whereHas('status', fn ($query) => $query
                ->where('type', TermStatus::type()->value)
                ->whereIn('code', [TermStatus::Invoiced->value, TermStatus::Paid->value]))
            ->exists();
    }

    public function hasOpenIssue(): bool
    {
        return $this->issues()
            ->whereHas('status', fn ($query) => $query
                ->where('type', ProjectIssueStatus::type()->value)
                ->where('code', ProjectIssueStatus::Open->value))
            ->exists();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(TransSalesInvoiceHd::class, 'project_hd_id');
    }
}
