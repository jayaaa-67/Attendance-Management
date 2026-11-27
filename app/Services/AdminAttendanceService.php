<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceConflictException;
use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminAttendanceService
{
    public function __construct(private AttendanceService $attendanceService) {}

    /**
     * @return array<int, string>
     */
    public function createLeave(
        User $employee,
        AttendanceStatus $status,
        Carbon $startDate,
        ?Carbon $endDate,
        string $keterangan,
    ): array {
        if (! $status->isLeave()) {
            throw new \InvalidArgumentException('Status manual harus izin, sakit, atau cuti.');
        }

        $endDate ??= $startDate->copy();
        $dates = $this->datesFor($startDate, $endDate);

        if ($dates === []) {
            throw AttendanceException::noWorkingDaysInRange();
        }

        $conflicts = $this->conflictDates($employee, $dates);

        if ($conflicts !== []) {
            throw new AttendanceConflictException($conflicts);
        }

        try {
            DB::transaction(function () use ($employee, $status, $dates, $keterangan) {
                foreach ($dates as $date) {
                    Attendance::create([
                        'user_id' => $employee->id,
                        'tanggal' => $date,
                        'jam_masuk' => null,
                        'jam_keluar' => null,
                        'status' => $status,
                        'keterangan' => $keterangan,
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            $conflicts = $this->conflictDates($employee, $dates);

            throw new AttendanceConflictException($conflicts !== [] ? $conflicts : $dates);
        }

        return $dates;
    }

    /**
     * @param  array{status: string, jam_masuk?: string|null, jam_keluar?: string|null, keterangan?: string|null}  $data
     */
    public function update(Attendance $attendance, array $data): Attendance
    {
        $status = AttendanceStatus::from($data['status']);

        if ($status->isLeave()) {
            $attendance->update([
                'jam_masuk' => null,
                'jam_keluar' => null,
                'status' => $status,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            return $attendance->refresh();
        }

        $checkIn = $this->normalizeTime($data['jam_masuk'] ?? null);
        $checkOut = $this->normalizeTime($data['jam_keluar'] ?? null);

        if ($checkIn === null) {
            throw new \InvalidArgumentException('Jam masuk wajib diisi untuk status hadir atau terlambat.');
        }

        if ($checkOut !== null && $checkOut < $checkIn) {
            throw AttendanceException::checkoutBeforeCheckIn();
        }

        $status = $this->attendanceService->statusForCheckInTime(
            Carbon::createFromFormat('H:i:s', $checkIn, config('app.timezone'))
        );

        $attendance->update([
            'jam_masuk' => $checkIn,
            'jam_keluar' => $checkOut,
            'status' => $status,
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        return $attendance->refresh();
    }

    /**
     * @return array<int, string>
     */
    private function datesFor(Carbon $startDate, Carbon $endDate): array
    {
        if ($startDate->isSameDay($endDate)) {
            return [$startDate->toDateString()];
        }

        $dates = [];

        for ($date = $startDate->copy(); $date->lessThanOrEqualTo($endDate); $date->addDay()) {
            if ($date->isWeekday()) {
                $dates[] = $date->toDateString();
            }
        }

        return $dates;
    }

    /**
     * @param  array<int, string>  $dates
     * @return array<int, string>
     */
    private function conflictDates(User $employee, array $dates): array
    {
        $existingDates = $employee->attendances()
            ->whereDate('tanggal', '>=', $dates[0])
            ->whereDate('tanggal', '<=', $dates[array_key_last($dates)])
            ->pluck('tanggal')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->all();

        return array_values(array_intersect($dates, $existingDates));
    }

    private function normalizeTime(?string $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        return Carbon::createFromFormat('H:i', $time)->format('H:i:s');
    }
}
