<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    public const PER_PAGE = 15;

    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * @return array{
     *     date: Carbon,
     *     summary: array{
     *         total: int,
     *         tercatat: int,
     *         hadir: int,
     *         terlambat: int,
     *         izin: int,
     *         sakit: int,
     *         cuti: int,
     *         belum_check_in: int
     *     },
     *     attendances: LengthAwarePaginator
     * }
     */
    public function forToday(): array
    {
        $date = Carbon::now(self::TIMEZONE)->startOfDay();

        return [
            'date' => $date,
            'summary' => $this->summary($date),
            'attendances' => $this->attendanceRows($date),
        ];
    }

    /**
     * @return array{
     *     total: int,
     *     tercatat: int,
     *     hadir: int,
     *     terlambat: int,
     *     izin: int,
     *     sakit: int,
     *     cuti: int,
     *     belum_check_in: int
     * }
     */
    public function summary(Carbon $date): array
    {
        $totalEmployees = User::query()
            ->where('role', Role::Karyawan->value)
            ->count();

        $counts = Attendance::query()
            ->join('users', 'users.id', '=', 'attendances.user_id')
            ->whereNull('users.deleted_at')
            ->where('users.role', Role::Karyawan->value)
            ->whereDate('attendances.tanggal', $date->toDateString())
            ->selectRaw('attendances.status, COUNT(*) as total')
            ->groupBy('attendances.status')
            ->pluck('total', 'status');

        $byStatus = [];

        foreach (AttendanceStatus::cases() as $status) {
            $byStatus[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        $recorded = array_sum($byStatus);

        return [
            'total' => $totalEmployees,
            'tercatat' => $recorded,
            'hadir' => $byStatus[AttendanceStatus::Hadir->value],
            'terlambat' => $byStatus[AttendanceStatus::Terlambat->value],
            'izin' => $byStatus[AttendanceStatus::Izin->value],
            'sakit' => $byStatus[AttendanceStatus::Sakit->value],
            'cuti' => $byStatus[AttendanceStatus::Cuti->value],
            'belum_check_in' => max(0, $totalEmployees - $recorded),
        ];
    }

    public function attendanceRows(Carbon $date): LengthAwarePaginator
    {
        return DB::table('users')
            ->leftJoin('attendances', function ($join) use ($date) {
                $join->on('attendances.user_id', '=', 'users.id')
                    ->whereDate('attendances.tanggal', $date->toDateString());
            })
            ->whereNull('users.deleted_at')
            ->where('users.role', Role::Karyawan->value)
            ->select([
                'users.id',
                'users.name',
                'users.nip',
                'attendances.id as attendance_id',
                'attendances.jam_masuk',
                'attendances.jam_keluar',
                'attendances.status',
                'attendances.keterangan',
            ])
            ->orderByRaw(
                'CASE WHEN attendances.status = ? THEN 0 WHEN attendances.id IS NULL THEN 1 ELSE 2 END',
                [AttendanceStatus::Terlambat->value],
            )
            ->orderByRaw('CASE WHEN attendances.jam_masuk IS NULL THEN 1 ELSE 0 END')
            ->orderBy('attendances.jam_masuk')
            ->orderBy('users.name')
            ->paginate(self::PER_PAGE);
    }
}
