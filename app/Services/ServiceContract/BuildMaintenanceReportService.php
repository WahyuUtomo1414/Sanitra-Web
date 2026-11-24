<?php

namespace App\Services\ServiceContract;

use App\Enums\ServiceChecklistSection;
use App\Enums\ServiceWorkStatus;
use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Models\MsServiceChecklistHd;
use App\Models\TransServiceDailyDt;
use App\Models\TransServicePeriod;
use App\Services\Shared\PdfDocumentDataService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Data Laporan Pemeliharaan satu periode, ditarik dari LKH terverifikasi. Daftar pekerjaan mengikuti LKH harian
 * (arahan pelanggan); tata letak mengikuti contoh Excel Sanitra (kolom tanggal dan tanda tangan).
 */
class BuildMaintenanceReportService
{
    public function __construct(private PdfDocumentDataService $document) {}

    /** @return array<string, mixed> */
    public function execute(TransServicePeriod $period): array
    {
        $period->load(['status', 'contract.project.company', 'contract.project.client', 'contract.supervisor']);
        $contract = $period->contract;
        $start = CarbonImmutable::parse($period->start_date);
        $end = CarbonImmutable::parse($period->end_date);

        $days = collect();
        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $days->push(['date' => $date->toDateString(), 'day' => $date->day, 'isServiceDay' => $contract->isServiceDay($date)]);
        }

        $details = TransServiceDailyDt::query()
            ->whereHas('header', fn ($query) => $query->where('period_id', $period->id)
                ->whereHas('status', fn ($status) => $status
                    ->where('type', ServiceDailyStatus::type()->value)
                    ->where('code', ServiceDailyStatus::Verified->value)))
            ->with('header:id,report_date')
            ->get();

        $rows = $details->isNotEmpty() ? $this->rowsFromReports($details) : $this->rowsFromMaster();

        return [
            ...$this->document->company($contract->project?->company),
            'period' => $period,
            'contract' => $contract,
            'client' => $contract->project?->client,
            'monthLabel' => $period->label(),
            'days' => $days,
            'sections' => $rows->groupBy('section')->sortKeys(),
            'isDraft' => $period->statusEnum() !== ServicePeriodStatus::Closed,
            'preparedBy' => $contract->primaryOperator($end)?->employee,
            'checkedBy' => $contract->supervisor,
            'customerName' => $period->customer_signer_name,
            'customerPosition' => $period->customer_signer_position,
        ];
    }

    /**
     * @param  Collection<int, TransServiceDailyDt>  $details
     * @return Collection<int, array<string, mixed>>
     */
    private function rowsFromReports(Collection $details): Collection
    {
        return $details
            ->groupBy(fn (TransServiceDailyDt $detail): string => $detail->checklist_dt_id !== null
                ? 'task-'.$detail->checklist_dt_id
                : 'extra-'.mb_strtolower(trim($detail->task_name)))
            ->map(function (Collection $items): array {
                /** @var TransServiceDailyDt $first */
                $first = $items->sortByDesc(fn (TransServiceDailyDt $detail) => $detail->header?->report_date)->first();

                return [
                    'section' => $first->section->value,
                    'group_name' => $first->group_name,
                    'group_sequence' => $first->group_sequence,
                    'is_single_row' => $first->is_single_row,
                    'task_name' => $first->task_name,
                    'sequence' => $first->sequence,
                    'done' => $items->filter(fn (TransServiceDailyDt $detail): bool => $detail->work_status === ServiceWorkStatus::Sudah)
                        ->map(fn (TransServiceDailyDt $detail): string => $detail->header->report_date->toDateString())
                        ->unique()->values()->all(),
                ];
            })
            ->sortBy([['section', 'asc'], ['group_sequence', 'asc'], ['sequence', 'asc'], ['task_name', 'asc']])
            ->values();
    }

    /**
     * Laporan kosong (belum ada LKH terverifikasi, misalnya selama layanan ditangguhkan): baris dari master aktif.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function rowsFromMaster(): Collection
    {
        return MsServiceChecklistHd::query()->where('active', true)->ordered()
            ->with(['details' => fn ($query) => $query->where('active', true)])->get()
            ->flatMap(fn (MsServiceChecklistHd $group): Collection => $group->details->map(fn ($task): array => [
                'section' => $group->section->value,
                'group_name' => $group->group_name,
                'group_sequence' => $group->sequence,
                'is_single_row' => $group->is_single_row,
                'task_name' => $task->task_name,
                'sequence' => $task->sequence,
                'done' => [],
            ]))
            ->values();
    }

    public static function sectionLabel(string $section): string
    {
        return ServiceChecklistSection::from($section)->label();
    }
}
