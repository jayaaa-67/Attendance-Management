<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;

class AttendanceRecapService
{
    public function __construct(private AttendanceService $attendanceService) {}

    /**
     * @return array{
     *     hadir: int,
     *     terlambat: int,
     *     izin: int,
     *     sakit: int,
     *     cuti: int,
     *     alfa: int,
     *     total_minutes: int,
     *     total_formatted: string
     * }
     */
    public function recapFor(User $user, int $year, int $month): array
    {
        $records = $user->attendances()
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->get();

        $counts = $this->emptyCounts();
        $attendanceDates = [];
        $totalMinutes = 0;

        foreach ($records as $attendance) {
            $counts[$attendance->status->value]++;
            $attendanceDates[$attendance->tanggal->toDateString()] = true;
            $totalMinutes += $this->attendanceService->durationInMinutes($attendance) ?? 0;
        }

        return $this->recapFromAggregates(
            $user,
            $year,
            $month,
            $counts,
            $attendanceDates,
            $totalMinutes,
        );
    }

    /**
     * @param  array<string, int>  $counts
     * @param  array<string, bool>  $attendanceDates
     * @return array{
     *     hadir: int,
     *     terlambat: int,
     *     izin: int,
     *     sakit: int,
     *     cuti: int,
     *     alfa: int,
     *     total_minutes: int,
     *     total_formatted: string
     * }
     */
    public function recapFromAggregates(
        User $user,
        int $year,
        int $month,
        array $counts,
        array $attendanceDates,
        int $totalMinutes,
    ): array {
        $counts = array_merge($this->emptyCounts(), $counts);
        $timezone = config('app.timezone');
        $periodStart = Carbon::create($year, $month, 1, 0, 0, 0, $timezone)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $today = now()->startOfDay();

        $registrationDate = $user->created_at?->copy()->startOfDay() ?? $periodStart->copy();
        $start = $registrationDate->greaterThan($periodStart)
            ? $registrationDate->copy()
            : $periodStart->copy();

        $lastCountableDate = $periodEnd->lessThan($today)
            ? $periodEnd->copy()
            : $today->copy()->subDay();

        $alfa = 0;

        for ($date = $start->copy(); $date->lessThanOrEqualTo($lastCountableDate); $date->addDay()) {
            if ($date->isWeekday() && ! isset($attendanceDates[$date->toDateString()])) {
                $alfa++;
            }
        }

        return [
            ...$counts,
            'alfa' => $alfa,
            'total_minutes' => $totalMinutes,
            'total_formatted' => $this->attendanceService->formatMinutes($totalMinutes),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function emptyCounts(): array
    {
        return [
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'cuti' => 0,
        ];
    }
}
