<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(
        private AttendanceRecapService $recapService,
        private AttendanceService $attendanceService,
    ) {}

    /**
     * @return array{
     *     period_start: Carbon,
     *     period_end: Carbon,
     *     period_label: string,
     *     rows: Collection<int, array<string, mixed>>,
     *     totals: array<string, int|string>,
     *     employees: Collection<int, User>
     * }
     */
    public function monthly(int $year, int $month, ?int $employeeId = null): array
    {
        $timezone = config('app.timezone');
        $periodStart = Carbon::create($year, $month, 1, 0, 0, 0, $timezone)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $employees = $this->eligibleEmployeesQuery($year, $month, $employeeId)->get();
        $rows = $this->recapsFor($employees, $year, $month);

        return [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'period_label' => $periodStart->translatedFormat('F Y'),
            'rows' => $rows,
            'totals' => $this->totals($rows),
            'employees' => $this->employeeOptions($year, $month, $employeeId),
        ];
    }

    private function eligibleEmployeesQuery(int $year, int $month, ?int $employeeId): Builder
    {
        return User::withTrashed()
            ->where('role', Role::Karyawan->value)
            ->when($employeeId !== null, fn (Builder $query) => $query->whereKey($employeeId))
            ->where(function (Builder $query) use ($year, $month) {
                $query->whereNull('users.deleted_at')
                    ->orWhereHas('attendances', function (Builder $attendanceQuery) use ($year, $month) {
                        $attendanceQuery
                            ->whereYear('tanggal', $year)
                            ->whereMonth('tanggal', $month);
                    });
            })
            ->orderBy('name');
    }

    /**
     * @param  Collection<int, User>  $employees
     * @return Collection<int, array<string, mixed>>
     */
    private function recapsFor(Collection $employees, int $year, int $month): Collection
    {
        if ($employees->isEmpty()) {
            return collect();
        }

        $employeeIds = $employees->pluck('id')->all();

        $countsByUser = DB::table('attendances')
            ->whereIn('user_id', $employeeIds)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->selectRaw('user_id, status, COUNT(*) as total')
            ->groupBy('user_id', 'status')
            ->get()
            ->groupBy('user_id');

        $recordsByUser = Attendance::query()
            ->whereIn('user_id', $employeeIds)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->get(['user_id', 'tanggal', 'jam_masuk', 'jam_keluar'])
            ->groupBy('user_id');

        return $employees->map(function (User $employee) use ($countsByUser, $recordsByUser, $year, $month) {
            $counts = [];

            foreach ($countsByUser->get($employee->id, collect()) as $count) {
                $counts[$count->status] = (int) $count->total;
            }

            $attendanceDates = [];
            $totalMinutes = 0;

            foreach ($recordsByUser->get($employee->id, collect()) as $attendance) {
                $attendanceDates[$attendance->tanggal->toDateString()] = true;
                $totalMinutes += $this->attendanceService->durationInMinutes($attendance) ?? 0;
            }

            $recap = $this->recapService->recapFromAggregates(
                $employee,
                $year,
                $month,
                $counts,
                $attendanceDates,
                $totalMinutes,
            );

            return [
                'id' => $employee->id,
                'name' => $employee->name,
                'nip' => $employee->nip,
                'jabatan' => $employee->jabatan,
                'is_deleted' => $employee->trashed(),
                ...$recap,
            ];
        })->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int|string>
     */
    private function totals(Collection $rows): array
    {
        $totalMinutes = (int) $rows->sum('total_minutes');

        return [
            'hadir' => (int) $rows->sum('hadir'),
            'terlambat' => (int) $rows->sum('terlambat'),
            'izin' => (int) $rows->sum('izin'),
            'sakit' => (int) $rows->sum('sakit'),
            'cuti' => (int) $rows->sum('cuti'),
            'alfa' => (int) $rows->sum('alfa'),
            'total_minutes' => $totalMinutes,
            'total_formatted' => $this->attendanceService->formatMinutes($totalMinutes),
        ];
    }

    /**
     * @return Collection<int, User>
     */
    private function employeeOptions(int $year, int $month, ?int $employeeId): Collection
    {
        $employees = $this->eligibleEmployeesQuery($year, $month, null)->get();

        if ($employeeId !== null && ! $employees->contains('id', $employeeId)) {
            $selected = User::withTrashed()
                ->whereKey($employeeId)
                ->where('role', Role::Karyawan->value)
                ->first();

            if ($selected !== null) {
                $employees->push($selected);
            }
        }

        return $employees->sortBy('name')->values();
    }
}
