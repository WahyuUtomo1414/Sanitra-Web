<?php

/**
 * Simulasi Support Service satu tahun (1 November 2025 – 5 Desember 2026) dengan 4 kontrak, kejadian bisnis, dan
 * negative case. Jam dimundurkan dengan Carbon::setTestNow, lalu dimajukan hari demi hari; semua langkah memakai
 * service aplikasi yang sama dengan panel (bukan insert langsung). Tidak ada email terkirim (Notification::fake).
 *
 * WAJIB dijalankan lewat tests/simulasi/jalankan.sh (SQLite sementara), jangan pernah di database lokal/staging.
 */

use App\Enums\AutoCodePrefix;
use App\Enums\EmployeePosition;
use App\Enums\ProjectCategory;
use App\Enums\RoleName;
use App\Enums\ServiceType;
use App\Enums\Status\InvoiceStatus;
use App\Enums\Status\OrderStatus;
use App\Enums\Status\ProjectStatus;
use App\Enums\Status\QuotationStatus;
use App\Enums\Status\ServiceContractStatus;
use App\Enums\Status\ServiceDailyStatus;
use App\Enums\Status\ServicePeriodStatus;
use App\Enums\Status\TermStatus;
use App\Models\MsBankAccount;
use App\Models\MsClient;
use App\Models\MsCompany;
use App\Models\MsEmployee;
use App\Models\MsItem;
use App\Models\MsItemUnit;
use App\Models\MsProjectType;
use App\Models\MsStatus;
use App\Models\MsTermHd;
use App\Models\TransSalesInvoiceHd;
use App\Models\TransSalesOrderHd;
use App\Models\TransSalesQuotationHd;
use App\Models\TransServiceContract;
use App\Models\TransServiceDailyHd;
use App\Models\TransServicePeriod;
use App\Models\User;
use App\Notifications\ServiceContractRenewalNotification;
use App\Services\Invoice\CreateInvoiceFromTermsService;
use App\Services\Invoice\VoidInvoiceService;
use App\Services\Payment\ConfirmPaymentService;
use App\Services\Payment\RecordPaymentService;
use App\Services\Payment\RejectPaymentService;
use App\Services\Project\CreateProjectFromSalesOrderService;
use App\Services\Project\OpenProjectIssueService;
use App\Services\Project\ResolveProjectIssueService;
use App\Services\Quotation\ApplyTermTemplateService;
use App\Services\Quotation\ApproveQuotationService;
use App\Services\Quotation\ManageQuotationItemsService;
use App\Services\Quotation\SendQuotationService;
use App\Services\SalesOrder\CloseOrderService;
use App\Services\ServiceContract\ActivateServicePeriodsService;
use App\Services\ServiceContract\BuildMaintenanceReportService;
use App\Services\ServiceContract\CloseServicePeriodService;
use App\Services\ServiceContract\CreateServiceContractService;
use App\Services\ServiceContract\ManageContractOperatorsService;
use App\Services\ServiceContract\ReviewDailyReportService;
use App\Services\ServiceContract\SaveDailyReportService;
use App\Services\ServiceContract\SendRenewalRemindersService;
use App\Services\ServiceContract\StartDailyReportService;
use App\Services\ServiceContract\SubmitDailyReportService;
use App\Services\ServiceContract\UpdateServiceContractService;
use App\Services\Shared\GenerateCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\CompanySeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

if (! app()->environment('testing') || config('database.default') !== 'sqlite') {
    fwrite(STDERR, "Simulasi hanya boleh di SQLite sementara (tests/simulasi/jalankan.sh).\n");
    exit(1);
}

final class SimulasiSupportService
{
    /** @var list<array{0: string, 1: bool, 2: string}> */
    public array $checks = [];

    /** @var list<array{0: string, 1: string, 2: bool, 3: string}> */
    public array $negatives = [];

    /** @var list<string> */
    public array $events = [];

    /** @var array<string, TransServiceContract> */
    public array $contracts = [];

    /** @var array<string, array{type: ServiceType, days: ?array, start: string, operator: string, location: string}> */
    public const PLAN = [
        'A' => ['type' => ServiceType::Full, 'days' => null, 'start' => '2025-12-01', 'operator' => 'joko', 'location' => 'IPAL RS Sehat Sentosa'],
        'B' => ['type' => ServiceType::Half, 'days' => [1, 3, 5], 'start' => '2025-12-01', 'operator' => 'rudi', 'location' => 'IPAL Pabrik Maju Jaya'],
        'C' => ['type' => ServiceType::Full, 'days' => null, 'start' => '2026-03-01', 'operator' => 'joko', 'location' => 'IPAL Hotel Bintang Lima'],
        'D' => ['type' => ServiceType::Half, 'days' => [2, 4, 6], 'start' => '2026-06-01', 'operator' => 'rudi', 'location' => 'IPAL Mall Kota Baru'],
    ];

    public const LAST_DAY = '2026-12-05';

    /** Hari operator tidak mengisi LKH (sakit/cuti): kontrak => [awal, akhir]. */
    public const ABSENCES = ['A' => ['2026-01-12', '2026-01-16'], 'D' => ['2026-09-08', '2026-09-10']];

    /** @var array<string, User> */
    private array $users = [];

    /** @var array<string, int> jumlah LKH yang ditolak lalu diperbaiki */
    public array $rejectedFixed = [];

    /** @var array<string, int> hari layanan tanpa LKH karena operator lupa mengisi */
    public array $forgotten = [];

    private int $dayCounter = 0;

    private int $lkhCounter = 0;

    private ?TransServiceDailyHd $pendingAtClose = null;

    public function run(): void
    {
        Notification::fake();
        Storage::fake('local');
        $this->prepareUsers();

        $day = CarbonImmutable::parse('2025-11-01');
        $last = CarbonImmutable::parse(self::LAST_DAY);

        for (; $day->lte($last); $day = $day->addDay()) {
            $this->at($day, 0, 10);
            app(ActivateServicePeriodsService::class)->execute(now());
            $this->at($day, 7);
            app(SendRenewalRemindersService::class)->execute(now());

            $this->setupContracts($day);
            $this->scenarioEvents($day);
            $this->dailyReports($day);
            $this->monthlyBilling($day);
            $this->monthlyClosing($day);
        }

        $this->finalChecks(CarbonImmutable::parse(self::LAST_DAY));
    }

    // ---------------------------------------------------------------- persiapan

    private function prepareUsers(): void
    {
        // Operator dan supervisor tambahan ikut perusahaan pelaksana Support Service, sama dengan akun contoh.
        $company = MsCompany::findOrFail(CompanySeeder::companyId(CompanySeeder::SUPPORT_SERVICE));
        foreach (['super' => 'super@gmail.com', 'marketing' => 'marketing@gmail.com', 'ppic' => 'ppic@gmail.com', 'teknis' => 'teknis.ss@gmail.com',
            'finance' => 'finance@gmail.com', 'supervisor' => 'supervisor@gmail.com', 'joko' => 'operator@gmail.com'] as $key => $email) {
            $this->users[$key] = User::query()->where('email', $email)->firstOrFail();
        }

        foreach (['rudi' => ['Rudi Hartono', EmployeePosition::Operator, RoleName::Operator], 'sari' => ['Sari Wulandari', EmployeePosition::Operator, RoleName::Operator],
            'dedi' => ['Dedi Kurniawan', EmployeePosition::Supervisor, RoleName::Supervisor]] as $key => [$name, $position, $role]) {
            $employee = MsEmployee::query()->create([
                'code' => app(GenerateCodeService::class)->next(AutoCodePrefix::MsEmployee), 'name' => $name, 'position' => $position->value, 'company_id' => $company->id,
                'email' => $key.'@sim.test', 'phone' => '-', 'active' => true,
            ]);
            $user = (new User)->forceFill(['name' => $name, 'email' => $key.'@sim.test', 'password' => bcrypt('rahasia-simulasi'), 'employee_id' => $employee->id]);
            $user->save();
            $user->syncRoles([$role->value]);
            $this->users[$key] = $user;
        }
    }

    private function at(CarbonImmutable $day, int $hour, int $minute = 0): void
    {
        $moment = $day->setTime($hour, $minute);
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }

    private function as(string $user): void
    {
        Auth::setUser($this->users[$user]);
    }

    private function employee(string $user): MsEmployee
    {
        return $this->users[$user]->employee;
    }

    private function check(string $label, bool $ok, string $detail = ''): void
    {
        $this->checks[] = [$label, $ok, $detail];
    }

    /** Negative case: aksi harus gagal dengan pesan yang memuat $expected. */
    private function expectFail(string $code, string $label, string $expected, Closure $action): void
    {
        try {
            $action();
            $this->negatives[] = [$code, $label, false, 'TIDAK DITOLAK'];
        } catch (Throwable $exception) {
            $message = $exception instanceof ValidationException
                ? implode(' ', Arr::flatten($exception->errors()))
                : $exception->getMessage();
            $this->negatives[] = [$code, $label, str_contains($message, $expected), $message];
        }
    }

    private function event(CarbonImmutable $day, string $text): void
    {
        $this->events[] = $day->toDateString().' — '.$text;
    }

    // ---------------------------------------------------------------- kontrak

    private function setupContracts(CarbonImmutable $day): void
    {
        foreach (self::PLAN as $key => $plan) {
            $start = CarbonImmutable::parse($plan['start']);
            if (! $day->isSameDay($start->subDays(10))) {
                continue;
            }

            $this->at($day, 9);
            $this->as('marketing');
            $order = $this->approvedOrder($plan['location']);
            $this->as('ppic');
            $project = app(CreateProjectFromSalesOrderService::class)->execute($order, [
                'pic_employee_id' => $this->employee('teknis')->id,
                'project_name' => 'Maintenance '.$plan['location'],
                'start_date' => $start->toDateString(),
                'end_date' => $start->addMonthsNoOverflow(11)->endOfMonth()->toDateString(),
            ]);

            $this->at($day->addDays(5), 10);
            $this->as('teknis');
            $data = [
                'transaction_date' => now()->toDateString(),
                'location' => $plan['location'],
                'service_type' => $plan['type']->value,
                'service_days' => $plan['days'],
                'start_date' => $start->toDateString(),
                'end_date' => $start->addMonthsNoOverflow(11)->endOfMonth()->toDateString(),
                'supervisor_employee_id' => $this->employee('supervisor')->id,
                'operators' => [['employee_id' => $this->employee($plan['operator'])->id, 'is_primary' => true]],
            ];

            if ($key === 'B') {
                $this->expectFail('N01', 'Half Service tanpa hari layanan', 'minimal 1 hari', fn () => app(CreateServiceContractService::class)
                    ->execute($project, [...$data, 'service_days' => []]));
                $this->expectFail('N02', 'Kontrak 11 bulan (kurang dari 12)', 'minimal 12 bulan', fn () => app(CreateServiceContractService::class)
                    ->execute($project, [...$data, 'end_date' => $start->addMonthsNoOverflow(10)->endOfMonth()->toDateString()]));
                $this->expectFail('N03', 'Pelaksanaan mulai bukan tanggal 1', 'tanggal 1', fn () => app(CreateServiceContractService::class)
                    ->execute($project, [...$data, 'start_date' => $start->addDays(4)->toDateString()]));
                $this->expectFail('N04', 'Tanpa operator utama', 'tepat satu operator utama', fn () => app(CreateServiceContractService::class)
                    ->execute($project, [...$data, 'operators' => [['employee_id' => $this->employee('rudi')->id, 'is_primary' => false]]]));
                $this->expectFail('N05', 'Operator diisi karyawan non-Operator', 'berjabatan Operator', fn () => app(CreateServiceContractService::class)
                    ->execute($project, [...$data, 'operators' => [['employee_id' => $this->employee('supervisor')->id, 'is_primary' => true]]]));
            }

            $this->contracts[$key] = app(CreateServiceContractService::class)->execute($project, $data);
            $this->event($day->addDays(5), "Kontrak {$key} ({$plan['location']}, {$plan['type']->label()}) dibuat, mulai {$plan['start']}");

            if ($key === 'B') {
                $this->expectFail('N06', 'Kontrak kedua untuk project yang sama', 'sudah memiliki kontrak', fn () => app(CreateServiceContractService::class)
                    ->execute($project, $data));
            }
        }
    }

    private function approvedOrder(string $location): TransSalesOrderHd
    {
        $type = MsProjectType::query()->where('category', ProjectCategory::SupportService->value)->where('active', true)->firstOrFail();
        $item = MsItem::query()->where('name', 'Maintenance dan Monitoring IPAL 1 Tahun')->firstOrFail();
        $client = MsClient::query()->create([
            'code' => app(GenerateCodeService::class)->next(AutoCodePrefix::MsClient), 'name' => 'Klien '.$location, 'email' => substr(md5($location), 0, 8).'@sim.test',
            'phone' => '021555000', 'address' => 'Jakarta', 'active' => true,
        ]);

        $quotation = TransSalesQuotationHd::query()->create([
            'code' => app(GenerateCodeService::class)->next(AutoCodePrefix::TransSalesQuotationHd),
            'transaction_date' => now()->toDateString(), 'client_id' => $client->id, 'project_type_id' => $type->id,
            'company_id' => $type->company_id, 'payment_type' => 'Termin', 'vat_type' => 'none', 'vat_amount' => 0,
            'discount_total' => 0, 'subtotal' => 0, 'grand_total' => 0,
            'status_id' => MsStatus::query()->where('type', QuotationStatus::type()->value)->where('code', QuotationStatus::Draft->value)->firstOrFail()->id,
        ]);
        app(ManageQuotationItemsService::class)->save($quotation, [
            'item_id' => $item->id, 'unit_id' => MsItemUnit::query()->where('item_id', $item->id)->where('active', true)->firstOrFail()->unit_id,
            'qty' => 1, 'unit_price' => 60000000,
        ]);
        app(ApplyTermTemplateService::class)->execute($quotation, MsTermHd::query()->where('name', 'Support Service 12 bulan')->firstOrFail());
        app(SendQuotationService::class)->execute($quotation);
        app(ApproveQuotationService::class)->execute($quotation->refresh());

        return $quotation->refresh()->order;
    }

    // ---------------------------------------------------------------- kejadian

    private function scenarioEvents(CarbonImmutable $day): void
    {
        $date = $day->toDateString();
        $a = $this->contracts['A'] ?? null;
        $b = $this->contracts['B'] ?? null;
        $c = $this->contracts['C'] ?? null;

        // A: pergantian operator utama Joko → Sari mulai 16 Maret.
        if ($date === '2026-03-10' && $a !== null) {
            $this->at($day, 9);
            $this->as('teknis');
            $joko = $a->operators()->where('employee_id', $this->employee('joko')->id)->firstOrFail();
            $this->expectFail('N07', 'Akhiri operator utama sebelum ada pengganti', 'operator utama lain', fn () => app(ManageContractOperatorsService::class)
                ->end($joko, '2026-03-15'));
            $sari = app(ManageContractOperatorsService::class)->add($a, ['employee_id' => $this->employee('sari')->id, 'start_date' => '2026-03-16', 'is_primary' => false]);
            $this->expectFail('N08', 'Operator sama ditambah dua kali di tanggal bertumpuk', 'sudah bertugas', fn () => app(ManageContractOperatorsService::class)
                ->add($a, ['employee_id' => $this->employee('sari')->id, 'start_date' => '2026-04-01']));
            app(ManageContractOperatorsService::class)->makePrimary($sari);
            app(ManageContractOperatorsService::class)->end($joko->refresh(), '2026-03-15');
            $this->event($day, 'A: operator utama diganti Joko → Sari mulai 16 Mar (Joko bertugas s/d 15 Mar)');
        }

        // A: Joko sakit 12–16 Januari, masuk lagi 17 Januari. LKH hanya bisa diisi pada harinya (SS-09), jadi 12–16 Jan
        // tidak bisa disusulkan dan tetap kosong di Laporan Pemeliharaan.
        if ($date === '2026-01-17' && $a !== null) {
            $this->at($day, 8);
            $this->as('joko');
            $this->expectFail('N15', 'LKH susulan kemarin (16 Jan diisi 17 Jan)', 'hari yang sama', fn () => app(StartDailyReportService::class)
                ->execute($a, $day->subDay(), $this->employee('joko')));
            $this->event($day, 'A: Joko sakit 12–16 Jan; 17 Jan susulan 16 Jan ditolak (LKH hanya hari yang sama), 12–16 Jan kosong');
        }

        // D: Sabtu 31 Oktober LKH dikirim, Supervisor cuti sampai 4 November sehingga belum diperiksa saat periode ditutup 3 November.
        if ($date === '2026-10-31' && isset($this->contracts['D'])) {
            $this->pendingAtClose = $this->fillReport('D', $this->contracts['D'], $day, $day, 'rudi', review: false);
            $this->event($day, 'D: LKH 31 Okt dikirim, Supervisor cuti s/d 4 Nov (belum diperiksa)');
        }

        if ($date === '2026-03-17' && $a !== null) {
            $this->at($day, 16);
            $this->as('joko');
            $this->expectFail('N09', 'Operator lama mengisi LKH setelah masa tugasnya berakhir', 'tidak bertugas', fn () => app(StartDailyReportService::class)
                ->execute($a, $day, $this->employee('joko')));
        }

        // B: invoice salah rekening dibatalkan lalu ditagih ulang; pembayaran dengan bukti salah ditolak.
        if ($date === '2026-01-02' && $b !== null) {
            $this->at($day, 10);
            $this->as('finance');
            $invoice = $this->invoiceReadyTerms($b);
            app(VoidInvoiceService::class)->execute($invoice, 'Salah rekening tujuan.');
            $this->event($day, "B: invoice {$invoice->code} dibatalkan (salah rekening) dan ditagih ulang");
        }

        if ($date === '2026-02-05' && $b !== null) {
            $this->at($day, 10);
            $this->as('finance');
            $invoice = $this->unpaidInvoices($b)->first();
            $payment = app(RecordPaymentService::class)->execute($invoice, ['transaction_date' => $date, 'amount' => $invoice->grand_total, 'payment_method' => 'transfer']);
            app(RejectPaymentService::class)->execute($payment, 'Bukti transfer milik invoice lain.');
            $this->event($day, "B: pembayaran {$invoice->code} ditolak (bukti salah), dicatat ulang dan dikonfirmasi");
            $this->pay($invoice);
        }

        // B: tunggakan Maret–Mei → Finance mencatat kendala 1 Juni (layanan ditangguhkan), lunas 18 Juni, selesai 19 Juni.
        if ($date === '2026-06-01' && $b !== null) {
            $this->at($day, 9);
            $this->as('joko');
            $this->expectFail('N10', 'Operator mencatat kendala Support Service', 'Finance atau Teknis', fn () => app(OpenProjectIssueService::class)
                ->execute($b->project, ['issue_date' => $date, 'description' => 'Coba']));
            $this->as('finance');
            app(OpenProjectIssueService::class)->execute($b->project, ['issue_date' => $date, 'description' => 'Tunggakan 3 bulan (Maret–Mei).']);
            $this->event($day, 'B: Finance mencatat kendala tunggakan 3 bulan → layanan ditangguhkan');
        }

        if ($date === '2026-06-03' && $b !== null) {
            $this->at($day, 16);
            $this->as('rudi');
            $this->expectFail('N11', 'LKH saat layanan ditangguhkan', 'ditangguhkan', fn () => app(StartDailyReportService::class)
                ->execute($b, $day, $this->employee('rudi')));
            $this->as('teknis');
            $issue = $b->project->issues()->latest('id')->first();
            $this->expectFail('N12', 'Teknis menyelesaikan kendala buatan Finance', 'Finance', fn () => app(ResolveProjectIssueService::class)
                ->execute($issue, 'Coba'));
        }

        if ($date === '2026-06-18' && $b !== null) {
            $this->at($day, 11);
            $this->as('finance');
            foreach ($this->unpaidInvoices($b) as $invoice) {
                $this->pay($invoice);
            }
            $this->event($day, 'B: klien melunasi semua tunggakan');
        }

        if ($date === '2026-06-19' && $b !== null) {
            $this->at($day, 9);
            $this->as('finance');
            app(ResolveProjectIssueService::class)->execute($b->project->issues()->latest('id')->first(), 'Tunggakan lunas 18 Juni.');
            $this->check('B: project kembali Berjalan setelah kendala selesai', $b->project->refresh()->status->code === ProjectStatus::OnProgress->value, $b->project->status->code);
            $this->event($day, 'B: kendala diselesaikan Finance → layanan berjalan lagi');
        }

        // C: lokasi direnovasi klien 13–20 Juli → Teknis mencatat kendala; supervisor diganti Agustus.
        if ($date === '2026-07-13' && $c !== null) {
            $this->at($day, 8);
            $this->as('teknis');
            app(OpenProjectIssueService::class)->execute($c->project, ['issue_date' => $date, 'description' => 'Area IPAL ditutup klien untuk renovasi.']);
            $this->event($day, 'C: Teknis mencatat kendala renovasi lokasi → layanan ditangguhkan');
        }

        if ($date === '2026-07-21' && $c !== null) {
            $this->at($day, 8);
            $this->as('teknis');
            app(ResolveProjectIssueService::class)->execute($c->project->issues()->latest('id')->first(), 'Renovasi selesai.');
            $this->event($day, 'C: kendala renovasi diselesaikan Teknis');
        }

        if ($date === '2026-08-03' && $c !== null) {
            $this->at($day, 9);
            $this->as('teknis');
            $data = [
                'transaction_date' => $c->transaction_date->toDateString(), 'location' => $c->location, 'service_type' => ServiceType::Half->value,
                'service_days' => [1, 3, 5], 'start_date' => $c->start_date->toDateString(), 'end_date' => $c->end_date->toDateString(),
                'supervisor_employee_id' => $c->supervisor_employee_id,
            ];
            $this->expectFail('N13', 'Ubah jenis layanan setelah periode berjalan', 'tidak dapat diubah', fn () => app(UpdateServiceContractService::class)
                ->execute($c, $data));
            app(UpdateServiceContractService::class)->execute($c, [...$data, 'service_type' => ServiceType::Full->value, 'service_days' => null,
                'supervisor_employee_id' => $this->employee('dedi')->id]);
            $this->event($day, 'C: supervisor kontrak diganti Agus → Dedi');
        }

        // Negative case LKH dan tagihan di tanggal tertentu.
        if ($date === '2026-02-10' && $a !== null) {
            $this->at($day, 16);
            $this->as('joko');
            $this->expectFail('N14', 'LKH tanggal besok', 'akan datang', fn () => app(StartDailyReportService::class)->execute($a, $day->addDay(), $this->employee('joko')));
            $this->expectFail('N16', 'LKH oleh operator yang tidak ditugaskan', 'tidak bertugas', fn () => app(StartDailyReportService::class)->execute($a, $day, $this->employee('rudi')));
            $this->as('finance');
            $nextTerm = $a->periods()->where('period_no', 4)->first()->term;
            $this->expectFail('N17', 'Tagih termin bulan depan (belum Siap Ditagih)', 'Ready to Bill', fn () => $this->createInvoice($a, [$nextTerm->id]));
        }

        if ($date === '2026-02-10' && $b !== null) {
            $this->at($day, 16);
            $this->as('rudi');
            // 10 Feb 2026 Selasa: bukan hari layanan B (Senin/Rabu/Jumat). Dicoba di harinya sendiri (SS-09).
            $this->expectFail('N18', 'LKH Half Service di hari non-layanan', 'bukan hari layanan', fn () => app(StartDailyReportService::class)->execute($b, $day, $this->employee('rudi')));
        }

        if ($date === '2026-04-03' && $a !== null) {
            $this->at($day, 11);
            $this->as('finance');
            $invoice = $this->unpaidInvoices($a)->first();
            $termId = $invoice->items()->value('sales_term_id');
            $this->expectFail('N19', 'Termin yang sudah masuk invoice ditagih lagi', 'Ready to Bill', fn () => $this->createInvoice($a, [$termId]));
            $this->expectFail('N20', 'Nominal bayar tidak sama dengan tagihan', 'sama dengan total invoice', fn () => app(RecordPaymentService::class)
                ->execute($invoice, ['transaction_date' => $date, 'amount' => (float) $invoice->grand_total - 100000, 'payment_method' => 'transfer']));
            $payment = app(RecordPaymentService::class)->execute($invoice, ['transaction_date' => $date, 'amount' => $invoice->grand_total, 'payment_method' => 'transfer']);
            $this->expectFail('N21', 'Pembayaran kedua saat ada yang menunggu verifikasi', 'menunggu verifikasi', fn () => app(RecordPaymentService::class)
                ->execute($invoice, ['transaction_date' => $date, 'amount' => $invoice->grand_total, 'payment_method' => 'transfer']));
            $this->expectFail('N22', 'Batalkan invoice yang punya pembayaran menunggu verifikasi', 'Tolak pembayaran', fn () => app(VoidInvoiceService::class)
                ->execute($invoice, 'Coba'));
            $this->expectFail('N24', 'Tutup SO yang masih punya invoice belum dibayar', 'belum dibayar', fn () => app(CloseOrderService::class)
                ->execute($a->project->order()->first(), 'Coba'));
            app(ConfirmPaymentService::class)->execute($payment);
            $this->expectFail('N23', 'Batalkan invoice yang sudah lunas', 'Belum Dibayar', fn () => app(VoidInvoiceService::class)->execute($invoice->refresh(), 'Coba'));
        }

        if ($date === '2026-05-05' && $a !== null) {
            $this->at($day, 16);
            $this->as('sari');
            $report = app(StartDailyReportService::class)->execute($a, $day, $this->employee('sari'));
            $this->expectFail('N25', 'Kirim LKH dengan baris kosong', 'belum diisi', fn () => app(SubmitDailyReportService::class)->execute($report));
            $rows = $report->details()->get()->map(fn ($detail): array => ['id' => $detail->id, 'condition' => 'N', 'work_status' => 'S'])->all();
            $rows[0]['condition'] = 'K';
            app(SaveDailyReportService::class)->execute($report, ['rows' => $rows]);
            $this->expectFail('N26', 'Kondisi Kurang tanpa keterangan', 'Keterangan wajib', fn () => app(SubmitDailyReportService::class)->execute($report));
            $this->expectFail('N27', 'Verifikasi LKH yang masih Draft', 'berstatus Dikirim', fn () => $this->asReturn('supervisor', fn () => app(ReviewDailyReportService::class)->verify($report->refresh())));
            $rows[0]['remarks'] = 'Grease trap penuh, sudah dikuras.';
            $this->as('sari');
            app(SaveDailyReportService::class)->execute($report, ['rows' => $rows]);
            app(SubmitDailyReportService::class)->execute($report);
            $this->expectFail('N28', 'Ubah LKH yang sudah dikirim', 'tidak dapat diubah', fn () => app(SaveDailyReportService::class)->execute($report->refresh(), ['rows' => $rows]));
            $this->as('supervisor');
            $this->expectFail('N29', 'Tolak LKH tanpa alasan', 'Alasan penolakan wajib', fn () => app(ReviewDailyReportService::class)->reject($report->refresh(), '  '));
            app(ReviewDailyReportService::class)->verify($report->refresh());
            $this->expectFail('N30', 'Verifikasi ulang LKH yang sudah Diverifikasi', 'berstatus Dikirim', fn () => app(ReviewDailyReportService::class)->verify($report->refresh()));
        }

        if ($date === '2026-05-15' && $a !== null) {
            $this->at($day, 9);
            $this->as('teknis');
            $period = $a->periods()->where('period_no', 6)->first();
            $this->expectFail('N31', 'Tutup periode bulan berjalan', 'setelah bulan', fn () => $this->closePeriod($period));
        }

        if ($date === '2026-11-04' && $this->pendingAtClose !== null) {
            $this->at($day, 9);
            $this->as('supervisor');
            $this->expectFail('N35', 'Supervisor memverifikasi LKH di periode yang sudah ditutup', 'sudah ditutup', fn () => app(ReviewDailyReportService::class)
                ->verify($this->pendingAtClose->refresh()));
        }

        if ($date === '2026-12-05' && $a !== null) {
            $this->at($day, 16);
            $this->as('sari');
            $this->expectFail('N33', 'LKH setelah kontrak berakhir', 'tidak aktif', fn () => app(StartDailyReportService::class)->execute($a, $day, $this->employee('sari')));
        }
    }

    private function asReturn(string $user, Closure $action): mixed
    {
        $previous = Auth::user();
        $this->as($user);
        try {
            return $action();
        } finally {
            Auth::setUser($previous);
        }
    }

    // ---------------------------------------------------------------- LKH harian

    private function dailyReports(CarbonImmutable $day): void
    {
        foreach ($this->contracts as $key => $contract) {
            $contract->refresh();
            if ($contract->status->code !== ServiceContractStatus::Active->value || $day->lt($contract->start_date) || $day->gt($contract->end_date)) {
                continue;
            }
            if (! $contract->isServiceDay($day) || $contract->project->refresh()->status->code !== ProjectStatus::OnProgress->value) {
                continue;
            }
            if (isset(self::ABSENCES[$key]) && $day->betweenIncluded(self::ABSENCES[$key][0], self::ABSENCES[$key][1])) {
                continue;
            }
            if ($contract->dailyReports()->whereDate('report_date', $day)->exists()) {
                continue;
            }

            $operatorKey = $contract->operatorOn($this->employee('joko'), $day) ? 'joko'
                : ($contract->operatorOn($this->employee('sari'), $day) ? 'sari' : 'rudi');

            // Sesekali operator lupa mengisi: hari itu tetap tanpa LKH karena tidak bisa disusulkan (SS-09).
            if (++$this->dayCounter % 23 === 0) {
                $this->forgotten[$key] = ($this->forgotten[$key] ?? 0) + 1;

                continue;
            }
            $this->fillReport($key, $contract, $day, $day, $operatorKey);
        }
    }

    /** Operator mengisi dan mengirim LKH, Supervisor memeriksa (sesekali menolak, lalu operator memperbaiki). */
    private function fillReport(string $key, TransServiceContract $contract, CarbonImmutable $day, CarbonImmutable $fillDay, string $operatorKey, bool $review = true): ?TransServiceDailyHd
    {
        $this->lkhCounter++;
        $this->at($fillDay, $fillDay->isSameDay($day) ? 16 : 8);
        $this->as($operatorKey);
        $report = app(StartDailyReportService::class)->execute($contract, $day, $this->employee($operatorKey));
        $rows = $report->details()->get()->map(fn ($detail): array => ['id' => $detail->id, 'condition' => 'N', 'work_status' => 'S'])->values()->all();
        if ($this->lkhCounter % 9 === 0) {
            $rows[$this->lkhCounter % count($rows)]['condition'] = $this->lkhCounter % 27 === 0 ? 'R' : 'K';
            $rows[$this->lkhCounter % count($rows)]['remarks'] = 'Temuan lapangan hari ke-'.$this->lkhCounter.', sudah ditangani.';
        }
        app(SaveDailyReportService::class)->execute($report, ['rows' => $rows, 'notes' => 'LKH '.$day->toDateString()]);
        app(SubmitDailyReportService::class)->execute($report);

        if (! $review) {
            return $report;
        }

        $this->at($fillDay, 19);
        $this->as($contract->supervisor_employee_id === $this->employee('dedi')->id ? 'dedi' : 'supervisor');
        if ($this->lkhCounter % 15 === 0) {
            // Ditolak, diperbaiki operator keesokan harinya, lalu diverifikasi.
            $supervisor = Auth::user();
            app(ReviewDailyReportService::class)->reject($report->refresh(), 'Foto grease trap belum dilampirkan.');
            $this->at($fillDay->addDay(), 8);
            $this->as($operatorKey);
            app(SaveDailyReportService::class)->execute($report->refresh(), ['rows' => $rows, 'notes' => 'Diperbaiki setelah ditolak.']);
            app(SubmitDailyReportService::class)->execute($report->refresh());
            $this->at($fillDay->addDay(), 10);
            Auth::setUser($supervisor);
            $this->rejectedFixed[$key] = ($this->rejectedFixed[$key] ?? 0) + 1;
        }
        app(ReviewDailyReportService::class)->verify($report->refresh());

        return $report;
    }

    // ---------------------------------------------------------------- tagihan

    private function monthlyBilling(CarbonImmutable $day): void
    {
        if ($day->day !== 2) {
            return;
        }

        foreach ($this->contracts as $key => $contract) {
            $this->at($day, 10);
            $this->as('finance');
            if ($key === 'B' && $day->toDateString() === '2026-01-02') {
                continue; // ditangani di skenario (invoice dibatalkan lalu ditagih ulang)
            }
            $invoice = $this->invoiceReadyTerms($contract);
            if ($invoice === null) {
                continue;
            }

            // Pola bayar: A tepat waktu (5 hari), B menunggak Maret–Mei, C/D tepat waktu. A tagihan terakhir dibayar 5 Des 2026.
            $late = $key === 'B' && in_array($day->format('Y-m'), ['2026-03', '2026-04', '2026-05'], true);
            $handledInScenario = ($key === 'B' && $day->format('Y-m') === '2026-02') || ($key === 'A' && $day->format('Y-m') === '2026-04');
            // Pembayaran yang jatuh setelah akhir simulasi belum terjadi (invoice tetap Belum Dibayar, belum jatuh tempo).
            if (! $late && ! $handledInScenario && $day->addDays(5)->lte(self::LAST_DAY)) {
                $this->at($day->addDays(5), 11);
                $this->pay($invoice);
            }
        }
    }

    private function invoiceReadyTerms(TransServiceContract $contract): ?TransSalesInvoiceHd
    {
        $order = $contract->project->order()->first();
        $ready = $order->terms()->whereHas('status', fn ($query) => $query->where('code', TermStatus::ReadyToBill->value))->pluck('id')->all();

        return $ready === [] ? null : $this->createInvoice($contract, $ready);
    }

    /** @param list<int> $termIds */
    private function createInvoice(TransServiceContract $contract, array $termIds): TransSalesInvoiceHd
    {
        return app(CreateInvoiceFromTermsService::class)->execute($contract->project->order()->first(), [
            'term_ids' => $termIds,
            'transaction_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'bank_account_id' => MsBankAccount::query()->where('active', true)->firstOrFail()->id,
        ]);
    }

    private function unpaidInvoices(TransServiceContract $contract)
    {
        return $contract->project->order()->first()->invoices()
            ->whereHas('status', fn ($query) => $query->where('code', InvoiceStatus::Unpaid->value))->orderBy('id')->get();
    }

    private function pay(TransSalesInvoiceHd $invoice): void
    {
        $previous = Auth::user();
        $this->as('finance');
        $payment = app(RecordPaymentService::class)->execute($invoice->refresh(), [
            'transaction_date' => now()->toDateString(), 'amount' => $invoice->grand_total, 'payment_method' => 'transfer',
        ]);
        app(ConfirmPaymentService::class)->execute($payment);
        Auth::setUser($previous);
    }

    // ---------------------------------------------------------------- tutup periode

    private function monthlyClosing(CarbonImmutable $day): void
    {
        if ($day->day !== 3) {
            return;
        }

        foreach ($this->contracts as $key => $contract) {
            $this->at($day, 14);
            $this->as('teknis');

            // C: periode April sengaja terlambat ditutup (laporan bertanda tangan klien belum kembali).
            if ($key === 'C' && $day->toDateString() === '2026-05-03') {
                $this->event($day, 'C: tutup periode April tertunda, laporan bertanda tangan klien belum kembali');

                continue;
            }
            if ($key === 'C' && $day->toDateString() === '2026-06-03') {
                $this->expectFail('N34', 'Tutup periode Mei sebelum April ditutup', 'periode sebelumnya', fn () => $this->closePeriod(
                    $contract->periods()->where('period_no', 3)->first()));
            }

            if ($key === 'A' && $day->toDateString() === '2026-06-03') {
                $may = $contract->periods()->where('period_no', 6)->first();
                $this->expectFail('N32', 'Tutup periode tanpa file bertanda tangan', 'wajib diunggah', fn () => app(CloseServicePeriodService::class)
                    ->execute($may, CloseServicePeriodService::storageDirectory($may).'/tidak-ada.pdf'));
            }

            $periods = $contract->periods()->whereHas('status', fn ($query) => $query->where('code', ServicePeriodStatus::Running->value))
                ->whereDate('end_date', '<', $day)->orderBy('period_no')->get();
            foreach ($periods as $period) {
                $unverified = $period->unverifiedDailyReportCount();
                if ($unverified > 0) {
                    $this->event($day, "{$key}: periode {$period->label()} ditutup dengan {$unverified} LKH belum diverifikasi; modal Tutup Periode memperingatkan, LKH dikunci dan tidak masuk laporan");
                }
                $this->renderReport($key, $period);
                $this->closePeriod($period);
            }
        }
    }

    private function closePeriod(TransServicePeriod $period): void
    {
        $path = CloseServicePeriodService::storageDirectory($period).'/laporan-ttd.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 simulasi');
        app(CloseServicePeriodService::class)->execute($period, $path, ['customer_signer_name' => 'Perwakilan Klien']);
    }

    /** @var array<string, array{periods: int, verified: int, serviceDays: int, issues: int, bytes: int}> */
    public array $reports = [];

    private function renderReport(string $key, TransServicePeriod $period): void
    {
        $data = app(BuildMaintenanceReportService::class)->execute($period);
        $pdf = Pdf::loadView('pdf.maintenance-report', $data)->setPaper('a4', 'landscape')->output();
        $serviceDays = 0;
        for ($date = $period->start_date->copy(); $date->lte($period->end_date); $date->addDay()) {
            $serviceDays += $period->contract->isServiceDay($date) ? 1 : 0;
        }
        $verified = $period->dailyReports()->whereHas('status', fn ($query) => $query->where('code', ServiceDailyStatus::Verified->value))->count();
        $this->reports[$key][] = [$period->label(), $verified, $serviceDays, count($data['conditionNotes'] ?? []), strlen($pdf)];
    }

    // ---------------------------------------------------------------- pemeriksaan akhir

    private function finalChecks(CarbonImmutable $today): void
    {
        $this->at($today, 12);
        $expected = [
            // kunci => [periode ditutup, status kontrak, status project, progres, status SO]
            'A' => [12, ServiceContractStatus::Ended, ProjectStatus::Completed, 100, OrderStatus::Closed],
            'B' => [12, ServiceContractStatus::Ended, ProjectStatus::Completed, 100, OrderStatus::Closed],
            'C' => [9, ServiceContractStatus::Active, ProjectStatus::OnProgress, 75, OrderStatus::Open],
            'D' => [6, ServiceContractStatus::Active, ProjectStatus::OnProgress, 50, OrderStatus::Open],
        ];

        foreach ($this->contracts as $key => $contract) {
            $contract->refresh();
            $project = $contract->project->refresh();
            $order = $project->order()->first();
            [$closed, $contractStatus, $projectStatus, $progress, $orderStatus] = $expected[$key];

            $this->check("{$key}: periode ditutup = {$closed}", $contract->closedPeriodCount() === $closed, (string) $contract->closedPeriodCount());
            $this->check("{$key}: status kontrak {$contractStatus->value}", $contract->status->code === $contractStatus->value, $contract->status->code);
            $this->check("{$key}: status project {$projectStatus->value}", $project->status->code === $projectStatus->value, $project->status->code);
            $this->check("{$key}: progres {$progress}%", (int) $project->progress_percentage === $progress, (string) $project->progress_percentage);
            if ($orderStatus !== null) {
                $this->check("{$key}: status SO {$orderStatus->value}", $order->status->code === $orderStatus->value, $order->status->code.' '.($order->close_reason?->value ?? ''));
            }

            // Termin: tiap periode yang sudah dimulai ditagih tepat sekali (invoice aktif), periode Terjadwal belum ditagih.
            foreach ($contract->periods()->with(['status', 'term.status'])->orderBy('period_no')->get() as $period) {
                $activeInvoices = $period->term->invoiceDetails()->whereHas('invoice.status', fn ($query) => $query->where('code', '!=', InvoiceStatus::Void->value))->count();
                $started = $period->statusEnum() !== ServicePeriodStatus::Scheduled;
                if ($activeInvoices !== ($started ? 1 : 0)) {
                    $this->check("{$key}: termin {$period->term->term_name} ditagih ".($started ? 'sekali' : 'belum'), false, "invoice aktif {$activeInvoices}");
                }
            }
            $this->check("{$key}: tiap termin periode berjalan/ditutup ditagih tepat sekali", ! collect($this->checks)->contains(fn ($row) => str_starts_with($row[0], "{$key}: termin ")), '');

            $paid = (float) $order->invoices()->whereHas('status', fn ($query) => $query->where('code', InvoiceStatus::Paid->value))->sum('grand_total');
            $billed = (float) $order->invoices()->whereHas('status', fn ($query) => $query->where('code', '!=', InvoiceStatus::Void->value))->sum('grand_total');
            if ($closed === 12) {
                $this->check("{$key}: total tagihan = nilai SO", abs($billed - (float) $order->grand_total) < 0.01, number_format($billed, 0, ',', '.').' / '.number_format((float) $order->grand_total, 0, ',', '.'));
            }
            $overdue = $order->invoices()->whereHas('status', fn ($query) => $query->where('code', InvoiceStatus::Unpaid->value))->whereDate('due_date', '<', $today)->count();
            $this->check("{$key}: tidak ada invoice lewat jatuh tempo", $overdue === 0, (string) $overdue);
            $this->check("{$key}: tagihan lunas / ditagih", $closed === 12 ? abs($paid - $billed) < 0.01 : $paid <= $billed, number_format($paid, 0, ',', '.').' / '.number_format($billed, 0, ',', '.'));

            $pending = $contract->dailyReports()->whereHas('status', fn ($query) => $query->whereIn('code', [ServiceDailyStatus::Draft->value, ServiceDailyStatus::Submitted->value, ServiceDailyStatus::Rejected->value]))->count();
            $expectedPending = $key === 'D' ? 1 : 0;
            $this->check("{$key}: LKH belum diverifikasi = {$expectedPending}", $pending === $expectedPending, (string) $pending);

            $remindersForContract = collect(Notification::sentNotifications())->flatten(3)
                ->filter(fn ($sent) => is_array($sent) && ($sent['notification'] ?? null) instanceof ServiceContractRenewalNotification && $sent['notification']->contract->is($contract))->count();
            $shouldRemind = $contract->renewal_reminder_date->lte($today);
            $this->check("{$key}: pengingat perpanjangan ".($shouldRemind ? "terkirim sekali ({$contract->renewal_reminder_date->toDateString()})" : 'belum waktunya'),
                $shouldRemind ? ($remindersForContract >= 1 && $contract->renewal_reminded_at !== null) : $remindersForContract === 0, "notifikasi {$remindersForContract}");
        }
    }
}

$simulation = new SimulasiSupportService;
$startedAt = microtime(true);
try {
    $simulation->run();
} catch (Throwable $exception) {
    fwrite(STDERR, sprintf("GAGAL pada %s: %s\n%s:%d\n%s\n", now()->toDateTimeString(), $exception->getMessage(), $exception->getFile(), $exception->getLine(),
        collect($exception->getTrace())->take(8)->map(fn ($frame) => ($frame['file'] ?? '?').':'.($frame['line'] ?? '?'))->implode("\n")));
    exit(1);
}
Carbon::setTestNow();
CarbonImmutable::setTestNow();

$out = [];
$out[] = '# Simulasi Support Service 1 November 2025 – 5 Desember 2026';
$out[] = sprintf('Selesai dalam %.1f detik.', microtime(true) - $startedAt);
$out[] = '';
$out[] = '## Kontrak';
foreach ($simulation->contracts as $key => $contract) {
    $contract->refresh();
    $out[] = sprintf('- %s: %s — %s, %s s/d %s, LKH %d (ditolak lalu diperbaiki %d, lupa diisi %d)', $key, $contract->code, $contract->location, $contract->start_date->toDateString(),
        $contract->end_date->toDateString(), $contract->dailyReports()->count(), $simulation->rejectedFixed[$key] ?? 0, $simulation->forgotten[$key] ?? 0);
}
$out[] = '';
$out[] = '## Kejadian';
foreach ($simulation->events as $event) {
    $out[] = '- '.$event;
}
$out[] = '';
$out[] = '## Laporan Pemeliharaan per periode (LKH terverifikasi / hari layanan, catatan K/R, ukuran PDF)';
foreach ($simulation->reports as $key => $rows) {
    $out[] = "- {$key}: ".implode('; ', array_map(fn ($row) => "{$row[0]} {$row[1]}/{$row[2]} K/R {$row[3]} ".round($row[4] / 1024).'KB', $rows));
}
$out[] = '';
$out[] = '## Negative case';
foreach ($simulation->negatives as [$code, $label, $ok, $message]) {
    $out[] = sprintf('- [%s] %s %s — %s', $ok ? 'OK' : 'GAGAL', $code, $label, $message);
}
$out[] = '';
$out[] = '## Pemeriksaan akhir';
foreach ($simulation->checks as [$label, $ok, $detail]) {
    $out[] = sprintf('- [%s] %s%s', $ok ? 'OK' : 'GAGAL', $label, $detail !== '' ? " ({$detail})" : '');
}

$report = implode("\n", $out)."\n";
file_put_contents(getenv('SIMULASI_HASIL') ?: storage_path('logs/simulasi-support-service.md'), $report);
echo $report;
