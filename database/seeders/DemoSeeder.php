<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'demo'])) {
            $this->command?->warn('DemoSeeder hanya dijalankan pada lingkungan lokal atau demo.');

            return;
        }

        $employees = [
            ['name' => 'Budi Santoso', 'email' => 'budi@example.com', 'nip' => 'KRY-001', 'jabatan' => 'Staff Administrasi', 'no_hp' => '081200000002'],
            ['name' => 'Siti Aminah', 'email' => 'siti@example.com', 'nip' => 'KRY-002', 'jabatan' => 'Staff Keuangan', 'no_hp' => '081200000003'],
            ['name' => 'Rina Wulandari', 'email' => 'rina@example.com', 'nip' => 'KRY-003', 'jabatan' => 'Staff Pemasaran', 'no_hp' => '081200000004'],
            ['name' => 'Andi Pratama', 'email' => 'andi@example.com', 'nip' => 'KRY-004', 'jabatan' => 'Staff Produksi', 'no_hp' => '081200000005'],
            ['name' => 'Dewi Lestari', 'email' => 'dewi@example.com', 'nip' => 'KRY-005', 'jabatan' => 'Staff SDM', 'no_hp' => '081200000006'],
            ['name' => 'Fajar Nugroho', 'email' => 'fajar@example.com', 'nip' => 'KRY-006', 'jabatan' => 'Staff IT', 'no_hp' => '081200000007'],
            ['name' => 'Maya Sari', 'email' => 'maya@example.com', 'nip' => 'KRY-007', 'jabatan' => 'Staff Layanan Pelanggan', 'no_hp' => '081200000008'],
            ['name' => 'Rizky Ramadhan', 'email' => 'rizky@example.com', 'nip' => 'KRY-008', 'jabatan' => 'Staff Logistik', 'no_hp' => '081200000009'],
            ['name' => 'Nadia Putri', 'email' => 'nadia@example.com', 'nip' => 'KRY-009', 'jabatan' => 'Staff Hukum', 'no_hp' => '081200000010'],
            ['name' => 'Agus Setiawan', 'email' => 'agus@example.com', 'nip' => 'KRY-010', 'jabatan' => 'Staff Umum', 'no_hp' => '081200000011'],
        ];

        $start = now()->startOfMonth()->subMonths(3)->startOfDay();
        $lastDate = now()->startOfDay()->subDay();

        if ($lastDate->lessThan($start)) {
            return;
        }

        foreach ($employees as $index => $data) {
            $employee = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    ...$data,
                    'password' => 'password',
                    'role' => Role::Karyawan,
                    'email_verified_at' => now(),
                ],
            );

            $employee->forceFill([
                'created_at' => $start->copy()->subMonth(),
            ])->saveQuietly();

            Attendance::query()
                ->where('user_id', $employee->id)
                ->whereDate('tanggal', '>=', $start->toDateString())
                ->whereDate('tanggal', '<=', $lastDate->toDateString())
                ->delete();

            $offset = $index * 4;
            $monthStart = $start->copy()->startOfMonth();

            while ($monthStart->lessThanOrEqualTo($lastDate)) {
                $monthEnd = $monthStart->copy()->endOfMonth();
                $monthLastDate = $monthEnd->lessThan($lastDate) ? $monthEnd : $lastDate->copy();
                $weekdayCounter = 0;

                for ($date = $monthStart->copy(); $date->lessThanOrEqualTo($monthLastDate); $date->addDay()) {
                    if (! $date->isWeekday()) {
                        continue;
                    }

                    $weekdayCounter++;
                    $selector = ($weekdayCounter + $offset) % 11;

                    if ($selector === 0) {
                        continue;
                    }

                    $status = match ($selector) {
                        1 => AttendanceStatus::Izin,
                        2 => AttendanceStatus::Sakit,
                        3 => AttendanceStatus::Cuti,
                        4 => AttendanceStatus::Terlambat,
                        default => AttendanceStatus::Hadir,
                    };

                    $isPresent = $status->isPresent();

                    Attendance::create([
                        'user_id' => $employee->id,
                        'tanggal' => $date->toDateString(),
                        'jam_masuk' => $isPresent
                            ? ($status === AttendanceStatus::Terlambat ? '08:15:00' : '07:55:00')
                            : null,
                        'jam_keluar' => $isPresent
                            ? ($selector % 3 === 0 ? '16:30:00' : '17:00:00')
                            : null,
                        'status' => $status,
                        'keterangan' => match ($status) {
                            AttendanceStatus::Izin => 'Izin keperluan keluarga',
                            AttendanceStatus::Sakit => 'Sakit demam',
                            AttendanceStatus::Cuti => 'Cuti tahunan',
                            default => null,
                        },
                    ]);
                }

                $monthStart = $monthStart->copy()->addMonthNoOverflow()->startOfMonth();
            }
        }

        $this->command?->info('Data demo 10 karyawan dan absensi beberapa bulan berhasil dibuat.');
    }
}
