<?php

namespace Tests\Feature\Admin;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceRecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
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

    private function employee(
        string $name,
        string $createdAt = '2025-01-01 00:00:00',
        array $attributes = [],
    ): User {
        $employee = User::factory()->create([
            'name' => $name,
            ...$attributes,
        ]);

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

    public function test_monthly_report_reuses_recap_service_and_totals_all_rows(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $budi = $this->employee('Budi Santoso', '2026-10-01 00:00:00', [
            'nip' => 'KRY-001',
            'jabatan' => 'Staff',
        ]);
        $siti = $this->employee('Siti Aminah', '2025-01-01 00:00:00', [
            'nip' => 'KRY-002',
            'jabatan' => 'Supervisor',
        ]);

        $this->attendance($budi, '2026-11-02', AttendanceStatus::Hadir, '07:55:00', '17:00:00');
        $this->attendance($budi, '2026-11-03', AttendanceStatus::Terlambat, '08:15:00', '17:00:00');
        $this->attendance($budi, '2026-11-04', AttendanceStatus::Izin, null, null, 'Izin keluarga');
        $this->attendance($budi, '2026-11-05', AttendanceStatus::Sakit, null, null, 'Sakit');
        $this->attendance($budi, '2026-11-06', AttendanceStatus::Cuti, null, null, 'Cuti');
        $this->attendance($budi, '2026-11-09', AttendanceStatus::Hadir, '08:00:00', '16:30:00');

        $this->attendance($siti, '2026-11-02', AttendanceStatus::Hadir, '08:00:00', '16:00:00');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.monthly'))
            ->assertOk()
            ->assertSee('Rekap Bulanan')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertSee('KRY-001')
            ->assertSee('Staff')
            ->assertSee('26 jam 20 menit')
            ->assertSee('34 jam 20 menit');

        $rows = $response->viewData('rows');
        $totals = $response->viewData('totals');
        $budiRow = $rows->getCollection()->firstWhere('id', $budi->id);
        $sitiRow = $rows->getCollection()->firstWhere('id', $siti->id);
        $expectedBudi = app(AttendanceRecapService::class)->recapFor($budi, 2026, 11);

        $this->assertSame(2, $rows->total());
        $this->assertSame($expectedBudi['hadir'], $budiRow['hadir']);
        $this->assertSame($expectedBudi['terlambat'], $budiRow['terlambat']);
        $this->assertSame($expectedBudi['izin'], $budiRow['izin']);
        $this->assertSame($expectedBudi['sakit'], $budiRow['sakit']);
        $this->assertSame($expectedBudi['cuti'], $budiRow['cuti']);
        $this->assertSame($expectedBudi['alfa'], $budiRow['alfa']);
        $this->assertSame($expectedBudi['total_minutes'], $budiRow['total_minutes']);
        $this->assertSame('26 jam 20 menit', $budiRow['total_formatted']);
        $this->assertSame(1580, $budiRow['total_minutes']);
        $this->assertSame(13, $budiRow['alfa']);
        $this->assertSame(480, $sitiRow['total_minutes']);
        $this->assertSame(18, $sitiRow['alfa']);

        $this->assertSame(3, $totals['hadir']);
        $this->assertSame(1, $totals['terlambat']);
        $this->assertSame(1, $totals['izin']);
        $this->assertSame(1, $totals['sakit']);
        $this->assertSame(1, $totals['cuti']);
        $this->assertSame(31, $totals['alfa']);
        $this->assertSame(2060, $totals['total_minutes']);
        $this->assertSame('34 jam 20 menit', $totals['total_formatted']);
    }

    public function test_admin_report_and_employee_recap_use_the_same_numbers(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $budi = $this->employee('Budi Santoso', '2026-10-01 00:00:00');

        $this->attendance($budi, '2026-11-02', AttendanceStatus::Hadir, '07:55:00', '17:00:00');
        $this->attendance($budi, '2026-11-03', AttendanceStatus::Terlambat, '08:15:00', '17:00:00');
        $this->attendance($budi, '2026-11-04', AttendanceStatus::Izin, null, null, 'Izin keluarga');
        $this->attendance($budi, '2026-11-05', AttendanceStatus::Sakit, null, null, 'Sakit');
        $this->attendance($budi, '2026-11-06', AttendanceStatus::Cuti, null, null, 'Cuti');

        $adminRow = $this->actingAs($admin)
            ->get(route('admin.reports.monthly', [
                'month' => 11,
                'year' => 2026,
                'employee_id' => $budi->id,
            ]))
            ->assertOk()
            ->viewData('rows')
            ->first();

        $employeeRecap = $this->actingAs($budi)
            ->get(route('employee.attendance.history', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->viewData('recap');

        foreach (['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'alfa', 'total_minutes', 'total_formatted'] as $key) {
            $this->assertSame($employeeRecap[$key], $adminRow[$key], "Rekap {$key} tidak konsisten.");
        }
    }

    public function test_monthly_report_includes_soft_deleted_employees_only_with_data_in_period(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $active = $this->employee('Karyawan Aktif');
        $deletedWithData = $this->employee('Karyawan Dihapus Ada Data');
        $deletedWithoutData = $this->employee('Karyawan Dihapus Tanpa Data');
        $deletedOtherMonth = $this->employee('Karyawan Dihapus Oktober');

        $this->attendance($deletedWithData, '2026-11-02');
        $deletedWithData->delete();

        $deletedWithoutData->delete();

        $this->attendance($deletedOtherMonth, '2026-10-05');
        $deletedOtherMonth->delete();

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.monthly', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Karyawan Aktif')
            ->assertSee('Karyawan Dihapus Ada Data')
            ->assertSee('(dihapus)')
            ->assertDontSee('Karyawan Dihapus Tanpa Data')
            ->assertDontSee('Karyawan Dihapus Oktober');

        $rows = $response->viewData('rows');
        $deletedRow = $rows->getCollection()->firstWhere('id', $deletedWithData->id);

        $this->assertSame(2, $rows->total());
        $this->assertTrue($deletedRow['is_deleted']);
        $this->assertSame(1, $deletedRow['hadir']);

        $filtered = $this->actingAs($admin)
            ->get(route('admin.reports.monthly', [
                'month' => 11,
                'year' => 2026,
                'employee_id' => $deletedWithData->id,
            ]))
            ->assertOk()
            ->assertSee('Karyawan Dihapus Ada Data')
            ->viewData('rows');

        $this->assertSame(1, $filtered->total());
        $this->assertSame($deletedWithData->id, $filtered->first()['id']);

        $csv = $this->actingAs($admin)
            ->get(route('admin.reports.monthly.export', [
                'month' => 11,
                'year' => 2026,
                'employee_id' => $deletedWithData->id,
            ]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Karyawan Dihapus Ada Data (dihapus)', $csv);
    }

    public function test_monthly_report_filters_by_month_year_and_employee(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $budi = $this->employee('Budi');
        $siti = $this->employee('Siti');

        $this->attendance($budi, '2026-11-02');
        $this->attendance($budi, '2026-10-05');
        $this->attendance($siti, '2026-11-03');

        $november = $this->actingAs($admin)
            ->get(route('admin.reports.monthly'))
            ->assertOk()
            ->viewData('rows');

        $this->assertSame(1, $november->getCollection()->firstWhere('id', $budi->id)['hadir']);
        $this->assertSame(1, $november->getCollection()->firstWhere('id', $siti->id)['hadir']);

        $october = $this->actingAs($admin)
            ->get(route('admin.reports.monthly', ['month' => 10, 'year' => 2026]))
            ->assertOk()
            ->viewData('rows');

        $this->assertSame(1, $october->getCollection()->firstWhere('id', $budi->id)['hadir']);
        $this->assertSame(0, $october->getCollection()->firstWhere('id', $siti->id)['hadir']);

        $filtered = $this->actingAs($admin)
            ->get(route('admin.reports.monthly', [
                'month' => 11,
                'year' => 2026,
                'employee_id' => $siti->id,
            ]))
            ->assertOk()
            ->viewData('rows');

        $this->assertSame(1, $filtered->total());
        $this->assertSame($siti->id, $filtered->first()['id']);

        $this->actingAs($admin)
            ->get(route('admin.reports.monthly', [
                'month' => 99,
                'year' => 99999,
                'employee_id' => 999999,
            ]))
            ->assertOk()
            ->assertViewHas('filters', fn (array $filters) => $filters['month'] === 11
                && $filters['year'] === 2026
                && $filters['employee_id'] === null);
    }

    public function test_monthly_report_totals_include_all_pages(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();

        $employees = collect(range(1, 16))->map(
            fn (int $number) => $this->employee(sprintf('Karyawan %02d', $number))
        );

        foreach ($employees as $employee) {
            $this->attendance($employee, '2026-11-02', AttendanceStatus::Hadir, '08:00:00', '16:00:00');
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.monthly'))
            ->assertOk();

        $rows = $response->viewData('rows');
        $totals = $response->viewData('totals');

        $this->assertSame(16, $rows->total());
        $this->assertSame(15, $rows->count());
        $this->assertSame(2, $rows->lastPage());
        $this->assertSame(16, $totals['hadir']);
        $this->assertSame(7680, $totals['total_minutes']);
        $this->assertSame('128 jam', $totals['total_formatted']);
        $this->assertStringContainsString('month=11', $rows->url(2));
        $this->assertStringContainsString('year=2026', $rows->url(2));
    }

    public function test_monthly_report_shows_empty_state_without_employees(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.monthly'))
            ->assertOk()
            ->assertSee('Tidak ada data rekap');

        $this->assertSame(0, $response->viewData('rows')->total());
        $this->assertSame(0, $response->viewData('totals')['total_minutes']);
        $this->assertSame('0 menit', $response->viewData('totals')['total_formatted']);
    }

    public function test_monthly_report_handles_month_without_attendance_records(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee('Karyawan Tanpa Data', '2025-01-01 00:00:00');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.monthly', ['month' => 1, 'year' => 2025]))
            ->assertOk()
            ->assertSee('Januari 2025');

        $row = $response->viewData('rows')->first();
        $totals = $response->viewData('totals');

        $this->assertSame(0, $row['hadir']);
        $this->assertSame(0, $row['terlambat']);
        $this->assertSame(0, $row['izin']);
        $this->assertSame(0, $row['sakit']);
        $this->assertSame(0, $row['cuti']);
        $this->assertSame(23, $row['alfa']);
        $this->assertSame(0, $totals['total_minutes']);
        $this->assertSame('0 menit', $totals['total_formatted']);
        $this->assertSame($employee->id, $row['id']);
    }

    public function test_monthly_report_has_navbar_link_attendance_link_and_export_button(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $employee = $this->employee('Budi');

        $this->actingAs($admin)
            ->get(route('admin.reports.monthly', [
                'month' => 10,
                'year' => 2026,
                'employee_id' => $employee->id,
            ]))
            ->assertOk()
            ->assertSee('Rekap')
            ->assertSee('Export CSV')
            ->assertSee('dari=2026-10-01', false)
            ->assertSee('sampai=2026-10-31', false)
            ->assertSee('employee_id='.$employee->id, false)
            ->assertSee('month=10', false)
            ->assertSee('year=2026', false);
    }

    public function test_csv_export_uses_bom_semicolon_active_filters_and_total_row(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $budi = $this->employee('Budi Santoso', '2025-01-01 00:00:00', [
            'nip' => 'KRY-001',
            'jabatan' => 'Staff',
        ]);
        $siti = $this->employee('Siti Aminah');

        $this->attendance($budi, '2026-11-02', AttendanceStatus::Hadir, '07:55:00', '17:00:00');
        $this->attendance($budi, '2026-11-03', AttendanceStatus::Izin, null, null, 'Izin');
        $this->attendance($siti, '2026-11-02');

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly.export', [
            'month' => 11,
            'year' => 2026,
            'employee_id' => $budi->id,
        ]));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertDownload('rekap-absensi-2026-11.csv');

        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString(
            'Nama;NIP;Jabatan;Hadir;Terlambat;Izin;Sakit;Cuti;Alfa;"Total Jam Kerja";"Total Jam Kerja (menit)"',
            $content,
        );
        $this->assertStringContainsString(
            '"Budi Santoso";KRY-001;Staff;1;0;1;0;0;17;"9 jam 5 menit";545',
            $content,
        );
        $this->assertStringContainsString(
            'Total;;;1;0;1;0;0;17;"9 jam 5 menit";545',
            $content,
        );
        $this->assertStringNotContainsString('Siti Aminah', $content);
    }

    public function test_csv_export_sanitizes_formula_injection(): void
    {
        $this->at('2026-11-27 10:00:00');
        $admin = $this->admin();
        $formula = $this->employee('=SUM(A1:A2)', '2025-01-01 00:00:00', [
            'nip' => '+KRY-001',
            'jabatan' => '@Staff',
        ]);
        $minus = $this->employee('-Budi');

        $this->attendance($formula, '2026-11-02');
        $this->attendance($minus, '2026-11-02');

        $content = $this->actingAs($admin)
            ->get(route('admin.reports.monthly.export', ['month' => 11, 'year' => 2026]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("'=SUM(A1:A2);'+KRY-001;'@Staff;", $content);
        $this->assertStringContainsString("'-Budi;", $content);
    }

    public function test_employee_cannot_access_monthly_report_or_export(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get(route('admin.reports.monthly'))
            ->assertForbidden();

        $this->actingAs($employee)
            ->get(route('admin.reports.monthly.export'))
            ->assertForbidden();
    }
}
