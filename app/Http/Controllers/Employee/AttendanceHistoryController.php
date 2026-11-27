<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\AttendanceHistoryRequest;
use App\Models\Attendance;
use App\Services\AttendanceRecapService;
use App\Services\AttendanceService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceHistoryController extends Controller
{
    public function index(
        AttendanceHistoryRequest $request,
        AttendanceRecapService $recapService,
        AttendanceService $attendanceService,
    ): View {
        Gate::authorize('viewAny', Attendance::class);

        $user = $request->user();
        $validated = $request->validated();
        $month = (int) $validated['month'];
        $year = (int) $validated['year'];

        $attendances = $user->attendances()
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->orderByDesc('tanggal')
            ->paginate(15)
            ->withQueryString();

        $durations = $attendances->getCollection()->mapWithKeys(
            fn (Attendance $attendance) => [
                $attendance->id => $attendanceService->formattedDuration($attendance),
            ]
        );

        $recap = $recapService->recapFor($user, $year, $month);

        $months = collect(range(1, 12))->mapWithKeys(
            fn (int $monthNumber) => [
                $monthNumber => Carbon::create($year, $monthNumber, 1)->translatedFormat('F'),
            ]
        );

        $years = collect(range(2000, now()->year))
            ->push($year)
            ->unique()
            ->sortDesc()
            ->values();

        $periodLabel = Carbon::create($year, $month, 1)->translatedFormat('F Y');

        return view('employee.attendance.history', [
            'attendances' => $attendances,
            'durations' => $durations,
            'recap' => $recap,
            'month' => $month,
            'year' => $year,
            'months' => $months,
            'years' => $years,
            'periodLabel' => $periodLabel,
        ]);
    }
}
