<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AttendanceHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function at(string $datetime): void
    {
        Carbon::setTestNow(Carbon::parse($datetime, 'Asia/Jakarta'));
    }

    private function employee(string $createdAt = '2025-01-01 00:00:00'): User
    {
        $employee = User::factory()->create();

        $employee->forceFill([
            'created_at' => Carbon::parse($createdAt, 'Asia/Jakarta'),
        ])->saveQuietly();

        return $employee->refresh();
    }

    private function attendance(
        User $employee,
        string $date,
        AttendanceStatus $status = AttendanceStatus::Hadir,
        ?string $checkIn = '07:55:00',
        ?string $checkOut = '17:00:00',
        ?string $note = null,
    ): Attendance {
        return Attendance::factory()->create([
            'user_id' => $employee->id,
            'tanggal' => $date,
            'jam_masuk' => $checkIn,
            'jam_keluar' => $checkOut,
            'status' => $status,
            'keterangan' => $note,
        ]);
    }

    public function test_employee_only_sees_own_attendance_history(): void
    {
        $this->at('2026-11-27 10:00:00');

        $budi = $this->employee('2026-01-01 00:00:00');
        $siti = $this->employee('2026-01-01 00:00:00');

        $budiAttendance = $this->attendance($budi, '2026-11-02', note: 'Catatan milik Budi');
        $sitiAttendance = $this->attendance($siti, '2026-11-03', note: 'Catatan milik Siti');

        $this->actingAs($budi)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Catatan milik Budi')
            ->assertDontSee('Catatan milik Siti')
            ->assertViewHas('attendances', fn ($attendances) => $attendances->total() === 1
                && $attendances->first()->user_id === $budi->id);

        $this->actingAs($siti)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Catatan milik Siti')
            ->assertDontSee('Catatan milik Budi');

        $this->assertTrue(Gate::forUser($budi)->allows('view', $budiAttendance));
        $this->assertFalse(Gate::forUser($budi)->allows('view', $sitiAttendance));
    }

    public function test_history_ignores_user_id_query_parameter(): void
    {
        $this->at('2026-11-27 10:00:00');

        $budi = $this->employee('2026-01-01 00:00:00');
        $siti = $this->employee('2026-01-01 00:00:00');

        $this->attendance($budi, '2026-11-02', note: 'Catatan milik Budi');
        $this->attendance($siti, '2026-11-03', note: 'Catatan milik Siti');

        $this->actingAs($budi)
            ->get(route('employee.attendance.history', [
                'month' => 11,
                'year' => 2026,
                'user_id' => $siti->id,
            ]))
            ->assertOk()
            ->assertSee('Catatan milik Budi')
            ->assertDontSee('Catatan milik Siti')
            ->assertViewHas('attendances', fn ($attendances) => $attendances->total() === 1
                && $attendances->first()->user_id === $budi->id);
    }

    public function test_history_filter_uses_selected_month_and_year(): void
    {
        $this->at('2026-11-27 10:00:00');
        $employee = $this->employee();

        $this->attendance($employee, '2026-10-05', note: 'Data Oktober');
        $this->attendance($employee, '2026-11-02', note: 'Data November');
        $this->attendance($employee, '2025-12-01', note: 'Data Desember');

        $this->actingAs($employee)
            ->get(route('employee.attendance.history'))
            ->assertOk()
            ->assertSee('Data November')
            ->assertDontSee('Data Oktober')
            ->assertDontSee('Data Desember');

        $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 10, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Data Oktober')
            ->assertDontSee('Data November');

        $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 12, 'year' => 2025]))
            ->assertOk()
            ->assertSee('Data Desember')
            ->assertDontSee('Data November');
    }

    public function test_history_paginates_fifteen_records_and_keeps_filter_in_links(): void
    {
        $this->at('2026-11-27 10:00:00');
        $employee = $this->employee('2026-01-01 00:00:00');

        $date = Carbon::parse('2026-11-02', 'Asia/Jakarta');
        $created = 0;

        while ($created < 19) {
            if ($date->isWeekday()) {
                $this->attendance($employee, $date->toDateString());
                $created++;
            }

            $date->addDay();
        }

        $response = $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026]))
            ->assertOk();

        $attendances = $response->viewData('attendances');

        $this->assertSame(19, $attendances->total());
        $this->assertSame(15, $attendances->count());
        $this->assertSame(2, $attendances->lastPage());
        $this->assertStringContainsString('month=11', $attendances->url(2));
        $this->assertStringContainsString('year=2026', $attendances->url(2));

        $secondPage = $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026, 'page' => 2]))
            ->assertOk()
            ->viewData('attendances');

        $this->assertSame(4, $secondPage->count());
    }

    public function test_monthly_recap_counts_status_alfa_and_total_work_hours(): void
    {
        $this->at('2026-11-27 10:00:00');
        $employee = $this->employee('2026-10-01 00:00:00');

        $this->attendance($employee, '2026-11-02', AttendanceStatus::Hadir, '07:55:00', '17:00:00');
        $this->attendance($employee, '2026-11-03', AttendanceStatus::Terlambat, '08:15:00', '17:00:00');
        $this->attendance($employee, '2026-11-04', AttendanceStatus::Izin, null, null, 'Izin keluarga');
        $this->attendance($employee, '2026-11-05', AttendanceStatus::Sakit, null, null, 'Sakit');
        $this->attendance($employee, '2026-11-06', AttendanceStatus::Cuti, null, null, 'Cuti');
        $this->attendance($employee, '2026-11-09', AttendanceStatus::Hadir, '08:00:00', '16:30:00');

        $response = $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->assertSee('26 jam 20 menit');

        $recap = $response->viewData('recap');

        $this->assertSame(2, $recap['hadir']);
        $this->assertSame(1, $recap['terlambat']);
        $this->assertSame(1, $recap['izin']);
        $this->assertSame(1, $recap['sakit']);
        $this->assertSame(1, $recap['cuti']);
        $this->assertSame(13, $recap['alfa']);
        $this->assertSame(1580, $recap['total_minutes']);
        $this->assertSame('26 jam 20 menit', $recap['total_formatted']);
    }

    public function test_alfa_does_not_count_today_or_days_before_registration(): void
    {
        $this->at('2026-11-27 10:00:00');
        $employee = $this->employee('2026-11-16 00:00:00');

        $recap = $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->viewData('recap');

        $this->assertSame(9, $recap['alfa']);
    }

    public function test_month_without_records_shows_empty_state(): void
    {
        $this->at('2026-11-27 10:00:00');
        $employee = $this->employee('2025-01-01 00:00:00');

        $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 1, 'year' => 2025]))
            ->assertOk()
            ->assertSee('Tidak ada data absensi')
            ->assertSee('Januari 2025');
    }

    public function test_invalid_month_and_year_fall_back_to_current_period(): void
    {
        $this->at('2026-11-27 10:00:00');
        $employee = $this->employee();

        $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 99, 'year' => 99999]))
            ->assertOk()
            ->assertViewHas('month', 11)
            ->assertViewHas('year', 2026);

        $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 'abc', 'year' => 'xyz']))
            ->assertOk()
            ->assertViewHas('month', 11)
            ->assertViewHas('year', 2026);
    }

    public function test_history_page_displays_indonesian_date_and_navbar_link(): void
    {
        $this->at('2026-11-27 10:00:00');
        $employee = $this->employee();

        $this->attendance($employee, '2026-11-27');

        $this->actingAs($employee)
            ->get(route('employee.dashboard'))
            ->assertOk()
            ->assertSee('Riwayat Absensi')
            ->assertSee(route('employee.attendance.history'));

        $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Jumat, 27 Nov 2026')
            ->assertSee('Hadir');
    }
}
