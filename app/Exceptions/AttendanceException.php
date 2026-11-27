<?php

namespace App\Exceptions;

use App\Enums\AttendanceStatus;
use Exception;

class AttendanceException extends Exception
{
    public static function alreadyHasAttendance(): self
    {
        return new self('Anda sudah memiliki catatan absensi hari ini.');
    }

    public static function notCheckedIn(): self
    {
        return new self('Anda belum check-in hari ini.');
    }

    public static function alreadyCheckedOut(): self
    {
        return new self('Anda sudah check-out hari ini.');
    }

    public static function leaveDay(AttendanceStatus $status): self
    {
        return new self("Anda tidak dapat check-out karena hari ini tercatat {$status->label()}.");
    }

    public static function leaveDayCheckIn(AttendanceStatus $status): self
    {
        return new self("Anda tidak dapat check-in karena hari ini tercatat {$status->label()}.");
    }

    public static function noWorkingDaysInRange(): self
    {
        return new self('Rentang tanggal tidak memiliki hari kerja Senin-Jumat.');
    }

    public static function checkoutBeforeCheckIn(): self
    {
        return new self('Jam keluar tidak boleh lebih awal dari jam masuk.');
    }
}
