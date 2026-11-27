<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Support\Carbon;

class AttendanceConflictException extends Exception
{
    /**
     * @param  array<int, string>  $conflictDates
     */
    public function __construct(public readonly array $conflictDates)
    {
        $dates = collect($conflictDates)
            ->map(fn (string $date) => Carbon::parse($date)->translatedFormat('d M Y'))
            ->implode(', ');

        parent::__construct("Absensi sudah ada pada tanggal: {$dates}.");
    }
}
