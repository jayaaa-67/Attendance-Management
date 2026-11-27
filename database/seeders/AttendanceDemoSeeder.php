<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('AttendanceDemoSeeder hanya dijalankan pada lingkungan lokal.');

            return;
        }

        $employees = User::query()
            ->whereIn('email', ['budi@example.com', 'siti@example.com'])
            ->orderBy('id')
            ->get();

        if ($employees->count() < 2) {
            $this->command?->warn('Jalankan EmployeeSeeder terlebih dahulu.');

            return;
        }

        $start = now()->startOfMonth()->subMonths(3)->startOfDay();
        $lastDate = now()->startOfDay()->subDay();

        if ($lastDate->lessThan($start)) {
            return;
        }

        foreach ($employees as $index => $employee) {
            $employee->forceFill([
                'created_at' => $start->copy()->subMonth(),
            ])->saveQuietly();

            Attendance::query()
                ->where('user_id', $employee->id)
                ->whereDate('tanggal', '>=', $start->toDateString())
                ->whereDate('tanggal', '<=', $lastDate->toDateString())
                ->delete();

            $offset = $index * 5;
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
                        'jam_keluar' => $isPresent ? '17:00:00' : null,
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

        $this->command?->info('Data absensi demo Budi dan Siti berhasil dibuat.');
    }
}
