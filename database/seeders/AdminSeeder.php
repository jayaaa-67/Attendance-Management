<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'password' => 'password',
                'role' => Role::Admin,
                'nip' => 'ADM-001',
                'jabatan' => 'Administrator Sistem',
                'no_hp' => '081200000001',
                'email_verified_at' => now(),
            ],
        );
    }
}
