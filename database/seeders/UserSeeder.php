<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;

/**
 * Akun login tetap sama seperti sebelumnya (password seragam untuk uji). Teknis ada tiga, satu per perusahaan pelaksana:
 * teknis@ (Konsultan), teknis.konstruksi@, dan teknis.ss@ (Support Service).
 */
class UserSeeder extends SanitraSeeder
{
    public function run(): void
    {
        foreach ([
            ['super@gmail.com', 'Super Admin', EmployeeSeeder::OWNER, RoleName::SuperAdmin],
            ['marketing@gmail.com', 'Marketing', EmployeeSeeder::MARKETING, RoleName::Marketing],
            ['teknis@gmail.com', 'Teknis Konsultan', EmployeeSeeder::TEKNIS_KONSULTAN, RoleName::Teknis],
            ['teknis.konstruksi@gmail.com', 'Teknis Konstruksi', EmployeeSeeder::TEKNIS_KONSTRUKSI, RoleName::Teknis],
            ['teknis.ss@gmail.com', 'Teknis Support Service', EmployeeSeeder::TEKNIS_SUPPORT_SERVICE, RoleName::Teknis],
            ['finance@gmail.com', 'Finance', EmployeeSeeder::FINANCE, RoleName::Finance],
            ['admin@gmail.com', 'Admin', EmployeeSeeder::ADMIN, RoleName::Admin],
            ['ppic@gmail.com', 'PPIC', EmployeeSeeder::PPIC, RoleName::Ppic],
            ['operator@gmail.com', 'Operator', EmployeeSeeder::OPERATOR, RoleName::Operator],
            ['supervisor@gmail.com', 'Supervisor', EmployeeSeeder::SUPERVISOR, RoleName::Supervisor],
        ] as [$email, $name, $employeeName, $role]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => '12345678'],
            );

            $employeeId = EmployeeSeeder::employeeId($employeeName);
            if ($user->employee_id !== $employeeId) {
                $user->employee()->associate($employeeId);
                $user->save();
            }

            $user->syncRoles([$role->value]);
        }
    }
}
