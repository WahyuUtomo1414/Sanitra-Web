<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\MsBastTemplate;
use App\Models\TransProjectHd;
use App\Models\User;
use App\Services\Bast\CreateBastService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Data Portal Client khusus E2E (tests/e2e/flows/portal-client): project Konstruksi demo (planning final, realisasi
 * di bawah rencana, satu kendala yang sudah selesai) milik PT Bintang Toedjoe, BAST I Ditandatangani dan BAST II
 * Draft, serta satu akun portal klien itu. Hanya dijalankan tests/e2e/start-server.sh, tidak lewat DatabaseSeeder.
 */
class E2ePortalClientSeeder extends KonstruksiSampleSeeder
{
    public const PORTAL_EMAIL = 'portal.klien@example.test';

    public const PORTAL_PASSWORD = 'PortalKlien123';

    protected string $teknisEmail = 'teknis.konstruksi@gmail.com';

    public function run(): void
    {
        // Rantai quotation demo memakai PPN Exclude; server E2E tidak mengisi SANITRA_VAT_RATE.
        config(['sanitra.vat_rate' => '0.11', 'mail.default' => 'log']);
        $this->call(DemoKonstruksiSeeder::class);

        $project = TransProjectHd::query()->where('project_name', DemoKonstruksiSeeder::PROJECT_NAME)->firstOrFail();
        if (User::query()->where('email', self::PORTAL_EMAIL)->exists()) {
            return;
        }

        try {
            DB::transaction(function () use ($project): void {
                $today = CarbonImmutable::today();
                $this->bast($project, 'BAST I', $today->subDays(2)->toDateString(), $today->subDay()->toDateString(),
                    'Serah terima pertama untuk uji Portal Client.');

                $this->at($today->toDateString().' 09:00', 'ppic@gmail.com');
                $stage = $project->stages()->whereNull('parent_id')->where('work_name', 'BAST II')->firstOrFail();
                app(CreateBastService::class)->execute($project, [
                    'project_dt_id' => $stage->id,
                    'template_id' => MsBastTemplate::query()->where('code', 'BAST-II')->firstOrFail()->id,
                    'transaction_date' => $today->toDateString(),
                    'place' => 'Jakarta',
                    'work_name' => 'BAST II — '.$project->project_name,
                    'period_start' => $project->start_date->toDateString(),
                    'period_end' => $today->toDateString(),
                    'work_report' => 'Draft BAST II untuk uji Portal Client (tidak boleh tampil di portal).',
                    'handover_by' => $project->pic_employee_id,
                    'receiver_name' => 'Rina Wibawa',
                    'receiver_position' => 'Manajer Proyek',
                ]);

                $user = User::query()->create([
                    'name' => 'Klien Portal E2E',
                    'email' => self::PORTAL_EMAIL,
                    'password' => self::PORTAL_PASSWORD,
                    'client_id' => $project->client_id,
                    'active' => true,
                ]);
                $user->assignRole(RoleName::Client->value);
            });
        } finally {
            Carbon::setTestNow();
            Auth::forgetUser();
        }
    }
}
