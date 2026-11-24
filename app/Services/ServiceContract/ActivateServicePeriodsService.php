<?php

namespace App\Services\ServiceContract;

use App\Enums\Status\InvoiceStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Enums\Status\TermStatus;
use App\Models\TransSalesTerm;
use App\Models\TransServiceContract;
use App\Models\TransServicePeriod;
use App\Services\Project\ProjectMutation;
use App\Services\SalesOrder\NotifyTermReadyToBillService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Tagih di awal: periode yang sudah dimulai menjadi Berjalan dan termin-nya Siap Ditagih.
 * Tetap berjalan walau project Terkendala (termin selama layanan ditangguhkan tetap ditagih). Idempoten.
 */
class ActivateServicePeriodsService
{
    public function __construct(public NotifyTermReadyToBillService $notifyTermReadyToBill) {}

    public function execute(?CarbonInterface $today = null, ?TransServiceContract $contract = null): int
    {
        $today ??= now();

        return DB::transaction(function () use ($today, $contract): int {
            $scheduledId = ProjectMutation::statusId(ServicePeriodStatus::type()->value, ServicePeriodStatus::Scheduled->value);
            $runningId = ProjectMutation::statusId(ServicePeriodStatus::type()->value, ServicePeriodStatus::Running->value);
            $pendingTermId = ProjectMutation::statusId(TermStatus::type()->value, TermStatus::Pending->value);
            $readyTermId = ProjectMutation::statusId(TermStatus::type()->value, TermStatus::ReadyToBill->value);

            $periods = TransServicePeriod::query()
                ->where('status_id', $scheduledId)
                ->whereDate('start_date', '<=', $today)
                ->when($contract, fn (Builder $query) => $query->where('contract_id', $contract->id))
                ->whereHas('contract.status', fn (Builder $query) => $query
                    ->where('type', ServiceContractStatus::type()->value)
                    ->where('code', ServiceContractStatus::Active->value))
                ->orderBy('start_date')
                ->lockForUpdate()
                ->get();

            $readyTerms = [];

            foreach ($periods as $period) {
                $period->update(['status_id' => $runningId]);

                $term = TransSalesTerm::query()->lockForUpdate()->find($period->sales_term_id);
                if ($term === null || (int) $term->status_id !== $pendingTermId || $this->hasActiveInvoice($term)) {
                    continue;
                }

                $term->update(['status_id' => $readyTermId]);
                $readyTerms[] = $term;
            }

            if ($readyTerms !== []) {
                DB::afterCommit(function () use ($readyTerms): void {
                    foreach ($readyTerms as $term) {
                        $this->notifyTermReadyToBill->execute($term);
                    }
                });
            }

            return $periods->count();
        });
    }

    private function hasActiveInvoice(TransSalesTerm $term): bool
    {
        return $term->invoiceDetails()
            ->whereHas('invoice.status', fn (Builder $query) => $query
                ->where('type', InvoiceStatus::type()->value)
                ->where('code', '!=', InvoiceStatus::Void->value))
            ->exists();
    }
}
