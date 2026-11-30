<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function employee(): User
    {
        return User::factory()->create();
    }

    private function at(string $datetime): void
    {
        Carbon::setTestNow(Carbon::parse($datetime, 'Asia/Jakarta'));
    }

    public function test_employee_can_check_in_once_per_day(): void
    {
        $this->at('2026-11-27 07:30:00');
        $employee = $this->employee();

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkin'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('attendances', 1);

        $attendance = Attendance::where('user_id', $employee->id)->firstOrFail();

        $this->assertSame('2026-11-27', $attendance->tanggal->format('Y-m-d'));
        $this->assertSame('07:30:00', $attendance->jam_masuk);
        $this->assertNull($attendance->jam_keluar);
        $this->assertSame(AttendanceStatus::Hadir, $attendance->status);

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkin'))
            ->assertRedirect()
            ->assertSessionHas('error', 'Anda sudah memiliki catatan absensi hari ini.');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_check_in_just_before_eight_is_present(): void
    {
        $this->at('2026-11-27 07:59:59');
        $employee = $this->employee();

        $this->actingAs($employee)->post(route('employee.attendance.checkin'));

        $attendance = Attendance::where('user_id', $employee->id)->firstOrFail();

        $this->assertSame(AttendanceStatus::Hadir, $attendance->status);
        $this->assertSame('07:59:59', $attendance->jam_masuk);
    }

    public function test_check_in_at_exactly_eight_is_present(): void
    {
        $this->at('2026-11-27 08:00:00');
        $employee = $this->employee();

        $this->actingAs($employee)->post(route('employee.attendance.checkin'));

        $attendance = Attendance::where('user_id', $employee->id)->firstOrFail();

        $this->assertSame(AttendanceStatus::Hadir, $attendance->status);
        $this->assertSame('08:00:00', $attendance->jam_masuk);
    }

    public function test_check_in_after_eight_is_late(): void
    {
        $this->at('2026-11-27 08:00:01');
        $employee = $this->employee();

        $this->actingAs($employee)->post(route('employee.attendance.checkin'));

        $attendance = Attendance::where('user_id', $employee->id)->firstOrFail();

        $this->assertSame(AttendanceStatus::Terlambat, $attendance->status);
        $this->assertSame('08:00:01', $attendance->jam_masuk);
    }

    public function test_check_in_is_rejected_when_leave_record_exists(): void
    {
        $this->at('2026-11-27 07:30:00');
        $employee = $this->employee();

        Attendance::factory()->create([
            'user_id' => $employee->id,
            'tanggal' => '2026-11-27',
            'jam_masuk' => null,
            'status' => AttendanceStatus::Izin,
            'keterangan' => 'Keperluan keluarga',
        ]);

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkin'))
            ->assertSessionHas('error', 'Anda tidak dapat check-in karena hari ini tercatat Izin.');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_check_in_is_rejected_for_each_leave_status(): void
    {
        $dates = [
            AttendanceStatus::Izin->value => '2026-11-24',
            AttendanceStatus::Sakit->value => '2026-11-25',
            AttendanceStatus::Cuti->value => '2026-11-26',
        ];

        foreach ($dates as $status => $date) {
            $this->at("{$date} 07:30:00");
            $employee = $this->employee();
            $status = AttendanceStatus::from($status);

            Attendance::factory()->create([
                'user_id' => $employee->id,
                'tanggal' => $date,
                'jam_masuk' => null,
                'status' => $status,
                'keterangan' => "Catatan {$status->label()}",
            ]);

            $this->actingAs($employee)
                ->post(route('employee.attendance.checkin'))
                ->assertSessionHas('error', "Anda tidak dapat check-in karena hari ini tercatat {$status->label()}.");
        }

        $this->assertDatabaseCount('attendances', 3);
    }

    public function test_check_in_ignores_user_id_from_request(): void
    {
        $this->at('2026-11-27 07:30:00');
        $employee = $this->employee();
        $otherEmployee = $this->employee();

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkin'), ['user_id' => $otherEmployee->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', ['user_id' => $employee->id]);
        $this->assertDatabaseMissing('attendances', ['user_id' => $otherEmployee->id]);
    }

    public function test_check_out_without_check_in_is_rejected(): void
    {
        $this->at('2026-11-27 16:00:00');
        $employee = $this->employee();

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkout'))
            ->assertSessionHas('error', 'Anda belum check-in hari ini.');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_out_cannot_be_done_twice(): void
    {
        $this->at('2026-11-27 07:00:00');
        $employee = $this->employee();

        $this->actingAs($employee)->post(route('employee.attendance.checkin'));

        $this->at('2026-11-27 16:00:00');
        $this->actingAs($employee)
            ->post(route('employee.attendance.checkout'))
            ->assertSessionHas('success');

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkout'))
            ->assertSessionHas('error', 'Anda sudah check-out hari ini.');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_check_out_is_rejected_for_leave_record(): void
    {
        $this->at('2026-11-27 16:00:00');
        $employee = $this->employee();

        Attendance::factory()->create([
            'user_id' => $employee->id,
            'tanggal' => '2026-11-27',
            'jam_masuk' => null,
            'status' => AttendanceStatus::Sakit,
            'keterangan' => 'Demam',
        ]);

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkout'))
            ->assertSessionHas('error', 'Anda tidak dapat check-out karena hari ini tercatat Sakit.');

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'jam_keluar' => null,
        ]);
    }

    public function test_check_out_records_time_and_calculates_duration(): void
    {
        $this->at('2026-11-27 07:55:00');
        $employee = $this->employee();

        $this->actingAs($employee)->post(route('employee.attendance.checkin'));

        $this->at('2026-11-27 17:05:00');
        $this->actingAs($employee)
            ->post(route('employee.attendance.checkout'))
            ->assertSessionHas('success');

        $attendance = Attendance::where('user_id', $employee->id)->firstOrFail();
        $service = app(AttendanceService::class);

        $this->assertSame('17:05:00', $attendance->jam_keluar);
        $this->assertSame(550, $service->durationInMinutes($attendance));
        $this->assertSame('9 jam 10 menit', $service->formattedDuration($attendance));
    }

    public function test_dashboard_shows_today_attendance_state_and_actions(): void
    {
        $this->at('2026-11-27 07:30:00');
        $employee = $this->employee();

        $this->actingAs($employee)
            ->get(route('employee.dashboard'))
            ->assertOk()
            ->assertSee('Belum check-in')
            ->assertSee('Check-in Sekarang')
            ->assertSee('Asia/Jakarta');

        $this->actingAs($employee)->post(route('employee.attendance.checkin'));

        $this->actingAs($employee)
            ->get(route('employee.dashboard'))
            ->assertOk()
            ->assertSee('Sudah check-in')
            ->assertSee('07:30')
            ->assertSee('Check-out Sekarang');

        $this->at('2026-11-27 16:00:00');
        $this->actingAs($employee)->post(route('employee.attendance.checkout'));

        $this->actingAs($employee)
            ->get(route('employee.dashboard'))
            ->assertOk()
            ->assertSee('Sudah check-out')
            ->assertSee('8 jam 30 menit');
    }

    public function test_database_rejects_duplicate_attendance_for_same_employee_and_date(): void
    {
        $this->at('2026-11-27 07:30:00');
        $employee = $this->employee();

        Attendance::factory()->create([
            'user_id' => $employee->id,
            'tanggal' => '2026-11-27',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        Attendance::factory()->create([
            'user_id' => $employee->id,
            'tanggal' => '2026-11-27',
        ]);
    }
}
