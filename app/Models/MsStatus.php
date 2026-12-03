<?php

namespace App\Models;

use App\Enums\Status\BastStatus;
use App\Enums\Status\InvoiceStatus;
use App\Enums\Status\OrderStatus;
use App\Enums\Status\PaymentStatus;
use App\Enums\Status\PlanningStatus;
use App\Enums\Status\ProjectIssueStatus;
use App\Enums\Status\ProjectStageStatus;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\QuotationStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Enums\Status\TermStatus;
use App\Traits\AuditedBySoftDelete;
use App\Traits\BlocksDeletingWhenReferenced;
use App\Traits\LogsMasterActivity;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Status dipakai alur transaksi lewat pasangan (type, code) yang didefinisikan enum di App\Enums\Status.
 * Status sistem itu dan status yang sudah dipakai transaksi tidak boleh dihapus.
 */
class MsStatus extends Model
{
    use AuditedBySoftDelete, LogsMasterActivity, SoftDeletes;
    use BlocksDeletingWhenReferenced {
        isReferenced as protected isUsedByTransactions;
        hasReferencesNow as protected isUsedByTransactionsNow;
    }

    public const SYSTEM_STATUS_MESSAGE = 'Status sistem tidak dapat dihapus karena dipakai alur aplikasi. Nonaktifkan saja bila tidak dipakai lagi.';

    /** @var list<class-string<BackedEnum>> */
    private const SYSTEM_STATUS_ENUMS = [
        BastStatus::class,
        InvoiceStatus::class,
        OrderStatus::class,
        PaymentStatus::class,
        PlanningStatus::class,
        ProjectIssueStatus::class,
        ProjectStageStatus::class,
        ProjectStatus::class,
        QuotationStatus::class,
        ServiceContractStatus::class,
        ServiceDailyStatus::class,
        ServicePeriodStatus::class,
        TermStatus::class,
    ];

    protected $table = 'ms_status';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** @return array<string, list<string>> */
    protected static function referencingColumns(): array
    {
        return [
            'trans_bast' => ['status_id'],
            'trans_project_dt' => ['status_id'],
            'trans_project_hd' => ['status_id'],
            'trans_project_issue' => ['status_id'],
            'trans_project_monitoring' => ['status_before_id', 'status_after_id'],
            'trans_project_planning_hd' => ['status_id'],
            'trans_sales_invoice_hd' => ['status_id'],
            'trans_sales_order_hd' => ['status_id'],
            'trans_sales_payment' => ['status_id'],
            'trans_sales_quotation_hd' => ['status_id'],
            'trans_sales_term' => ['status_id'],
            'trans_service_contract' => ['status_id'],
            'trans_service_daily_hd' => ['status_id'],
            'trans_service_period' => ['status_id'],
        ];
    }

    /** Status yang (type, code)-nya didefinisikan enum; menghapusnya merusak alur transaksi. */
    public function isSystemStatus(): bool
    {
        foreach (self::SYSTEM_STATUS_ENUMS as $enum) {
            if ($enum::type()->value === $this->type && $enum::tryFrom((string) $this->code) !== null) {
                return true;
            }
        }

        return false;
    }

    public function isReferenced(): bool
    {
        return $this->isSystemStatus() || $this->isUsedByTransactions();
    }

    public function hasReferencesNow(): bool
    {
        return $this->exists && ($this->isSystemStatus() || $this->isUsedByTransactionsNow());
    }

    public function deletionBlockedMessage(): ?string
    {
        return match (true) {
            $this->isSystemStatus() => self::SYSTEM_STATUS_MESSAGE,
            $this->isReferenced() => 'Tidak dapat dihapus karena sudah dipakai data transaksi. Nonaktifkan saja bila tidak dipakai lagi.',
            default => null,
        };
    }
}
