<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\BastAnswer;
use App\Enums\PaymentMethod;
use App\Enums\Status\QuotationStatus;
use App\Enums\VatType;
use App\Models\MsBankAccount;
use App\Models\MsBastTemplate;
use App\Models\MsClient;
use App\Models\MsEmployee;
use App\Models\MsItem;
use App\Models\MsProjectType;
use App\Models\MsStatus;
use App\Models\MsTermHd;
use App\Models\MsUnit;
use App\Models\TransBast;
use App\Models\TransBastDt;
use App\Models\TransProjectDt;
use App\Models\TransProjectHd;
use App\Models\TransProjectPlanningDt;
use App\Models\TransProjectPlanningHd;
use App\Models\TransSalesOrderHd;
use App\Models\TransSalesQuotationHd;
use App\Models\TransSalesTerm;
use App\Models\User;
use App\Services\Bast\BastPdfDataService;
use App\Services\Bast\CreateBastService;
use App\Services\Bast\UpdateBastService;
use App\Services\Bast\UploadSignedBastService;
use App\Services\Invoice\CreateInvoiceFromTermsService;
use App\Services\Payment\ConfirmPaymentService;
use App\Services\Payment\RecordPaymentService;
use App\Services\Project\CheckConstructionStageService;
use App\Services\Project\CreateProjectFromSalesOrderService;
use App\Services\Project\FinalizeProjectPlanningService;
use App\Services\Project\OpenProjectIssueService;
use App\Services\Project\ResolveProjectIssueService;
use App\Services\Project\SaveProjectPlanningService;
use App\Services\Quotation\ApplyTermTemplateService;
use App\Services\Quotation\ApproveQuotationService;
use App\Services\Quotation\ManageQuotationItemsService;
use App\Services\Quotation\SendQuotationService;
use App\Services\Shared\GenerateCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh Konstruksi bertingkat untuk uji UI: dua project dari quotation sampai BAST, dibuat lewat service
 * aplikasi (status, progres, kunci invoice, dan log monitoring sama seperti input lewat UI). Waktu dimundurkan
 * dengan Carbon::setTestNow supaya tanggal transaksi dan tanggal centang membentuk timeline nyata.
 *
 * 1. RSUD Tugu Koja: selesai (semua termin lunas, BAST I dan II bertanda tangan, Sales Order selesai).
 * 2. RSUD Cilincing: terlambat dari planning dan sedang terkendala (kendala terbuka).
 *
 * Nama memakai data realistis; penanda data contoh hanya di kolom catatan (MARKER). Dilewati bila sudah ada.
 * Jalankan: php artisan db:seed --class=KonstruksiSampleSeeder
 */
class KonstruksiSampleSeeder extends Seeder
{
    private const MARKER = 'Data dummy demo Konstruksi';

    /** Akun Teknis yang mencentang tahap dan membuka kendala. */
    protected string $teknisEmail = 'teknis@gmail.com';

    public function run(): void
    {
        if (TransSalesQuotationHd::query()->where('notes', 'like', self::MARKER.'%')->exists()) {
            $this->command?->warn('Data contoh Konstruksi sudah ada, dilewati.');

            return;
        }

        $previousUser = Auth::user();

        try {
            DB::transaction(function (): void {
                $this->completedProject();
                $this->blockedProject();
            });
        } finally {
            Carbon::setTestNow();
            $previousUser !== null ? Auth::setUser($previousUser) : Auth::forgetUser();
        }
    }

    /**
     * Project 1: Juni–September 2026, sesuai jadwal, semua termin lunas, BAST I dan II bertanda tangan.
     */
    private function completedProject(): void
    {
        $order = $this->approvedOrder(
            client: 'RSUD Tugu Koja',
            template: 'Konstruksi DP 20 / 40 / 35 / Retensi 5',
            items: [
                ['Pembangunan Sistem IPAL Biofilter', 850_000_000, 'IPAL biofilter anaerob-aerob kapasitas 50 m³/hari.'],
                ['Instalasi Mekanikal dan Elektrikal IPAL', 175_000_000, 'Pompa, blower, dan panel kontrol.'],
            ],
            dates: ['created' => '2026-05-11', 'sent' => '2026-05-13', 'approved' => '2026-05-20'],
            notes: self::MARKER.' #1 (project selesai). Penawaran IPAL biofilter 50 m³/hari RSUD Tugu Koja.',
        );

        $project = $this->project($order, '2026-05-25', [
            'pic' => EmployeeSeeder::TEKNIS_KONSTRUKSI,
            'project_name' => 'Pembangunan IPAL Biofilter 50 m³/hari RSUD Tugu Koja',
            'start_date' => '2026-06-01',
            'end_date' => '2026-09-30',
            'notes' => self::MARKER.' #1: alur lengkap sampai selesai.',
        ]);

        $this->planning($project, '2026-05-28', [
            'Galian Tanah' => [
                'Galian tanah mekanis' => ['2026-06-11', '2026-06-24', ['Galian bak IPAL kedalaman 3,5 m', 'Perkuatan dinding galian']],
                'Pembuangan tanah galian' => ['2026-06-15', '2026-06-26', ['Angkut tanah ke lokasi buangan']],
            ],
            'Instalasi MEP' => [
                'Instalasi pompa & blower' => ['2026-07-29', '2026-08-12', ['Pompa submersible 2 unit', 'Blower 2 unit']],
                'Instalasi panel listrik' => ['2026-08-05', '2026-08-18', ['Panel kontrol otomatis', 'Kabel daya dan grounding']],
                'Instalasi perpipaan' => ['2026-07-29', '2026-08-20', ['Pipa inlet/outlet PVC', 'Pipa udara blower']],
            ],
        ], [
            'Mobilisasi > Personel' => ['2026-06-01', '2026-06-03'],
            'Mobilisasi > Peralatan' => ['2026-06-02', '2026-06-05'],
            'Persiapan > Pembuatan bedeng' => ['2026-06-04', '2026-06-09'],
            'Persiapan > Pembuatan penutup proyek' => ['2026-06-06', '2026-06-10'],
            'Bekisting & Pembesian' => ['2026-06-25', '2026-07-20'],
            'Coring' => ['2026-07-21', '2026-07-28'],
            'Finishing > Plester' => ['2026-08-19', '2026-08-25'],
            'Finishing > Aci' => ['2026-08-24', '2026-08-28'],
            'Finishing > Cat / water proofing' => ['2026-08-27', '2026-09-02'],
            'Finishing > Pemasangan manhole' => ['2026-08-31', '2026-09-03'],
            'Test & Commissioning' => ['2026-09-04', '2026-09-10'],
            'BAST I' => ['2026-09-11', '2026-09-11'],
            'Masa Pemeliharaan' => ['2026-09-12', '2026-09-28'],
            'BAST II' => ['2026-09-29', '2026-09-30'],
        ], 'Jadwal mengikuti kurva S penawaran. Pekerjaan sipil dikerjakan subkon lokal, MEP oleh tim internal.');

        $this->payTerm($order, 'Uang Muka', invoiced: '2026-06-01', paid: '2026-06-08');

        $this->check($project, [
            ['Personel', '2026-06-03', 'Site manager, pelaksana, dan 12 tukang tiba di lokasi.'],
            ['Peralatan', '2026-06-05', 'Excavator mini, molen, dan perancah tiba.'],
            ['Pembuatan bedeng', '2026-06-09', null],
            ['Pembuatan penutup proyek', '2026-06-10', 'Pagar seng keliling area kerja terpasang.'],
            ['Galian tanah mekanis', '2026-06-24', null],
            ['Pembuangan tanah galian', '2026-06-26', null],
            ['Bekisting & Pembesian', '2026-07-21', 'Selesai sehari lebih lambat karena pengecoran menunggu cuaca.'],
            ['Coring', '2026-07-28', null],
            ['Instalasi pompa & blower', '2026-08-12', null],
            ['Instalasi panel listrik', '2026-08-18', null],
        ]);

        $this->payTerm($order, 'Progres 1', invoiced: '2026-08-19', paid: '2026-09-02');

        $this->check($project, [
            ['Instalasi perpipaan', '2026-08-20', null],
            ['Plester', '2026-08-25', null],
            ['Aci', '2026-08-28', null],
            ['Cat / water proofing', '2026-09-02', 'Waterproofing coating 2 lapis di dinding dalam bak.'],
            ['Pemasangan manhole', '2026-09-03', null],
            ['Test & Commissioning', '2026-09-10', 'Uji debit dan uji kualitas effluent lolos baku mutu.'],
            ['BAST I', '2026-09-11', null],
        ]);
        $this->bast($project, 'BAST I', '2026-09-11', '2026-09-12', 'Serah terima pertama pekerjaan IPAL biofilter. Unit beroperasi normal saat uji coba 7 hari.');

        $this->payTerm($order, 'Progres 2', invoiced: '2026-09-12', paid: '2026-09-26');

        $this->check($project, [
            ['Masa Pemeliharaan', '2026-09-28', 'Tidak ada keluhan selama masa pemeliharaan.'],
            ['BAST II', '2026-09-30', null],
        ]);
        $this->bast($project, 'BAST II', '2026-09-30', '2026-10-01', 'Serah terima akhir setelah masa pemeliharaan selesai.');

        $this->payTerm($order, 'Retensi', invoiced: '2026-10-01', paid: '2026-10-15');
    }

    /**
     * Project 2: mulai September 2026. Galian molor karena air tanah (kendala sudah selesai), lalu bekisting
     * dinding berhenti karena besi terlambat: kendala terbuka, project Terkendala, realisasi di bawah rencana.
     */
    private function blockedProject(): void
    {
        $order = $this->approvedOrder(
            client: 'RSUD Cilincing',
            template: 'Konstruksi DP 30 / 65 / Retensi 5',
            items: [
                ['Pembangunan Sistem IPAL Biofilter', 1_240_000_000, 'IPAL komunal kapasitas 80 m³/hari.'],
                ['Pembangunan Bendung dan Saluran Air Limbah', 210_000_000, 'Saluran pengumpul dari gedung rawat inap.'],
            ],
            dates: ['created' => '2026-08-24', 'sent' => '2026-08-26', 'approved' => '2026-09-02'],
            notes: self::MARKER.' #2 (project terkendala, terlambat dari planning). Penawaran IPAL 80 m³/hari RSUD Cilincing.',
        );

        $project = $this->project($order, '2026-09-07', [
            'pic' => EmployeeSeeder::TEKNIS_KONSTRUKSI,
            'project_name' => 'Pembangunan IPAL Komunal 80 m³/hari RSUD Cilincing',
            'start_date' => '2026-09-14',
            'end_date' => '2027-01-29',
            'notes' => self::MARKER.' #2: terlambat dari planning dan ada kendala terbuka.',
        ]);

        $this->planning($project, '2026-09-10', [
            'Galian Tanah' => [
                'Galian tanah mekanis' => ['2026-09-24', '2026-10-09', ['Galian bak IPAL kedalaman 4 m']],
                'Dewatering' => ['2026-09-28', '2026-10-14', ['Pompa dewatering selama galian']],
            ],
            'Bekisting & Pembesian' => [
                'Lantai kerja & pembesian pelat dasar' => ['2026-10-12', '2026-10-24', ['Lantai kerja K-125', 'Pembesian pelat dasar D16']],
                'Bekisting & pembesian dinding bak' => ['2026-10-22', '2026-11-11', ['Bekisting multiplek 18 mm', 'Pembesian dinding D13']],
                'Pengecoran dinding bak' => ['2026-11-09', '2026-11-20', ['Beton ready mix K-300']],
            ],
        ], [
            'Mobilisasi > Personel' => ['2026-09-14', '2026-09-16'],
            'Mobilisasi > Peralatan' => ['2026-09-15', '2026-09-18'],
            'Persiapan > Pembuatan bedeng' => ['2026-09-17', '2026-09-23'],
            'Persiapan > Pembuatan penutup proyek' => ['2026-09-19', '2026-09-25'],
            'Coring' => ['2026-11-21', '2026-11-27'],
            'Instalasi MEP' => ['2026-11-28', '2026-12-23'],
            'Finishing > Plester' => ['2026-12-21', '2026-12-29'],
            'Finishing > Aci' => ['2026-12-28', '2027-01-02'],
            'Finishing > Cat / water proofing' => ['2027-01-02', '2027-01-07'],
            'Finishing > Pemasangan manhole' => ['2027-01-05', '2027-01-08'],
            'Test & Commissioning' => ['2027-01-09', '2027-01-15'],
            'BAST I' => ['2027-01-16', '2027-01-16'],
            'Masa Pemeliharaan' => ['2027-01-18', '2027-01-27'],
            'BAST II' => ['2027-01-28', '2027-01-29'],
        ], 'Area kerja di belakang gedung rawat inap; jam kerja alat berat dibatasi 08.00–16.00.');

        $this->payTerm($order, 'Uang Muka', invoiced: '2026-09-11', paid: '2026-09-21');

        $this->check($project, [
            ['Personel', '2026-09-18', 'Tim tiba dua hari lebih lambat dari rencana.'],
            ['Peralatan', '2026-09-21', null],
            ['Pembuatan bedeng', '2026-09-28', null],
            ['Pembuatan penutup proyek', '2026-10-01', null],
        ]);

        // Kendala 1: air tanah tinggi, sudah diselesaikan.
        $galian = $this->stage($project, 'Galian tanah mekanis');
        $this->at('2026-10-08 10:00', 'teknis@gmail.com');
        $issue = app(OpenProjectIssueService::class)->execute($project, [
            'issue_date' => '2026-10-08',
            'project_dt_id' => $galian->id,
            'description' => 'Muka air tanah naik setelah hujan tiga hari, galian bak tergenang ±60 cm.',
        ]);
        $this->at('2026-10-13 15:00', 'ppic@gmail.com');
        app(ResolveProjectIssueService::class)->execute($issue, 'Dua pompa dewatering tambahan dipasang; galian dilanjutkan.');

        $this->check($project, [
            ['Galian tanah mekanis', '2026-10-19', 'Molor 10 hari dari rencana karena genangan.'],
            ['Dewatering', '2026-10-26', null],
            ['Lantai kerja & pembesian pelat dasar', '2026-11-06', null],
        ]);

        // Kendala 2: besi terlambat, masih terbuka → project Terkendala.
        $this->at('2026-11-20 09:30', 'teknis@gmail.com');
        app(OpenProjectIssueService::class)->execute($project, [
            'issue_date' => '2026-11-20',
            'project_dt_id' => $this->stage($project, 'Bekisting & pembesian dinding bak')->id,
            'description' => 'Pengiriman besi beton D13 dan D16 dari supplier tertunda ±2 minggu. Pembesian dinding bak berhenti.',
        ]);
    }

    /**
     * Quotation Draft → item → template termin → Dikirim → Disetujui (Sales Order dibuat).
     *
     * @param  list<array{0: string, 1: int, 2: string}>  $items
     * @param  array{created: string, sent: string, approved: string}  $dates
     */
    protected function approvedOrder(string $client, string $template, array $items, array $dates, string $notes): TransSalesOrderHd
    {
        $this->at($dates['created'].' 09:00', 'marketing@gmail.com');
        $type = MsProjectType::query()->where('name', ProjectSeeder::KONSTRUKSI)->firstOrFail();
        $quotation = TransSalesQuotationHd::query()->create([
            'code' => app(GenerateCodeService::class)->next(AutoCodePrefix::TransSalesQuotationHd),
            'transaction_date' => $dates['created'],
            'client_id' => MsClient::query()->where('name', $client)->firstOrFail()->id,
            'project_type_id' => $type->id,
            'company_id' => $type->company_id,
            'payment_type' => 'Termin',
            'vat_type' => VatType::Exclude->value,
            'vat_amount' => 0,
            'discount_total' => 0,
            'subtotal' => 0,
            'grand_total' => 0,
            'status_id' => MsStatus::query()->where('type', QuotationStatus::type()->value)
                ->where('code', QuotationStatus::Draft->value)->where('active', true)->firstOrFail()->id,
            'notes' => $notes,
        ]);

        $unitId = MsUnit::query()->where('code', 'PKT')->firstOrFail()->id;
        foreach ($items as [$item, $price, $itemNotes]) {
            app(ManageQuotationItemsService::class)->save($quotation, [
                'item_id' => MsItem::query()->where('name', $item)->firstOrFail()->id,
                'unit_id' => $unitId,
                'qty' => 1,
                'unit_price' => $price,
                'notes' => $itemNotes,
            ]);
        }
        app(ApplyTermTemplateService::class)->execute($quotation, MsTermHd::query()->where('name', $template)->firstOrFail());

        $this->at($dates['sent'].' 10:00', 'marketing@gmail.com');
        app(SendQuotationService::class)->execute($quotation);

        $this->at($dates['approved'].' 14:00', 'marketing@gmail.com');
        app(ApproveQuotationService::class)->execute($quotation->refresh());

        return TransSalesOrderHd::query()->where('quotation_hd_id', $quotation->id)->firstOrFail();
    }

    /**
     * @param  array{pic: string, project_name: string, start_date: string, end_date: string, notes: string}  $data
     */
    protected function project(TransSalesOrderHd $order, string $date, array $data): TransProjectHd
    {
        $this->at($date.' 09:00', 'ppic@gmail.com');

        return app(CreateProjectFromSalesOrderService::class)->execute($order, [
            'pic_employee_id' => MsEmployee::query()->where('name', $data['pic'])->firstOrFail()->id,
            'project_name' => $data['project_name'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'notes' => $data['notes'],
        ]);
    }

    /**
     * Planning Draft dari master + sub-pekerjaan tambahan, tanggal setiap baris daun, lalu finalisasi.
     *
     * @param  array<string, array<string, array{0: string, 1: string, 2: list<string>}>>  $extraSubStages  tahap → sub → [mulai, selesai, poin]
     * @param  array<string, array{0: string, 1: string}>  $schedule  "Tahap" atau "Tahap > Sub" → [mulai, selesai]
     */
    protected function planning(TransProjectHd $project, string $date, array $extraSubStages, array $schedule, string $notes): void
    {
        $this->at($date.' 10:00', 'ppic@gmail.com');
        $save = app(SaveProjectPlanningService::class);
        $planning = $project->planning()->firstOrFail();
        $save->saveNotes($planning, $notes.' '.self::MARKER.'.');

        foreach ($extraSubStages as $parentName => $subStages) {
            $parent = $planning->stages()->whereNull('parent_id')->where('work_name', $parentName)->firstOrFail();
            foreach ($subStages as $name => [$start, $end, $points]) {
                $save->saveStage($planning, [
                    'parent_id' => $parent->id,
                    'work_name' => $name,
                    'start_date' => $start,
                    'end_date' => $end,
                    'work_detail' => $points,
                ]);
            }
        }

        foreach ($planning->stages()->with('parent')->get() as $stage) {
            /** @var TransProjectPlanningDt $stage */
            $key = $stage->parent !== null ? $stage->parent->work_name.' > '.$stage->work_name : $stage->work_name;
            if (! isset($schedule[$key])) {
                continue;
            }

            [$start, $end] = $schedule[$key];
            $save->saveStage($planning, [
                'work_name' => $stage->work_name,
                'progress_weight' => $stage->progress_weight,
                'start_date' => $start,
                'end_date' => $end,
                'work_detail' => $stage->work_detail,
                'notes' => $stage->notes,
            ], $stage);
        }

        app(FinalizeProjectPlanningService::class)->execute(TransProjectPlanningHd::query()->findOrFail($planning->id));
    }

    /**
     * Teknis mencentang baris daun pada tanggalnya.
     *
     * @param  list<array{0: string, 1: string, 2: ?string}>  $checks
     */
    protected function check(TransProjectHd $project, array $checks): void
    {
        foreach ($checks as [$name, $date, $notes]) {
            $this->at($date.' 16:00', $this->teknisEmail);
            app(CheckConstructionStageService::class)->execute($this->stage($project, $name), $date, $notes);
        }
    }

    protected function stage(TransProjectHd $project, string $name): TransProjectDt
    {
        return $project->stages()->where('work_name', $name)->firstOrFail();
    }

    /**
     * Finance menagih satu termin (14 hari jatuh tempo), mencatat transfer, lalu mengonfirmasinya.
     */
    protected function payTerm(TransSalesOrderHd $order, string $termName, string $invoiced, string $paid): void
    {
        $this->at($invoiced.' 11:00', 'finance@gmail.com');
        $term = TransSalesTerm::query()->where('order_hd_id', $order->id)->where('term_name', $termName)->firstOrFail();
        $invoice = app(CreateInvoiceFromTermsService::class)->execute($order->refresh(), [
            'term_ids' => [$term->id],
            'transaction_date' => $invoiced,
            'due_date' => Carbon::parse($invoiced)->addDays(14)->toDateString(),
            'bank_account_id' => MsBankAccount::query()->where('bank_name', 'Bank Mandiri')->firstOrFail()->id,
            'notes' => sprintf('Tagihan termin %s. %s.', $termName, self::MARKER),
        ]);

        $this->at($paid.' 13:00', 'finance@gmail.com');
        $payment = app(RecordPaymentService::class)->execute($invoice, [
            'transaction_date' => $paid,
            'amount' => $invoice->grand_total,
            'payment_method' => PaymentMethod::Transfer->value,
            'reference_no' => 'TRF'.Carbon::parse($paid)->format('ymd').str_pad((string) $invoice->id, 4, '0', STR_PAD_LEFT),
            'notes' => sprintf('Transfer termin %s dari klien. %s.', $termName, self::MARKER),
        ]);
        app(ConfirmPaymentService::class)->execute($payment);
    }

    /**
     * BAST untuk tahap level 1 (BAST I / BAST II), lalu dokumen bertanda tangan diunggah keesokan harinya.
     */
    protected function bast(TransProjectHd $project, string $stageName, string $date, string $signedDate, string $report): void
    {
        $this->at($date.' 15:00', 'ppic@gmail.com');
        $stage = $project->stages()->whereNull('parent_id')->where('work_name', $stageName)->firstOrFail();
        $bast = app(CreateBastService::class)->execute($project, $details = [
            'project_dt_id' => $stage->id,
            'template_id' => MsBastTemplate::query()->where('code', $stageName === 'BAST II' ? 'BAST-II' : 'BAST-I')->firstOrFail()->id,
            'transaction_date' => $date,
            'place' => 'Jakarta Utara',
            'work_name' => $stageName.' — '.$project->project_name,
            'period_start' => $project->start_date->toDateString(),
            'period_end' => $date,
            'work_report' => $report,
            'handover_by' => $project->pic_employee_id,
            'receiver_name' => 'dr. Ratna Widyastuti',
            'receiver_position' => 'Kepala Bagian Umum dan Sarana',
            'notes' => self::MARKER.'.',
        ]);

        // Semua butir dijawab Ya supaya BAST Lengkap dan PDF dapat dicetak.
        app(UpdateBastService::class)->execute($bast, [...$details, 'items' => $bast->items()->get()
            ->map(fn (TransBastDt $item): array => ['id' => $item->id, 'answer' => BastAnswer::Ya->value])->all()]);

        $this->at($signedDate.' 10:00', 'ppic@gmail.com');
        $path = 'documents/bast/'.$bast->id.'/'.str_replace('/', '-', $bast->code).'-ttd.pdf';
        $pdf = Pdf::loadView('pdf.bast', app(BastPdfDataService::class)->execute(TransBast::query()->findOrFail($bast->id)))
            ->setPaper('a4', 'portrait')->output();
        Storage::disk('local')->put($path, $pdf);
        app(UploadSignedBastService::class)->execute($bast, $path);
    }

    /** Majukan jam aplikasi dan login sebagai pengguna yang melakukan langkah itu. */
    protected function at(string $dateTime, string $email): void
    {
        Carbon::setTestNow(Carbon::parse($dateTime, config('app.timezone')));
        Auth::setUser(User::query()->where('email', $email)->firstOrFail());
    }
}
