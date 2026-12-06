<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Enums\EmployeePosition;
use App\Models\MsEmployee;

/**
 * Karyawan contoh dengan nama orang Indonesia yang wajar (bukan data karyawan Sanitra sebenarnya). Semua email memakai
 * email pemilik project agar notifikasi uji masuk ke satu kotak masuk. Teknis ada satu per perusahaan pelaksana karena
 * daftar project Teknis dibatasi per perusahaan; Operator dan Supervisor berada di perusahaan Support Service.
 */
class EmployeeSeeder extends SanitraSeeder
{
    public const OWNER = 'Bambang Hartono';

    public const MARKETING = 'Nadia Kusumawardani';

    public const FINANCE = 'Yuliana Sari';

    public const ADMIN = 'Fitri Handayani';

    public const PPIC = 'Dimas Aryo Wibowo';

    public const TEKNIS_KONSULTAN = 'Arif Rahman Hakim';

    public const TEKNIS_KONSTRUKSI = 'Eko Saputra';

    public const TEKNIS_SUPPORT_SERVICE = 'Fajar Nugroho';

    public const SUPERVISOR = 'Hadi Susanto';

    public const OPERATOR = 'Andi Setiawan';

    public const OPERATOR_CADANGAN = 'Dedi Kurniawan';

    private const EMAIL = 'wahyuxd14@gmail.com';

    public function run(): void
    {
        foreach ([
            [self::OWNER, EmployeePosition::Owner, CompanySeeder::GROUP],
            [self::MARKETING, EmployeePosition::Marketing, CompanySeeder::GROUP],
            [self::FINANCE, EmployeePosition::Finance, CompanySeeder::GROUP],
            [self::ADMIN, EmployeePosition::Admin, CompanySeeder::GROUP],
            [self::PPIC, EmployeePosition::Ppic, CompanySeeder::GROUP],
            [self::TEKNIS_KONSULTAN, EmployeePosition::Teknis, CompanySeeder::KONSULTAN],
            [self::TEKNIS_KONSTRUKSI, EmployeePosition::Teknis, CompanySeeder::KONSTRUKSI],
            [self::TEKNIS_SUPPORT_SERVICE, EmployeePosition::Teknis, CompanySeeder::SUPPORT_SERVICE],
            [self::SUPERVISOR, EmployeePosition::Supervisor, CompanySeeder::SUPPORT_SERVICE],
            [self::OPERATOR, EmployeePosition::Operator, CompanySeeder::SUPPORT_SERVICE],
            [self::OPERATOR_CADANGAN, EmployeePosition::Operator, CompanySeeder::SUPPORT_SERVICE],
        ] as [$name, $position, $company]) {
            $this->coded(MsEmployee::class, AutoCodePrefix::MsEmployee,
                ['name' => $name, 'company_id' => CompanySeeder::companyId($company)],
                ['position' => $position->value, 'email' => self::EMAIL, 'phone' => '-', 'active' => true]);
        }
    }

    public static function employeeId(string $name): int
    {
        return (int) MsEmployee::query()->where('name', $name)->valueOrFail('id');
    }
}
