<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Terlambat = 'terlambat';
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Cuti = 'cuti';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Terlambat => 'Terlambat',
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
            self::Cuti => 'Cuti',
        };
    }

    public function isPresent(): bool
    {
        return in_array($this, [self::Hadir, self::Terlambat], true);
    }

    public function isLeave(): bool
    {
        return in_array($this, [self::Izin, self::Sakit, self::Cuti], true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Hadir => 'text-bg-success',
            self::Terlambat => 'text-bg-warning',
            self::Izin => 'text-bg-info',
            self::Sakit => 'text-bg-danger',
            self::Cuti => 'text-bg-secondary',
        };
    }
}
