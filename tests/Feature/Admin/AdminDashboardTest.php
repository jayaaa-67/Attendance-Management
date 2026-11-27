<?php

namespace Tests\Feature\Admin;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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

    private function employee(string $name): User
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

    public function test_dashboard_summary_counts_only_active_employees_for_today(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();

        $hadir = $this->employee('Andi Hadir');
        $hadir->update(['nip' => 'KRY-001']);
        $terlambat = $this->employee('Budi Terlambat');
        $izin = $this->employee('Cici Izin');
        $sakit = $this->employee('Dedi Sakit');
        $cuti = $this->employee('Eka Cuti');
        $belum = $this->employee('Fajar Belum');
        $dihapus = $this->employee('Karyawan Dihapus');

        $this->attendance($hadir, '2026-11-27');
        $this->attendance($terlambat, '2026-11-27', AttendanceStatus::Terlambat, '08:15:00');
        $this->attendance($izin, '2026-11-27', AttendanceStatus::Izin, null, null, 'Izin keluarga');
        $this->attendance($sakit, '2026-11-27', AttendanceStatus::Sakit, null, null, 'Sakit demam');
        $this->attendance($cuti, '2026-11-27', AttendanceStatus::Cuti, null, null, 'Cuti tahunan');
        $this->attendance($belum, '2026-11-26');
        $this->attendance($dihapus, '2026-11-27');
        $this->attendance($admin, '2026-11-27');

        $dihapus->delete();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Jumat, 27 November 2026')
            ->assertSee('Segarkan')
            ->assertSee('Lihat semua kehadiran')
            ->assertSee(route('admin.attendances.index', ['tanggal' => '2026-11-27']), false)
            ->assertSee('60000')
            ->assertSee('Belum check-in')
            ->assertSee('KRY-001')
            ->assertSee('07:55')
            ->assertSee('08:15')
            ->assertSee('Izin keluarga')
            ->assertSee('Sakit demam')
            ->assertSee('Cuti tahunan')
            ->assertDontSee('Karyawan Dihapus');

        $summary = $response->viewData('summary');

        $this->assertSame([
            'total' => 6,
            'tercatat' => 5,
            'hadir' => 1,
            'terlambat' => 1,
            'izin' => 1,
            'sakit' => 1,
            'cuti' => 1,
            'belum_check_in' => 1,
        ], $summary);

        $this->assertSame(
            $summary['total'],
            $summary['hadir']
                + $summary['terlambat']
                + $summary['izin']
                + $summary['sakit']
                + $summary['cuti']
                + $summary['belum_check_in'],
        );

        $attendances = $response->viewData('attendances');

        $this->assertSame(6, $attendances->total());
        $this->assertSame(6, $attendances->count());
    }

    public function test_dashboard_orders_late_and_missing_employees_first(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();

        $hadir = $this->employee('Andi Hadir');
        $terlambat = $this->employee('Budi Terlambat');
        $izin = $this->employee('Cici Izin');
        $belum = $this->employee('Dedi Belum');
        $hadirSiang = $this->employee('Eka Hadir Siang');
        $terlambatPagi = $this->employee('Fajar Terlambat Pagi');

        $this->attendance($hadir, '2026-11-27', checkIn: '07:55:00');
        $this->attendance($terlambat, '2026-11-27', AttendanceStatus::Terlambat, '08:15:00');
        $this->attendance($izin, '2026-11-27', AttendanceStatus::Izin, null, null, 'Izin');
        $this->attendance($hadirSiang, '2026-11-27', checkIn: '09:30:00');
        $this->attendance($terlambatPagi, '2026-11-27', AttendanceStatus::Terlambat, '08:05:00');

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $names = $response->viewData('attendances')
            ->getCollection()
            ->pluck('name')
            ->all();

        $this->assertSame([
            'Fajar Terlambat Pagi',
            'Budi Terlambat',
            'Dedi Belum',
            'Andi Hadir',
            'Eka Hadir Siang',
            'Cici Izin',
        ], $names);
    }

    public function test_dashboard_paginates_active_employees(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();

        User::factory()->count(16)->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $attendances = $response->viewData('attendances');
        $summary = $response->viewData('summary');

        $this->assertSame(16, $attendances->total());
        $this->assertSame(15, $attendances->count());
        $this->assertSame(2, $attendances->lastPage());
        $this->assertSame(16, $summary['total']);
        $this->assertSame(16, $summary['belum_check_in']);
    }

    public function test_dashboard_shows_zero_summary_when_no_employees_exist(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada karyawan aktif');

        $summary = $response->viewData('summary');

        $this->assertSame([
            'total' => 0,
            'tercatat' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'cuti' => 0,
            'belum_check_in' => 0,
        ], $summary);
    }

    public function test_dashboard_shows_zero_statuses_when_employees_have_no_records_today(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();

        $this->employee('Andi');
        $this->employee('Budi');

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum check-in');

        $summary = $response->viewData('summary');

        $this->assertSame(2, $summary['total']);
        $this->assertSame(0, $summary['hadir']);
        $this->assertSame(0, $summary['terlambat']);
        $this->assertSame(0, $summary['izin']);
        $this->assertSame(0, $summary['sakit']);
        $this->assertSame(0, $summary['cuti']);
        $this->assertSame(2, $summary['belum_check_in']);
    }

    public function test_check_in_changes_dashboard_summary(): void
    {
        $this->at('2026-11-27 09:00:00');
        $admin = $this->admin();
        $employee = $this->employee('Andi Karyawan');

        $before = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->viewData('summary');

        $this->assertSame(1, $before['belum_check_in']);
        $this->assertSame(0, $before['terlambat']);

        $this->actingAs($employee)
            ->post(route('employee.attendance.checkin'))
            ->assertRedirect();

        $after = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Terlambat')
            ->viewData('summary');

        $this->assertSame(0, $after['belum_check_in']);
        $this->assertSame(1, $after['terlambat']);
    }

    public function test_leave_input_changes_dashboard_summary(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee('Andi Karyawan');

        $before = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->viewData('summary');

        $this->assertSame(1, $before['belum_check_in']);
        $this->assertSame(0, $before['izin']);

        $this->actingAs($admin)
            ->post(route('admin.attendances.store'), [
                'employee_id' => $employee->id,
                'tanggal_mulai' => '2026-11-27',
                'status' => AttendanceStatus::Izin->value,
                'keterangan' => 'Izin keperluan keluarga',
            ])
            ->assertRedirect();

        $after = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->viewData('summary');

        $this->assertSame(0, $after['belum_check_in']);
        $this->assertSame(1, $after['izin']);
    }
}
