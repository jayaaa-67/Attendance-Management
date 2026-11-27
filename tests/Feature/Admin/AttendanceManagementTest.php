<?php

namespace Tests\Feature\Admin;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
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

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function employee(string $name = 'Karyawan Uji'): User
    {
        return User::factory()->create(['name' => $name]);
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

    public function test_admin_can_filter_attendance_by_date_range_employee_and_status(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $andi = $this->employee('Andi');
        $budi = $this->employee('Budi');

        $this->attendance($andi, '2026-11-02', note: 'A Hadir');
        $this->attendance($andi, '2026-11-03', AttendanceStatus::Izin, null, null, 'A Izin');
        $this->attendance($budi, '2026-11-02', AttendanceStatus::Terlambat, '08:15:00', '17:00:00', 'B Terlambat');
        $this->attendance($budi, '2026-10-05', note: 'B Oktober');
        $this->attendance($andi, '2026-11-27', note: 'A Hari Ini');

        $this->actingAs($admin)
            ->get(route('admin.attendances.index'))
            ->assertOk()
            ->assertSee('A Hari Ini')
            ->assertDontSee('A Hadir')
            ->assertDontSee('B Oktober');

        $this->actingAs($admin)
            ->get(route('admin.attendances.index', ['tanggal' => '2026-11-02']))
            ->assertOk()
            ->assertSee('A Hadir')
            ->assertSee('B Terlambat')
            ->assertDontSee('A Izin');

        $this->actingAs($admin)
            ->get(route('admin.attendances.index', ['dari' => '2026-11-02', 'sampai' => '2026-11-03']))
            ->assertOk()
            ->assertSee('A Hadir')
            ->assertSee('A Izin')
            ->assertSee('B Terlambat');

        $this->actingAs($admin)
            ->get(route('admin.attendances.index', [
                'dari' => '2026-11-02',
                'sampai' => '2026-11-03',
                'employee_id' => $andi->id,
            ]))
            ->assertOk()
            ->assertSee('A Hadir')
            ->assertSee('A Izin')
            ->assertDontSee('B Terlambat');

        $this->actingAs($admin)
            ->get(route('admin.attendances.index', [
                'dari' => '2026-11-02',
                'sampai' => '2026-11-03',
                'status' => 'izin',
            ]))
            ->assertOk()
            ->assertSee('A Izin')
            ->assertDontSee('A Hadir')
            ->assertDontSee('B Terlambat');

        $this->actingAs($admin)
            ->get(route('admin.attendances.index', ['dari' => '2026-11-05', 'sampai' => '2026-11-01']))
            ->assertOk()
            ->assertSee('A Hari Ini')
            ->assertDontSee('A Hadir');

        $this->actingAs($admin)
            ->get(route('admin.attendances.index', ['tanggal' => 'abc']))
            ->assertOk()
            ->assertSee('A Hari Ini');
    }

    public function test_attendance_index_paginates_and_keeps_filters(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();

        for ($day = 1; $day <= 16; $day++) {
            $this->attendance($employee, sprintf('2026-11-%02d', $day));
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.attendances.index', [
                'dari' => '2026-11-01',
                'sampai' => '2026-11-16',
                'employee_id' => $employee->id,
                'status' => 'hadir',
            ]))
            ->assertOk();

        $attendances = $response->viewData('attendances');

        $this->assertSame(16, $attendances->total());
        $this->assertSame(15, $attendances->count());
        $this->assertSame(2, $attendances->lastPage());

        $secondPageUrl = $attendances->url(2);
        $this->assertStringContainsString('dari=2026-11-01', $secondPageUrl);
        $this->assertStringContainsString('sampai=2026-11-16', $secondPageUrl);
        $this->assertStringContainsString('employee_id='.$employee->id, $secondPageUrl);
        $this->assertStringContainsString('status=hadir', $secondPageUrl);
    }

    public function test_soft_deleted_employee_name_is_still_shown_in_attendance_list(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee('Karyawan Dihapus');

        $this->attendance($employee, '2026-11-02', note: 'Riwayat tetap ada');
        $employee->delete();

        $this->actingAs($admin)
            ->get(route('admin.attendances.index', ['tanggal' => '2026-11-02']))
            ->assertOk()
            ->assertSee('Karyawan Dihapus')
            ->assertSee('(dihapus)')
            ->assertSee('Riwayat tetap ada');
    }

    public function test_admin_can_create_single_leave_attendance(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-30',
                'status' => 'izin',
                'keterangan' => 'Keperluan keluarga',
            ])
            ->assertRedirect(route('admin.attendances.index', [
                'tanggal' => '2026-11-30',
                'employee_id' => $employee->id,
            ]))
            ->assertSessionHas('success');

        $attendance = Attendance::where('user_id', $employee->id)->firstOrFail();

        $this->assertSame('2026-11-30', $attendance->tanggal->format('Y-m-d'));
        $this->assertSame(AttendanceStatus::Izin, $attendance->status);
        $this->assertNull($attendance->jam_masuk);
        $this->assertNull($attendance->jam_keluar);
        $this->assertSame('Keperluan keluarga', $attendance->keterangan);
    }

    public function test_admin_can_create_leave_for_weekday_range_only(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-02',
                'tanggal_selesai' => '2026-11-08',
                'status' => 'sakit',
                'keterangan' => 'Sakit demam',
            ])
            ->assertRedirect(route('admin.attendances.index', [
                'dari' => '2026-11-02',
                'sampai' => '2026-11-08',
                'employee_id' => $employee->id,
            ]))
            ->assertSessionHas('success');

        $attendances = Attendance::where('user_id', $employee->id)
            ->orderBy('tanggal')
            ->get();

        $this->assertCount(5, $attendances);
        $this->assertSame(
            ['2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06'],
            $attendances->map(fn (Attendance $attendance) => $attendance->tanggal->format('Y-m-d'))->all()
        );
        $this->assertTrue($attendances->every(
            fn (Attendance $attendance) => $attendance->status === AttendanceStatus::Sakit
                && $attendance->jam_masuk === null
                && $attendance->jam_keluar === null
        ));
    }

    public function test_leave_range_with_conflict_rejects_all_dates(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();

        $this->attendance($employee, '2026-11-04', note: 'Sudah ada');

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-02',
                'tanggal_selesai' => '2026-11-06',
                'status' => 'izin',
                'keterangan' => 'Keperluan keluarga',
            ])
            ->assertSessionHas('error', 'Absensi sudah ada pada tanggal: 04 Nov 2026.');

        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'keterangan' => 'Sudah ada',
        ]);
    }

    public function test_duplicate_single_leave_is_rejected(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();

        $this->attendance($employee, '2026-11-04', note: 'Sudah ada');

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-04',
                'status' => 'izin',
                'keterangan' => 'Keperluan keluarga',
            ])
            ->assertSessionHas('error', 'Absensi sudah ada pada tanggal: 04 Nov 2026.');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_manual_leave_validation_rejects_invalid_status_inactive_employee_and_invalid_range(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();
        $deletedEmployee = $this->employee('Karyawan Dihapus');
        $deletedEmployee->delete();

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-30',
                'status' => 'hadir',
                'keterangan' => 'Tidak boleh',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $deletedEmployee->id,
                'tanggal_mulai' => '2026-11-30',
                'status' => 'izin',
                'keterangan' => 'Karyawan dihapus',
            ])
            ->assertSessionHasErrors('employee_id');

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-30',
                'tanggal_selesai' => '2026-11-01',
                'status' => 'izin',
                'keterangan' => 'Rentang salah',
            ])
            ->assertSessionHasErrors('tanggal_selesai');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_admin_can_edit_check_in_and_status_is_recalculated(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();
        $otherEmployee = $this->employee('Karyawan Lain');
        $attendance = $this->attendance($employee, '2026-11-02', AttendanceStatus::Hadir, '07:50:00', '17:00:00', 'Awal');

        $this->actingAs($admin)
            ->put(route('admin.attendances.update', $attendance), [
                'jam_masuk' => '08:30',
                'jam_keluar' => '17:00',
                'status' => 'hadir',
                'keterangan' => 'Koreksi jam',
                'tanggal' => '2026-12-01',
                'employee_id' => $otherEmployee->id,
            ])
            ->assertRedirect(route('admin.attendances.index', [
                'tanggal' => '2026-11-02',
                'employee_id' => $employee->id,
            ]))
            ->assertSessionHas('success');

        $attendance->refresh();

        $this->assertSame('08:30:00', $attendance->jam_masuk);
        $this->assertSame('17:00:00', $attendance->jam_keluar);
        $this->assertSame(AttendanceStatus::Terlambat, $attendance->status);
        $this->assertSame('Koreksi jam', $attendance->keterangan);
        $this->assertSame('2026-11-02', $attendance->tanggal->format('Y-m-d'));
        $this->assertSame($employee->id, $attendance->user_id);
    }

    public function test_admin_can_edit_attendance_to_leave_status(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();
        $attendance = $this->attendance($employee, '2026-11-02', AttendanceStatus::Hadir, '07:50:00', '17:00:00');

        $this->actingAs($admin)
            ->put(route('admin.attendances.update', $attendance), [
                'jam_masuk' => '',
                'jam_keluar' => '',
                'status' => 'sakit',
                'keterangan' => 'Sakit demam',
            ])
            ->assertSessionHas('success');

        $attendance->refresh();

        $this->assertSame(AttendanceStatus::Sakit, $attendance->status);
        $this->assertNull($attendance->jam_masuk);
        $this->assertNull($attendance->jam_keluar);
        $this->assertSame('Sakit demam', $attendance->keterangan);
    }

    public function test_edit_validation_rejects_invalid_time_rules(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();
        $attendance = $this->attendance($employee, '2026-11-02', AttendanceStatus::Hadir, '07:50:00', '17:00:00');

        $this->actingAs($admin)
            ->put(route('admin.attendances.update', $attendance), [
                'jam_masuk' => '08:30',
                'jam_keluar' => '07:30',
                'status' => 'hadir',
                'keterangan' => 'Salah',
            ])
            ->assertSessionHasErrors('jam_keluar');

        $this->actingAs($admin)
            ->put(route('admin.attendances.update', $attendance), [
                'jam_masuk' => '',
                'jam_keluar' => '17:00',
                'status' => 'hadir',
                'keterangan' => 'Tanpa jam masuk',
            ])
            ->assertSessionHasErrors('jam_masuk');

        $this->actingAs($admin)
            ->put(route('admin.attendances.update', $attendance), [
                'jam_masuk' => '08:00',
                'jam_keluar' => '17:00',
                'status' => 'izin',
                'keterangan' => 'Izin dengan jam',
            ])
            ->assertSessionHasErrors(['jam_masuk', 'jam_keluar']);

        $attendance->refresh();

        $this->assertSame('07:50:00', $attendance->jam_masuk);
        $this->assertSame('17:00:00', $attendance->jam_keluar);
        $this->assertSame(AttendanceStatus::Hadir, $attendance->status);
    }

    public function test_admin_can_view_attendance_create_and_edit_pages(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee('Karyawan Form');
        $attendance = $this->attendance($employee, '2026-11-02');

        $this->actingAs($admin)
            ->get(route('admin.attendances.create'))
            ->assertOk()
            ->assertSee('Tambah Izin/Sakit/Cuti');

        $this->actingAs($admin)
            ->get(route('admin.attendances.edit', $attendance))
            ->assertOk()
            ->assertSee('Koreksi Absensi')
            ->assertSee('Karyawan Form');
    }

    public function test_admin_can_delete_attendance(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();
        $attendance = $this->attendance($employee, '2026-11-02');

        $this->actingAs($admin)
            ->delete(route('admin.attendances.destroy', $attendance))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
    }

    public function test_leave_record_appears_in_employee_history_recap_dashboard_and_blocks_check_in(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee();

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-27',
                'status' => 'izin',
                'keterangan' => 'Izin keluarga',
            ])
            ->assertSessionHas('success');

        $this->actingAs($employee)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Izin keluarga')
            ->assertSee('Izin')
            ->assertViewHas('recap', fn (array $recap) => $recap['izin'] === 1);

        $this->actingAs($employee)
            ->get(route('employee.dashboard'))
            ->assertOk()
            ->assertSee('Izin')
            ->assertSee('Izin keluarga');

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkin'))
            ->assertSessionHas('error', 'Anda tidak dapat check-in karena hari ini tercatat Izin.');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_employee_cannot_access_admin_attendance_routes(): void
    {
        $this->at('2026-11-27 10:00:00');
        $employee = $this->employee();

        $this->actingAs($employee)
            ->get(route('admin.attendances.index'))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-30',
                'status' => 'izin',
                'keterangan' => 'Tidak boleh',
            ])
            ->assertForbidden();
    }

    public function test_admin_navbar_has_attendance_menu(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kehadiran')
            ->assertSee(route('admin.attendances.index'));
    }
}
