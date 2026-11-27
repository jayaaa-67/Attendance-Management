<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $employees = [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'nip' => 'KRY-001',
                'jabatan' => 'Staff Administrasi',
                'no_hp' => '081200000002',
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti@example.com',
                'nip' => 'KRY-002',
                'jabatan' => 'Staff Keuangan',
                'no_hp' => '081200000003',
            ],
        ];

        foreach ($employees as $employee) {
            User::updateOrCreate(
                ['email' => $employee['email']],
                [
                    ...$employee,
                    'password' => 'password',
                    'role' => Role::Karyawan,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
