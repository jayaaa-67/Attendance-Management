<?php

namespace App\Http\Controllers\Employee;

use App\Exceptions\AttendanceException;
use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendanceService) {}

    public function checkIn(Request $request): RedirectResponse
    {
        try {
            $attendance = $this->attendanceService->checkIn($request->user());
        } catch (AttendanceException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with(
            'success',
            "Check-in berhasil pukul {$attendance->jam_masuk} ({$attendance->status->label()})."
        );
    }

    public function checkOut(Request $request): RedirectResponse
    {
        try {
            $attendance = $this->attendanceService->checkOut($request->user());
        } catch (AttendanceException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $duration = $this->attendanceService->formattedDuration($attendance);

        return back()->with(
            'success',
            "Check-out berhasil pukul {$attendance->jam_keluar}. Durasi kerja {$duration}."
        );
    }
}
