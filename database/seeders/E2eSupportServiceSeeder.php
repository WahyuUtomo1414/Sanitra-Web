<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\EmployeePosition;
use App\Enums\ProjectCategory;
use App\Enums\ServiceType;
use App\Enums\Status\QuotationStatus;
use App\Enums\Status\ServiceDailyStatus;
use App\Models\MsClient;
use App\Models\MsEmployee;
use App\Models\MsItem;
use App\Models\MsItemUnit;
use App\Models\MsProjectType;
use App\Models\MsStatus;
use App\Models\MsTermHd;
use App\Models\TransSalesQuotationHd;
use App\Models\TransServiceContract;
use App\Models\User;
use App\Services\Project\CreateProjectFromSalesOrderService;
use App\Services\Project\ProjectMutation;
use App\Services\Quotation\ApplyTermTemplateService;
use App\Services\Quotation\ApproveQuotationService;
use App\Services\Quotation\ManageQuotationItemsService;
use App\Services\Quotation\SendQuotationService;
use App\Services\ServiceContract\CreateServiceContractService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;

/**
 * Kontrak Support Service yang sudah berjalan sejak bulan lalu, khusus E2E (tests/e2e/flows/support-service).
 * Lewat UI, Sales Order selalu bertanggal hari ini sehingga kontrak tidak bisa dimulai bulan lalu, padahal tutup
 * periode baru boleh setelah bulannya berakhir. Rantai dibuat lewat service aplikasi, lalu tanggalnya dimundurkan.
 * Hanya dijalankan tests/e2e/start-server.sh, tidak lewat DatabaseSeeder.
 */
class E2eSupportServiceSeeder extends SanitraSeeder
{
    /** Kontrak Full Service dengan Bulan ke-1 (bulan lalu) siap ditutup, berisi satu LKH Diverifikasi dan satu LKH Dikirim. */
    public const CLOSABLE_LOCATION = 'IPAL E2E Periode Lalu';

    /** Kontrak yang operatornya bukan akun operator@ (uji operator tidak bertugas). */
    public const OTHER_OPERATOR_LOCATION = 'IPAL E2E Operator Lain';

    public const OTHER_OPERATOR_NAME = 'Operator Cadangan E2E';

    public function run(): void
    {
        $previousUser = Auth::user();

        try {
            Auth::setUser(User::query()->where('email', 'super@gmail.com')->firstOrFail());

            $start = CarbonImmutable::today()->subMonthNoOverflow()->startOfMonth();
            $operator = MsEmployee::query()->activeWithPosition(EmployeePosition::Operator)->where('name', EmployeeSeeder::OPERATOR)->firstOrFail();

            $closable = $this->contract(self::CLOSABLE_LOCATION, $start, $operator);
            $closable->dailyReports()->create([
                'period_id' => $closable->periods()->where('period_no', 1)->value('id'),
                'report_date' => $start->addDays(9)->toDateString(),
                'operator_employee_id' => $operator->id,
                'submitted_at' => $start->addDays(9)->setTime(16, 0),
                'verified_by' => Auth::id(),
                'verified_at' => $start->addDays(10)->setTime(9, 0),
                'status_id' => ProjectMutation::statusId(ServiceDailyStatus::type()->value, ServiceDailyStatus::Verified->value),
            ]);
            // LKH Dikirim yang belum diperiksa: setelah periode ditutup, verifikasinya harus ditolak.
            $closable->dailyReports()->create([
                'period_id' => $closable->periods()->where('period_no', 1)->value('id'),
                'report_date' => $start->addDays(10)->toDateString(),
                'operator_employee_id' => $operator->id,
                'submitted_at' => $start->addDays(10)->setTime(16, 0),
                'status_id' => ProjectMutation::statusId(ServiceDailyStatus::type()->value, ServiceDailyStatus::Submitted->value),
            ]);

            $otherOperator = $this->coded(MsEmployee::class, AutoCodePrefix::MsEmployee,
                ['name' => self::OTHER_OPERATOR_NAME, 'company_id' => $operator->company_id],
                ['position' => EmployeePosition::Operator->value, 'email' => 'operator-cadangan@example.test', 'phone' => '-', 'active' => true]);
            $this->contract(self::OTHER_OPERATOR_LOCATION, $start, $otherOperator);
        } finally {
            if ($previousUser !== null) {
                Auth::setUser($previousUser);
            } else {
                Auth::forgetGuards();
            }
        }
    }

    private function contract(string $location, CarbonImmutable $start, MsEmployee $operator): TransServiceContract
    {
        $type = MsProjectType::query()->where('category', ProjectCategory::SupportService->value)->where('active', true)->firstOrFail();
        $item = MsItem::query()->where('name', 'Maintenance dan Monitoring IPAL 1 Tahun')->firstOrFail();
        $unit = MsItemUnit::query()->where('item_id', $item->id)->where('active', true)->firstOrFail();

        $quotation = TransSalesQuotationHd::query()->create([
            'code' => $this->codeService->next(AutoCodePrefix::TransSalesQuotationHd),
            'transaction_date' => $start->toDateString(),
            // E2E memakai klien sendiri agar data klien asli tidak tercampur data uji.
            'client_id' => $this->coded(MsClient::class, AutoCodePrefix::MsClient, ['name' => 'Klien E2E Support Service'], [
                'email' => 'klien-ss@example.test', 'phone' => '021555000', 'address' => 'Jakarta', 'active' => true,
            ])->id,
            'project_type_id' => $type->id,
            'company_id' => $type->company_id,
            'payment_type' => 'Termin',
            'vat_type' => 'none',
            'vat_amount' => 0,
            'discount_total' => 0,
            'subtotal' => 0,
            'grand_total' => 0,
            'notes' => 'E2E: '.$location,
            'status_id' => MsStatus::query()->where('type', QuotationStatus::type()->value)->where('code', QuotationStatus::Draft->value)->firstOrFail()->id,
        ]);

        app(ManageQuotationItemsService::class)->save($quotation, [
            'item_id' => $item->id, 'unit_id' => $unit->unit_id, 'qty' => 1, 'unit_price' => 12000000,
        ]);
        app(ApplyTermTemplateService::class)->execute($quotation, MsTermHd::query()->where('name', 'Support Service 12 bulan')->firstOrFail());
        app(SendQuotationService::class)->execute($quotation);
        app(ApproveQuotationService::class)->execute($quotation->refresh());

        $order = $quotation->refresh()->order;
        $project = app(CreateProjectFromSalesOrderService::class)->execute($order, [
            'pic_employee_id' => MsEmployee::query()->activeWithPosition(EmployeePosition::Teknis)->where('company_id', $type->company_id)->firstOrFail()->id,
            'project_name' => 'Project E2E '.$location,
            'start_date' => $start->toDateString(),
            'end_date' => $start->addMonthsNoOverflow(11)->endOfMonth()->toDateString(),
        ]);

        // Tanggal dokumen dimundurkan ke awal bulan lalu agar kontrak boleh dimulai bulan lalu.
        $order->forceFill(['transaction_date' => $start->toDateString()])->saveQuietly();
        $project->forceFill(['transaction_date' => $start->toDateString()])->saveQuietly();

        return app(CreateServiceContractService::class)->execute($project->refresh(), [
            'transaction_date' => $start->toDateString(),
            'location' => $location,
            'service_type' => ServiceType::Full->value,
            'service_days' => null,
            'start_date' => $start->toDateString(),
            'end_date' => $start->addMonthsNoOverflow(11)->endOfMonth()->toDateString(),
            'supervisor_employee_id' => MsEmployee::query()->activeWithPosition(EmployeePosition::Supervisor)->firstOrFail()->id,
            'operators' => [['employee_id' => $operator->id, 'is_primary' => true]],
        ]);
    }
}
