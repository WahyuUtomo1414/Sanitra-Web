<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\Status\PlanningStatus;
use App\Enums\Status\ProjectIssueStatus;
use App\Enums\Status\TermStatus;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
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
    use AuditedBySoftDelete, HasFactory, LogsMasterActivity, SoftDeletes;

    protected $table = 'trans_project_hd';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'progress_percentage' => 'integer',
            'progress_exact' => 'float',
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
     * Progress untuk ditampilkan dan diurutkan: kolom progress_exact (desimal, mis. 7,5) yang diperbarui
     * RecalculateProjectProgressService. Kolom progress_percentage dibulatkan ke bawah untuk ambang termin.
     */
    public function displayProgress(): float
    {
        return (float) $this->progress_exact;
    }

    /**
     * Hitung progres tepat dari tahap. Konstruksi: Σ bobot efektif sub yang selesai apa adanya; jenis lain
     * sama dengan kolom bulatnya. Dipakai saat menyimpan progres, bukan saat menampilkan.
     */
    public function computeExactProgress(): float
    {
        if (! $this->isConstruction()) {
            return (float) $this->progress_percentage;
        }

        $stages = $this->stages()->with('status')->get(['id', 'parent_id', 'progress_weight', 'status_id']);
        $weights = TransProjectDt::effectiveWeights($stages);
        $parents = $stages->whereNotNull('parent_id')->pluck('parent_id')->unique();

        return min(100.0, round((float) $stages
            ->reject(fn (TransProjectDt $stage): bool => $parents->contains($stage->id))
            ->filter(fn (TransProjectDt $stage): bool => $stage->isChecked())
            ->sum(fn (TransProjectDt $stage): float => (float) ($weights[$stage->id] ?? 0)), 2));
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
     * Planning versi terbaru (Draft revisi atau Final), paket B dan revisi paket 06 §6.2.
     */
    public function planning(): HasOne
    {
        return $this->hasOne(TransProjectPlanningHd::class, 'project_hd_id')->latestOfMany('version');
    }

    /**
     * Planning final versi terbaru: dasar tahap pelaksanaan dan rencana Kurva S. Saat revisi masih Draft,
     * `planning()` menunjuk revisi itu, sedangkan relasi ini tetap ke versi final sebelumnya.
     */
    public function finalPlanning(): HasOne
    {
        return $this->hasOne(TransProjectPlanningHd::class, 'project_hd_id')->ofMany(
            ['version' => 'max'],
            fn ($query) => $query->whereHas('status', fn ($status) => $status
                ->where('type', PlanningStatus::type()->value)
                ->where('code', PlanningStatus::Final->value)),
        );
    }

    /** Planning versi 1 (baseline) untuk garis pembanding Kurva S. */
    public function baselinePlanning(): HasOne
    {
        return $this->hasOne(TransProjectPlanningHd::class, 'project_hd_id')->oldestOfMany('version');
    }

    /**
     * Pakai relasi `finalPlanning` bila sudah dimuat (halaman View Project memuatnya sekali), supaya pengecekan
     * berulang di tombol, infolist, Gantt, dan Kurva S tidak menjadi query baru.
     */
    public function hasFinalPlanning(): bool
    {
        return $this->relationLoaded('finalPlanning') ? $this->finalPlanning !== null : $this->finalPlanning()->exists();
    }

    /** Planning final terbaru; memakai relasi yang sudah dimuat bila ada. */
    public function currentFinalPlanning(): ?TransProjectPlanningHd
    {
        return $this->relationLoaded('finalPlanning') ? $this->finalPlanning : $this->finalPlanning()->first();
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
