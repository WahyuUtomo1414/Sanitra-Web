<?php

namespace App\Models;

use App\Enums\Status\InvoiceStatus;
use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Enums\Status\TermStatus;
use App\Traits\AuditedBySoftDelete;
use App\Traits\LogsMasterActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Periode layanan satu bulan kalender, terhubung ke satu termin bulanan. Isi Laporan Pemeliharaan ditarik dari LKH.
 */
class TransServicePeriod extends Model
{
    use AuditedBySoftDelete, LogsMasterActivity, SoftDeletes;

    protected $table = 'trans_service_period';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(TransServiceContract::class, 'contract_id');
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(TransSalesTerm::class, 'sales_term_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MsStatus::class, 'status_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function dailyReports(): HasMany
    {
        return $this->hasMany(TransServiceDailyHd::class, 'period_id');
    }

    public function statusEnum(): ?ServicePeriodStatus
    {
        return ServicePeriodStatus::tryFrom((string) $this->status?->code);
    }

    public function isClosed(): bool
    {
        return $this->statusEnum() === ServicePeriodStatus::Closed;
    }

    /** Nama bulan periode, contoh "Januari 2027". */
    public function label(): string
    {
        return $this->start_date->locale('id')->translatedFormat('F Y');
    }

    /** Jumlah LKH yang belum diverifikasi (Dikirim, Ditolak, Draft hari ini), tanpa hari yang tidak diisi. LKH ini tidak masuk Laporan Pemeliharaan. */
    public function unverifiedDailyReportCount(): int
    {
        return $this->dailyReports()->filled()->whereHas('status', fn ($query) => $query
            ->where('type', ServiceDailyStatus::type()->value)
            ->where('code', '!=', ServiceDailyStatus::Verified->value))->count();
    }

    /** Status bayar dibaca dari termin dan invoice-nya: Belum Ditagih, Belum Dibayar, atau Lunas. */
    public function paymentLabel(): string
    {
        // Tabel Periode Layanan memuat relasi ini sekali per halaman; di tempat lain tetap query segar.
        $term = $this->relationLoaded('term') ? $this->term : $this->term()->with(['status', 'invoiceDetails.invoice.status'])->first();

        if ($term?->status?->code === TermStatus::Paid->value) {
            return 'Lunas';
        }

        $hasActiveInvoice = $term?->invoiceDetails
            ->contains(fn (TransSalesInvoiceDt $detail): bool => $detail->invoice?->status?->code !== InvoiceStatus::Void->value);

        return $hasActiveInvoice ? 'Belum Dibayar' : 'Belum Ditagih';
    }
}
