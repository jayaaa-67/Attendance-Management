<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

class AttendanceService
{
    public function todayFor(User $user): ?Attendance
    {
        return $user->attendances()
            ->whereDate('tanggal', now()->toDateString())
            ->first();
    }

    public function checkIn(User $user): Attendance
    {
        $now = now();
        $today = $now->toDateString();

        $existing = $user->attendances()->whereDate('tanggal', $today)->first();

        if ($existing) {
            if ($existing->status->isLeave()) {
                throw AttendanceException::leaveDayCheckIn($existing->status);
            }

            throw AttendanceException::alreadyHasAttendance();
        }

        $status = $this->statusForCheckInTime($now);

        try {
            return $user->attendances()->create([
                'tanggal' => $today,
                'jam_masuk' => $now->format('H:i:s'),
                'status' => $status,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw AttendanceException::alreadyHasAttendance();
        }
    }

    public function statusForCheckInTime(Carbon $checkInTime): AttendanceStatus
    {
        $lateThreshold = $checkInTime->copy()->setTime(8, 0, 0);

        return $checkInTime->greaterThan($lateThreshold)
            ? AttendanceStatus::Terlambat
            : AttendanceStatus::Hadir;
    }

    public function checkOut(User $user): Attendance
    {
        $attendance = $this->todayFor($user);

        if (! $attendance) {
            throw AttendanceException::notCheckedIn();
        }

        if ($attendance->status->isLeave()) {
            throw AttendanceException::leaveDay($attendance->status);
        }

        if (! $attendance->jam_masuk) {
            throw AttendanceException::notCheckedIn();
        }

        if ($attendance->jam_keluar) {
            throw AttendanceException::alreadyCheckedOut();
        }

        $attendance->update([
            'jam_keluar' => now()->format('H:i:s'),
        ]);

        return $attendance->refresh();
    }

    public function durationInMinutes(Attendance $attendance): ?int
    {
        if (! $attendance->jam_masuk || ! $attendance->jam_keluar) {
            return null;
        }

        $date = $attendance->tanggal->format('Y-m-d');
        $timezone = config('app.timezone');

        $start = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$attendance->jam_masuk}", $timezone);
        $end = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$attendance->jam_keluar}", $timezone);

        return max(0, (int) $start->diffInMinutes($end));
    }

    public function formattedDuration(Attendance $attendance): string
    {
        $minutes = $this->durationInMinutes($attendance);

        if ($minutes === null) {
            return '-';
        }

        return $this->formatMinutes($minutes);
    }

    public function formatMinutes(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0 && $remainingMinutes > 0) {
            return "{$hours} jam {$remainingMinutes} menit";
        }

        if ($hours > 0) {
            return "{$hours} jam";
        }

        return "{$remainingMinutes} menit";
    }
}
