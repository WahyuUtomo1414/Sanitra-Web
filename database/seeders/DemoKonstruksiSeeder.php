<?php

namespace Database\Seeders;

use App\Models\MsBankAccount;
use App\Models\TransProjectHd;
use App\Models\TransSalesOrderHd;
use App\Models\TransSalesTerm;
use App\Services\Invoice\CreateInvoiceFromTermsService;
use App\Services\Project\OpenProjectIssueService;
use App\Services\Project\ResolveProjectIssueService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Data demo Konstruksi untuk presentasi dan UAT: satu project IPAL lima bulan yang mulai tanggal 1, tiga bulan sebelum
 * bulan ini. Tanggal dihitung dari hari ini, sehingga seeder bisa dijalankan kapan saja. Memakai helper
 * KonstruksiSampleSeeder (semua langkah lewat service aplikasi dengan jam dimundurkan).
 *
 * Hasil: planning final, pekerjaan sedikit terlambat dari rencana, satu kendala galian yang sudah selesai, uang muka
 * lunas, termin Progres 1 sudah ditagih dan belum dibayar, instalasi perpipaan sedang dikerjakan.
 * Jalankan: php artisan db:seed --class=DemoKonstruksiSeeder --force
 */
class DemoKonstruksiSeeder extends KonstruksiSampleSeeder
{
    public const PROJECT_NAME = 'Pembangunan IPAL Biofilter 40 m³/hari PT Bintang Toedjoe (Demo)';

    private const MONTHS_RUNNING = 3;

    protected string $teknisEmail = 'teknis.konstruksi@gmail.com';

    private CarbonImmutable $start;

    public function run(): void
    {
        if (TransProjectHd::query()->where('project_name', self::PROJECT_NAME)->exists()) {
            $this->command?->warn('Data demo Konstruksi sudah ada, tidak dibuat ulang.');

            return;
        }

        config(['mail.default' => 'log']);
        $this->start = CarbonImmutable::today()->startOfMonth()->subMonthsNoOverflow(self::MONTHS_RUNNING);

        try {
            DB::transaction(fn () => $this->demoProject());
        } finally {
            Carbon::setTestNow();
            Auth::forgetUser();
        }

        $this->command?->info(sprintf('Project demo Konstruksi dibuat, mulai %s.', $this->start->translatedFormat('d M Y')));
    }

    private function demoProject(): void
    {
        $order = $this->approvedOrder(
            client: 'PT Bintang Toedjoe',
            template: 'Konstruksi DP 20 / 40 / 35 / Retensi 5',
            items: [
                ['Pembangunan Sistem IPAL Biofilter', 780_000_000, 'IPAL biofilter anaerob-aerob kapasitas 40 m³/hari.'],
                ['Instalasi Mekanikal dan Elektrikal IPAL', 160_000_000, 'Pompa, blower, perpipaan, dan panel kontrol.'],
            ],
            dates: ['created' => $this->day(-24), 'sent' => $this->day(-22), 'approved' => $this->day(-15)],
            notes: 'Data demo presentasi. Penawaran IPAL biofilter 40 m³/hari area produksi.',
        );

        $project = $this->project($order, $this->day(-10), [
            'pic' => EmployeeSeeder::TEKNIS_KONSTRUKSI,
            'project_name' => self::PROJECT_NAME,
            'start_date' => $this->day(0),
            'end_date' => $this->start->addMonthsNoOverflow(5)->subDay()->toDateString(),
            'notes' => 'Data demo presentasi.',
        ]);

        $this->planning($project, $this->day(-7), [
            'Galian Tanah' => [
                'Galian tanah mekanis' => [$this->day(10), $this->day(25), ['Galian bak IPAL kedalaman 3,5 m']],
                'Dewatering' => [$this->day(14), $this->day(30), ['Pompa dewatering selama galian']],
            ],
            'Instalasi MEP' => [
                'Instalasi pompa & blower' => [$this->day(74), $this->day(86), ['Pompa submersible 2 unit', 'Blower 2 unit']],
                'Instalasi panel listrik' => [$this->day(80), $this->day(92), ['Panel kontrol otomatis', 'Kabel daya dan grounding']],
                'Instalasi perpipaan' => [$this->day(74), $this->day(99), ['Pipa inlet/outlet PVC', 'Pipa udara blower']],
            ],
        ], [
            'Mobilisasi > Personel' => [$this->day(0), $this->day(2)],
            'Mobilisasi > Peralatan' => [$this->day(1), $this->day(4)],
            'Persiapan > Pembuatan bedeng' => [$this->day(3), $this->day(9)],
            'Persiapan > Pembuatan penutup proyek' => [$this->day(5), $this->day(11)],
            'Bekisting & Pembesian' => [$this->day(28), $this->day(58)],
            'Coring' => [$this->day(59), $this->day(73)],
            'Finishing > Plester' => [$this->day(100), $this->day(108)],
            'Finishing > Aci' => [$this->day(107), $this->day(112)],
            'Finishing > Cat / water proofing' => [$this->day(112), $this->day(117)],
            'Finishing > Pemasangan manhole' => [$this->day(115), $this->day(118)],
            'Test & Commissioning' => [$this->day(119), $this->day(125)],
            'BAST I' => [$this->day(126), $this->day(126)],
            'Masa Pemeliharaan' => [$this->day(128), $this->day(146)],
            'BAST II' => [$this->day(147), $this->day(148)],
        ], 'Area kerja di samping gedung produksi; jam kerja alat berat 08.00–16.00.');

        $this->payTerm($order, 'Uang Muka', invoiced: $this->day(0), paid: $this->day(9));

        $this->check($project, [
            ['Personel', $this->day(3), 'Site manager, pelaksana, dan 10 tukang tiba di lokasi.'],
            ['Peralatan', $this->day(5), 'Excavator mini, molen, dan perancah tiba.'],
            ['Pembuatan bedeng', $this->day(10), null],
            ['Pembuatan penutup proyek', $this->day(12), 'Pagar seng keliling area kerja terpasang.'],
        ]);

        // Kendala galian karena air tanah, diselesaikan lima hari kemudian.
        $this->at($this->day(20).' 10:00', $this->teknisEmail);
        $issue = app(OpenProjectIssueService::class)->execute($project, [
            'issue_date' => $this->day(20),
            'project_dt_id' => $this->stage($project, 'Galian tanah mekanis')->id,
            'description' => 'Muka air tanah naik setelah hujan tiga hari, galian bak tergenang ±50 cm.',
        ]);
        $this->at($this->day(25).' 15:00', 'ppic@gmail.com');
        app(ResolveProjectIssueService::class)->execute($issue, 'Dua pompa dewatering tambahan dipasang; galian dilanjutkan.');

        $this->check($project, [
            ['Galian tanah mekanis', $this->day(35), 'Molor 10 hari dari rencana karena genangan.'],
            ['Dewatering', $this->day(38), null],
            ['Bekisting & Pembesian', $this->day(66), 'Pengecoran pelat dasar dan dinding bak selesai.'],
            ['Coring', $this->day(78), null],
            ['Instalasi pompa & blower', $this->day(90), null],
            ['Instalasi panel listrik', $this->day(96), 'Panel diuji tanpa beban, semua proteksi berfungsi.'],
        ]);

        $this->invoiceTerm($order, 'Progres 1', $this->day(97));
    }

    /** Termin ditagih tetapi belum dibayar: jatuh tempo 14 hari setelah invoice. */
    private function invoiceTerm(TransSalesOrderHd $order, string $termName, string $date): void
    {
        $this->at($date.' 11:00', 'finance@gmail.com');
        app(CreateInvoiceFromTermsService::class)->execute($order->refresh(), [
            'term_ids' => [TransSalesTerm::query()->where('order_hd_id', $order->id)->where('term_name', $termName)->firstOrFail()->id],
            'transaction_date' => $date,
            'due_date' => CarbonImmutable::parse($date)->addDays(14)->toDateString(),
            'bank_account_id' => MsBankAccount::query()->where('bank_name', 'Bank Mandiri')->firstOrFail()->id,
        ]);
    }

    /** Tanggal hari ke-n sejak project mulai (0 = tanggal mulai). */
    private function day(int $offset): string
    {
        return $this->start->addDays($offset)->toDateString();
    }
}
