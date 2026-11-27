<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AttendanceService $attendanceService): View
    {
        $attendance = $attendanceService->todayFor($request->user());

        return view('employee.dashboard', [
            'attendance' => $attendance,
            'duration' => $attendance ? $attendanceService->formattedDuration($attendance) : null,
        ]);
    }
}
