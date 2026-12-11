<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\PaymentMethod;
use App\Enums\ProjectCategory;
use App\Enums\ServiceCondition;
use App\Enums\ServiceType;
use App\Enums\ServiceWorkStatus;
use App\Enums\Status\InvoiceStatus;
use App\Enums\Status\QuotationStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Enums\VatType;
use App\Models\MsBankAccount;
use App\Models\MsClient;
use App\Models\MsItemUnit;
use App\Models\MsProjectType;
use App\Models\MsStatus;
use App\Models\MsTermHd;
use App\Models\TransProjectHd;
use App\Models\TransSalesInvoiceHd;
use App\Models\TransSalesOrderHd;
use App\Models\TransSalesQuotationHd;
use App\Models\TransServiceContract;
use App\Models\TransServiceDailyDt;
use App\Models\TransServiceDailyHd;
use App\Models\TransServicePeriod;
use App\Models\User;
use App\Services\Invoice\CreateInvoiceFromTermsService;
use App\Services\Payment\ConfirmPaymentService;
use App\Services\Payment\RecordPaymentService;
use App\Services\Project\CreateProjectFromSalesOrderService;
use App\Services\Quotation\ApplyTermTemplateService;
use App\Services\Quotation\ApproveQuotationService;
use App\Services\Quotation\ManageQuotationItemsService;
use App\Services\Quotation\SendQuotationService;
use App\Services\ServiceContract\ActivateServicePeriodsService;
use App\Services\ServiceContract\BuildMaintenanceReportService;
use App\Services\ServiceContract\CloseServicePeriodService;
use App\Services\ServiceContract\CreateServiceContractService;
use App\Services\ServiceContract\ReviewDailyReportService;
use App\Services\ServiceContract\SaveDailyReportService;
use App\Services\ServiceContract\StartDailyReportService;
use App\Services\ServiceContract\SubmitDailyReportService;
use App\Services\Shared\GenerateCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Data demo Support Service untuk presentasi dan UAT: kontrak 12 bulan yang sudah berjalan sejak tanggal 1, tiga bulan
 * sebelum bulan ini. Semua data dibuat lewat service aplikasi dengan jam dimundurkan hari per hari, sehingga status,
 * termin, kode, dan tanggal audit sama seperti bila diisi lewat halaman.
 *
 * Hasil: tiga periode ditutup dengan invoice lunas, periode bulan ini berjalan dengan invoice Belum Dibayar, LKH harian
 * (beberapa Tidak Diisi, satu ditolak lalu diperbaiki), LKH kemarin menunggu verifikasi, dan LKH hari ini belum diisi.
 * Email selama pengisian hanya dicatat ke log. Jalankan: php artisan db:seed --class=DemoSupportServiceSeeder --force
 */
class DemoSupportServiceSeeder extends Seeder
{
    public const PROJECT_NAME = 'Pemeliharaan IPAL Pejaten Village (Demo)';

    private const CLIENT = 'PT Panca Permata Pejaten';

    private const LOCATION = 'IPAL Pejaten Village, Jakarta Selatan';

    private const MONTHS_RUNNING = 3;

    /** Hari ke-n (1 = tanggal 1) per bulan kontrak. */
    private const SKIPPED_DAYS = [1 => [14], 2 => [9, 23], 3 => [17]];

    private const UNSUBMITTED_DAYS = [1 => [21], 2 => [], 3 => [5]];

    private const REMARKS = [
        'Blower berbunyi kasar, dijadwalkan pengecekan bearing.',
        'Lumpur di bak pengendap mulai tebal, dijadwalkan penyedotan.',
        'Pompa transfer sempat trip, sudah direset dan normal kembali.',
    ];

    public function run(): void
    {
        if (TransProjectHd::query()->where('project_name', self::PROJECT_NAME)->exists()) {
            $this->command?->warn('Data demo sudah ada, tidak dibuat ulang.');

            return;
        }

        config(['mail.default' => 'log']);
        $today = CarbonImmutable::today();
        $start = $today->startOfMonth()->subMonthsNoOverflow(self::MONTHS_RUNNING);

        try {
            $contract = DB::transaction(function () use ($start, $today): TransServiceContract {
                $contract = $this->createContract($start);
                $this->runDays($contract, $start, $today);

                return $contract;
            });
        } finally {
            Carbon::setTestNow();
            Auth::forgetUser();
        }

        $this->command?->info(sprintf('Kontrak demo %s dibuat, mulai %s.', $contract->code, $start->translatedFormat('d M Y')));
    }

    private function createContract(CarbonImmutable $start): TransServiceContract
    {
        $projectType = MsProjectType::query()->where('active', true)->where('category', ProjectCategory::SupportService->value)->firstOrFail();
        $client = MsClient::query()->where('name', self::CLIENT)->firstOrFail();
        $itemUnit = MsItemUnit::query()->where('active', true)
            ->whereHas('item', fn ($query) => $query->where('name', 'Maintenance dan Monitoring IPAL 1 Tahun'))->firstOrFail();

        $this->at($start->subDays(10)->setTime(10, 15), 'marketing@gmail.com');
        $quotation = TransSalesQuotationHd::query()->create([
            'code' => app(GenerateCodeService::class)->next(AutoCodePrefix::TransSalesQuotationHd),
            'transaction_date' => now()->toDateString(),
            'client_id' => $client->id,
            'project_type_id' => $projectType->id,
            'company_id' => $projectType->company_id,
            'payment_type' => 'Termin',
            'vat_type' => VatType::Exclude->value,
            'vat_amount' => 0,
            'discount_total' => 0,
            'subtotal' => 0,
            'grand_total' => 0,
            'notes' => 'Data demo presentasi.',
            'status_id' => MsStatus::query()->where('type', QuotationStatus::type()->value)
                ->where('code', QuotationStatus::Draft->value)->where('active', true)->firstOrFail()->id,
        ]);
        app(ManageQuotationItemsService::class)->save($quotation, [
            'item_id' => $itemUnit->item_id, 'unit_id' => $itemUnit->unit_id, 'qty' => 1, 'unit_price' => 240_000_000,
        ]);
        app(ApplyTermTemplateService::class)->execute($quotation, MsTermHd::query()->where('name', 'Support Service 12 bulan')->firstOrFail());
        app(SendQuotationService::class)->execute($quotation->refresh());

        $this->at($start->subDays(6)->setTime(14, 0), 'marketing@gmail.com');
        app(ApproveQuotationService::class)->execute($quotation->refresh());
        $order = TransSalesOrderHd::query()->where('quotation_hd_id', $quotation->id)->firstOrFail();

        $teknis = $this->user('teknis.ss@gmail.com');
        $this->at($start->subDays(4)->setTime(9, 30), 'ppic@gmail.com');
        $project = app(CreateProjectFromSalesOrderService::class)->execute($order, [
            'pic_employee_id' => $teknis->employee_id,
            'project_name' => self::PROJECT_NAME,
            'start_date' => $start->toDateString(),
            'end_date' => $start->addYear()->subDay()->toDateString(),
            'notes' => 'Data demo presentasi.',
        ]);

        $this->at($start->subDays(3)->setTime(13, 0), 'teknis.ss@gmail.com');

        return app(CreateServiceContractService::class)->execute($project, [
            'transaction_date' => now()->toDateString(),
            'location' => self::LOCATION,
            'service_type' => ServiceType::Full->value,
            'start_date' => $start->toDateString(),
            'end_date' => $start->addYear()->subDay()->toDateString(),
            'supervisor_employee_id' => $this->user('supervisor@gmail.com')->employee_id,
            'operators' => [['employee_id' => $this->user('operator@gmail.com')->employee_id, 'is_primary' => true]],
        ]);
    }

    private function runDays(TransServiceContract $contract, CarbonImmutable $start, CarbonImmutable $today): void
    {
        $order = $contract->project->order;
        $pendingVerification = null;

        for ($day = $start; $day->lt($today); $day = $day->addDay()) {
            $month = (int) $start->diffInMonths($day->startOfMonth()) + 1;

            if ($day->day === 1) {
                $this->at($day->setTime(0, 10));
                app(ActivateServicePeriodsService::class)->execute($day);
            }

            if ($day->day === 2) {
                $this->billMonth($order, $month, $day);
                if ($month > 1) {
                    $this->closePeriod($contract, $month - 1, $day);
                }
            }

            // Tagihan dibayar tanggal 10, kecuali bulan ke-2 yang terlambat; tagihan bulan ini belum dibayar.
            if ($day->day === ($month === 2 ? 18 : 10) && $day->month !== $today->month) {
                $this->payMonth($order, $month, $day);
            }

            if ($pendingVerification !== null) {
                $this->at($day->setTime(8, 30), 'supervisor@gmail.com');
                app(ReviewDailyReportService::class)->verify($pendingVerification);
                $pendingVerification = null;
            }

            $pendingVerification = $this->fillReport($contract, $day, $month);
        }
    }

    /** LKH hari itu: diisi pagi, dikirim sore. Mengembalikan LKH yang diverifikasi Supervisor keesokan paginya. */
    private function fillReport(TransServiceContract $contract, CarbonImmutable $day, int $month): ?TransServiceDailyHd
    {
        if (in_array($day->day, self::SKIPPED_DAYS[$month] ?? [], true)) {
            return null;
        }

        $operator = $this->at($day->setTime(7, 45), 'operator@gmail.com');
        $report = app(StartDailyReportService::class)->execute($contract, $day, $operator->employee);

        if (in_array($day->day, self::UNSUBMITTED_DAYS[$month] ?? [], true)) {
            return null;
        }

        $problem = $day->day % 9 === 0;
        $this->saveRows($report, $problem ? self::REMARKS[$day->day % count(self::REMARKS)] : null);
        $this->at($day->setTime(16, 20), 'operator@gmail.com');
        app(SubmitDailyReportService::class)->execute($report);

        // Satu LKH ditolak karena keterangan kurang jelas, lalu diperbaiki operator keesokan harinya.
        if ($month === 2 && $day->day === 16) {
            $this->at($day->setTime(17, 30), 'supervisor@gmail.com');
            app(ReviewDailyReportService::class)->reject($report->refresh(), 'Lengkapi keterangan kondisi pompa transfer.');
            $this->at($day->addDay()->setTime(7, 30), 'operator@gmail.com');
            app(SaveDailyReportService::class)->execute($report->refresh(), ['notes' => 'Pompa transfer dicek ulang, arus normal 4,2 A.', 'rows' => []]);
            app(SubmitDailyReportService::class)->execute($report->refresh());
        }

        return $report->refresh();
    }

    private function saveRows(TransServiceDailyHd $report, ?string $problem): void
    {
        $rows = $report->details()->orderBy('group_sequence')->orderBy('sequence')->get()
            ->values()
            ->map(fn (TransServiceDailyDt $detail, int $index): array => [
                'id' => $detail->id,
                'condition' => ($problem !== null && $index === 2 ? ServiceCondition::Kurang : ServiceCondition::Normal)->value,
                'work_status' => ServiceWorkStatus::Sudah->value,
                'remarks' => $problem !== null && $index === 2 ? $problem : null,
            ])->all();

        app(SaveDailyReportService::class)->execute($report, ['notes' => $problem !== null ? 'Perlu tindak lanjut, lihat keterangan.' : null, 'rows' => $rows]);
    }

    private function billMonth(TransSalesOrderHd $order, int $month, CarbonImmutable $day): void
    {
        $this->at($day->setTime(9, 0), 'finance@gmail.com');
        $term = $order->terms()->where('term_name', "Bulan ke-{$month}")->firstOrFail();

        app(CreateInvoiceFromTermsService::class)->execute($order, [
            'transaction_date' => $day->toDateString(),
            'due_date' => $day->addDays(14)->toDateString(),
            'bank_account_id' => MsBankAccount::query()->where('active', true)->orderBy('id')->firstOrFail()->id,
            'term_ids' => [$term->id],
        ]);
    }

    private function payMonth(TransSalesOrderHd $order, int $month, CarbonImmutable $day): void
    {
        if (($invoice = $this->unpaidInvoice($order, $month)) !== null) {
            $this->pay($invoice, $day);
        }
    }

    private function unpaidInvoice(TransSalesOrderHd $order, int $month): ?TransSalesInvoiceHd
    {
        return $order->invoices()->whereRelation('status', 'code', InvoiceStatus::Unpaid->value)
            ->whereHas('items.salesTerm', fn ($query) => $query->where('term_name', "Bulan ke-{$month}"))->first();
    }

    private function pay(TransSalesInvoiceHd $invoice, CarbonImmutable $day): void
    {
        $this->at($day->setTime(10, 0), 'finance@gmail.com');
        $payment = app(RecordPaymentService::class)->execute($invoice, [
            'transaction_date' => $day->toDateString(),
            'amount' => $invoice->grand_total,
            'payment_method' => PaymentMethod::Transfer->value,
            'reference_no' => 'TRF-'.$day->format('ymd').'-'.$invoice->id,
        ]);
        $this->at($day->setTime(14, 0), 'finance@gmail.com');
        app(ConfirmPaymentService::class)->execute($payment);
    }

    /** Laporan pemeliharaan bulanan dicetak dari aplikasi, lalu diunggah sebagai laporan bertanda tangan. */
    private function closePeriod(TransServiceContract $contract, int $month, CarbonImmutable $day): void
    {
        $this->at($day->setTime(11, 0), 'teknis.ss@gmail.com');
        $period = TransServicePeriod::query()->where('contract_id', $contract->id)->where('period_no', $month)->firstOrFail();
        if ($period->statusEnum() !== ServicePeriodStatus::Running) {
            throw new RuntimeException("Periode bulan ke-{$month} tidak sedang berjalan.");
        }

        $path = CloseServicePeriodService::storageDirectory($period).'/laporan-bulan-'.$month.'.pdf';
        $data = app(BuildMaintenanceReportService::class)->execute($period);
        Storage::disk('local')->put($path, Pdf::loadView('pdf.maintenance-report', $data)->setPaper('a4', 'landscape')->output());

        app(CloseServicePeriodService::class)->execute($period, $path, [
            'customer_signer_name' => 'Budi Santoso',
            'customer_signer_position' => 'Building Manager',
        ]);
    }

    /** Pindahkan jam aplikasi dan login sebagai pengguna yang mengerjakan langkah itu. */
    private function at(CarbonImmutable $time, ?string $email = null): ?User
    {
        Carbon::setTestNow($time);

        if ($email === null) {
            Auth::forgetUser();

            return null;
        }

        $user = $this->user($email);
        Auth::setUser($user);

        return $user;
    }

    private function user(string $email): User
    {
        return User::query()->with('employee')->where('email', $email)->firstOrFail();
    }
}
