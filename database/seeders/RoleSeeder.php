<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /** @var array<string, array<string>> */
    private const ROLE_PERMISSIONS = [
        'Admin' => [
            'ViewAny:MsCompany',
            'View:MsCompany',
            'Create:MsCompany',
            'Update:MsCompany',
            'Delete:MsCompany',
            'Restore:MsCompany',
            'ViewAny:MsEmployee',
            'View:MsEmployee',
            'Create:MsEmployee',
            'Update:MsEmployee',
            'Delete:MsEmployee',
            'Restore:MsEmployee',
            'ViewAny:MsClient',
            'View:MsClient',
            'ManagePortalUser:MsClient',
            'Create:MsClient',
            'Update:MsClient',
            'Delete:MsClient',
            'Restore:MsClient',
            'ViewAny:MsBankAccount',
            'View:MsBankAccount',
            'Create:MsBankAccount',
            'Update:MsBankAccount',
            'Delete:MsBankAccount',
            'Restore:MsBankAccount',
            'ViewAny:MsUnit',
            'View:MsUnit',
            'Create:MsUnit',
            'Update:MsUnit',
            'Delete:MsUnit',
            'Restore:MsUnit',
            'ViewAny:MsItemCategory',
            'View:MsItemCategory',
            'Create:MsItemCategory',
            'Update:MsItemCategory',
            'Delete:MsItemCategory',
            'Restore:MsItemCategory',
            'ViewAny:MsItem',
            'View:MsItem',
            'Create:MsItem',
            'Update:MsItem',
            'Delete:MsItem',
            'Restore:MsItem',
            'ViewAny:MsProjectType',
            'View:MsProjectType',
            'Create:MsProjectType',
            'Update:MsProjectType',
            'Delete:MsProjectType',
            'Restore:MsProjectType',
            'ViewAny:MsProjectWorkflow',
            'View:MsProjectWorkflow',
            'Create:MsProjectWorkflow',
            'Update:MsProjectWorkflow',
            'Delete:MsProjectWorkflow',
            'Restore:MsProjectWorkflow',
            'ViewAny:MsTermHd',
            'View:MsTermHd',
            'Create:MsTermHd',
            'Update:MsTermHd',
            'Delete:MsTermHd',
            'Restore:MsTermHd',
            'ViewAny:MsStatus',
            'View:MsStatus',
            'Access:ImportMasterData',
            'ViewAny:MsServiceChecklistHd',
            'View:MsServiceChecklistHd',
            'Create:MsServiceChecklistHd',
            'Update:MsServiceChecklistHd',
            'Delete:MsServiceChecklistHd',
            'Restore:MsServiceChecklistHd',
            'ViewAny:MsBastTemplate',
            'View:MsBastTemplate',
            'Create:MsBastTemplate',
            'Update:MsBastTemplate',
            'Delete:MsBastTemplate',
            'Restore:MsBastTemplate',
        ],
        'Marketing' => [
            'ViewAny:TransBast',
            'View:TransBast',
            'ViewAny:TransProjectHd',
            'View:TransProjectHd',
            'ViewAny:TransSalesQuotationHd',
            'View:TransSalesQuotationHd',
            'Create:TransSalesQuotationHd',
            'Update:TransSalesQuotationHd',
            'Delete:TransSalesQuotationHd',
            'Send:TransSalesQuotationHd',
            'Approve:TransSalesQuotationHd',
            'Revise:TransSalesQuotationHd',
            'Reject:TransSalesQuotationHd',
            'ViewAny:TransSalesOrderHd',
            'View:TransSalesOrderHd',
            'Update:TransSalesOrderHd',
            'ViewAny:MsItemCategory',
            'View:MsItemCategory',
            'ViewAny:MsItem',
            'View:MsItem',
            'ViewAny:MsClient',
            'View:MsClient',
            'ManagePortalUser:MsClient',
            'Create:MsClient',
            'Update:MsClient',
            'Delete:MsClient',
            'Restore:MsClient',
            'ViewAny:MsProjectType',
            'View:MsProjectType',
            'ViewAny:MsProjectWorkflow',
            'View:MsProjectWorkflow',
            'ViewAny:MsTermHd',
            'View:MsTermHd',
            'View:MarketingStatsWidget',
            'View:MarketingConversionChartWidget',
            'ViewAny:TransServiceContract',
            'View:TransServiceContract',
        ],
        'Finance' => [
            'ViewAny:TransBast',
            'View:TransBast',
            'ViewAny:TransProjectHd',
            'View:TransProjectHd',
            'ViewAny:TransSalesQuotationHd',
            'View:TransSalesQuotationHd',
            'ViewAny:TransSalesOrderHd',
            'View:TransSalesOrderHd',
            'Update:TransSalesOrderHd',
            'ViewAny:TransSalesInvoiceHd',
            'View:TransSalesInvoiceHd',
            'Create:TransSalesInvoiceHd',
            'Update:TransSalesInvoiceHd',
            'Void:TransSalesInvoiceHd',
            'ViewAny:TransSalesPayment',
            'View:TransSalesPayment',
            'Create:TransSalesPayment',
            'Confirm:TransSalesPayment',
            'Reject:TransSalesPayment',
            'ViewAny:MsBankAccount',
            'View:MsBankAccount',
            'ViewAny:MsClient',
            'View:MsClient',
            'View:FinanceStatsWidget',
            'View:FinanceRevenueChartWidget',
            'View:FinanceInvoiceStatusChartWidget',
            'ViewAny:TransServiceContract',
            'View:TransServiceContract',
        ],
        'Teknis' => [
            'ViewAny:TransBast',
            'View:TransBast',
            'Create:TransBast',
            'Update:TransBast',
            'Delete:TransBast',
            'UploadSigned:TransBast',
            'ViewAny:MsBastTemplate',
            'View:MsBastTemplate',
            'ViewAny:TransProjectHd',
            'View:TransProjectHd',
            'UpdateStageStatus:TransProjectHd',
            'CreateIssue:TransProjectHd',
            'ViewAny:TransSalesOrderHd',
            'View:TransSalesOrderHd',
            'ViewAny:MsProjectType',
            'View:MsProjectType',
            'ViewAny:MsProjectWorkflow',
            'View:MsProjectWorkflow',
            'ViewAny:MsClient',
            'View:MsClient',
            'View:TeknisStatsWidget',
            'ViewAny:MsServiceChecklistHd',
            'View:MsServiceChecklistHd',
            'ViewAny:TransServiceContract',
            'View:TransServiceContract',
            'Create:TransServiceContract',
            'Update:TransServiceContract',
            'ClosePeriod:TransServiceContract',
            'ViewAny:TransServiceDailyHd',
            'View:TransServiceDailyHd',
        ],
        'PPIC' => [
            'ViewAny:TransProjectHd',
            'View:TransProjectHd',
            'Create:TransProjectHd',
            'Update:TransProjectHd',
            'UpdateStageStatus:TransProjectHd',
            'ManageStages:TransProjectHd',
            'CreateIssue:TransProjectHd',
            'ResolveIssue:TransProjectHd',
            'ManagePlanning:TransProjectHd',
            'ViewAny:TransBast',
            'View:TransBast',
            'ViewAny:TransSalesOrderHd',
            'View:TransSalesOrderHd',
            'ViewAny:MsProjectType',
            'View:MsProjectType',
            'ViewAny:MsProjectWorkflow',
            'View:MsProjectWorkflow',
            'ViewAny:MsClient',
            'View:MsClient',
            'ManagePortalUser:MsClient',
            'View:TeknisStatsWidget',
            'ViewAny:TransServiceContract',
            'View:TransServiceContract',
        ],
        'Supervisor' => [
            'ViewAny:TransProjectHd',
            'View:TransProjectHd',
            'ViewAny:MsServiceChecklistHd',
            'View:MsServiceChecklistHd',
            'ViewAny:TransServiceContract',
            'View:TransServiceContract',
            'ViewAny:TransServiceDailyHd',
            'View:TransServiceDailyHd',
            'Verify:TransServiceDailyHd',
        ],
        'Operator' => [
            'ViewAny:TransServiceDailyHd',
            'View:TransServiceDailyHd',
            'Fill:TransServiceDailyHd',
        ],
    ];

    /** @var array<string> */
    private const SUPER_ADMIN_ONLY_PERMISSIONS = [
        'Close:TransSalesOrderHd',
        'Override:TransProjectHd',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissionNames) {
            foreach ($permissionNames as $permissionName) {
                Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            }

            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'])
                ->syncPermissions($permissionNames);
        }

        foreach (self::SUPER_ADMIN_ONLY_PERMISSIONS as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        // Akun Portal Client: sengaja tanpa permission; akses portal diatur User::canAccessPanel dan ClientPortalProjectScope.
        Role::firstOrCreate(['name' => RoleName::Client->value, 'guard_name' => 'web'])->syncPermissions([]);

        Role::firstOrCreate(['name' => RoleName::SuperAdmin->value, 'guard_name' => 'web'])
            ->syncPermissions(Permission::query()->where('guard_name', 'web')->get());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
