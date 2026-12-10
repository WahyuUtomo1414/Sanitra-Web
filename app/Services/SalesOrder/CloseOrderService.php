<?php

namespace App\Services\SalesOrder;

use App\Enums\Status\InvoiceStatus;
use App\Enums\Status\OrderCloseReason;
use App\Enums\Status\OrderStatus;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Models\MsStatus;
use App\Models\TransSalesOrderHd;
use App\Services\Project\ProjectMutation;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CloseOrderService
{
    /**
     * Status penutupan mengikuti project (keputusan pemilik project, 10 Desember 2026): Selesai hanya bila project
     * sudah Selesai; project yang belum selesai, atau SO tanpa project, berarti Dibatalkan.
     */
    public static function closeReasonFor(TransSalesOrderHd $order): OrderCloseReason
    {
        return $order->project?->status?->code === ProjectStatus::Completed->value
            ? OrderCloseReason::Completed
            : OrderCloseReason::Manual;
    }

    public function execute(TransSalesOrderHd $order, ?string $closeNotes = null): TransSalesOrderHd
    {
        return DB::transaction(function () use ($order, $closeNotes): TransSalesOrderHd {
            $order = TransSalesOrderHd::query()->with('status')->lockForUpdate()->findOrFail($order->id);

            if ($order->status?->code !== OrderStatus::Open->value) {
                throw new DomainException('Sales Order hanya dapat ditutup saat berstatus Berjalan.');
            }

            $hasUnpaidInvoice = $order->invoices()
                ->whereHas('status', fn (Builder $query): Builder => $query
                    ->where('type', InvoiceStatus::type()->value)
                    ->where('code', InvoiceStatus::Unpaid->value))
                ->exists();

            if ($hasUnpaidInvoice) {
                throw new DomainException('Selesaikan semua invoice yang belum dibayar sebelum menutup Sales Order.');
            }

            $project = $order->project()->with('status')->lockForUpdate()->first();
            $closeReason = self::closeReasonFor($order->setRelation('project', $project));

            if ($project !== null && in_array($project->status?->code, [ProjectStatus::OnProgress->value, ProjectStatus::Blocked->value], true)) {
                $project->update([
                    'status_id' => MsStatus::query()
                        ->where('type', ProjectStatus::type()->value)
                        ->where('code', ProjectStatus::Cancelled->value)
                        ->where('active', true)
                        ->firstOrFail()->id,
                ]);
            }

            // Support Service: kontrak yang masih Aktif ikut berakhir, agar penjadwal tidak lagi mengaktifkan periode
            // dan membuat termin Siap Ditagih untuk SO yang sudah ditutup (docs/diagram/selisih.md T-04).
            $project?->serviceContract()
                ->whereRelation('status', 'code', ServiceContractStatus::Active->value)
                ->update(['status_id' => ProjectMutation::statusId(ServiceContractStatus::type()->value, ServiceContractStatus::Ended->value)]);

            $order->update([
                'status_id' => MsStatus::query()
                    ->where('type', OrderStatus::type()->value)
                    ->where('code', OrderStatus::Closed->value)
                    ->where('active', true)
                    ->firstOrFail()->id,
                'close_reason' => $closeReason->value,
                'close_notes' => $closeNotes !== null ? trim($closeNotes) : null,
            ]);

            return $order->refresh();
        });
    }
}
