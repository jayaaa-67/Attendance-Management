<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Exceptions\AttendanceConflictException;
use App\Exceptions\AttendanceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttendanceIndexRequest;
use App\Http\Requests\Admin\StoreAttendanceRequest;
use App\Http\Requests\Admin\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AdminAttendanceService;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private AttendanceService $attendanceService,
        private AdminAttendanceService $adminAttendanceService,
    ) {}

    public function index(AttendanceIndexRequest $request): View
    {
        $filters = $request->validated();

        $query = Attendance::query()
            ->select('attendances.*')
            ->with('user')
            ->leftJoin('users', 'users.id', '=', 'attendances.user_id');

        if ($filters['tanggal'] !== null) {
            $query->whereDate('attendances.tanggal', $filters['tanggal']);
        } else {
            $query->whereDate('attendances.tanggal', '>=', $filters['dari'])
                ->whereDate('attendances.tanggal', '<=', $filters['sampai']);
        }

        if ($filters['employee_id'] !== null) {
            $query->where('attendances.user_id', $filters['employee_id']);
        }

        if ($filters['status'] !== null) {
            $query->where('attendances.status', $filters['status']);
        }

        $attendances = $query
            ->orderByDesc('attendances.tanggal')
            ->orderBy('users.name')
            ->paginate(15)
            ->withQueryString();

        $durations = $attendances->getCollection()->mapWithKeys(
            fn (Attendance $attendance) => [
                $attendance->id => $this->attendanceService->formattedDuration($attendance),
            ]
        );

        $employees = User::withTrashed()
            ->where('role', Role::Karyawan->value)
            ->orderBy('name')
            ->get();

        return view('admin.attendances.index', [
            'attendances' => $attendances,
            'durations' => $durations,
            'employees' => $employees,
            'statuses' => AttendanceStatus::cases(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $employees = User::query()
            ->where('role', Role::Karyawan->value)
            ->orderBy('name')
            ->get();

        return view('admin.attendances.create', [
            'employees' => $employees,
            'statuses' => collect([
                AttendanceStatus::Izin,
                AttendanceStatus::Sakit,
                AttendanceStatus::Cuti,
            ]),
        ]);
    }

    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $employee = User::query()->whereKey($data['employee_id'])->firstOrFail();
        $status = AttendanceStatus::from($data['status']);
        $timezone = config('app.timezone');

        $startDate = Carbon::createFromFormat('Y-m-d', $data['tanggal_mulai'], $timezone)->startOfDay();
        $endDate = filled($data['tanggal_selesai'] ?? null)
            ? Carbon::createFromFormat('Y-m-d', $data['tanggal_selesai'], $timezone)->startOfDay()
            : null;

        try {
            $dates = $this->adminAttendanceService->createLeave(
                $employee,
                $status,
                $startDate,
                $endDate,
                $data['keterangan'],
            );
        } catch (AttendanceConflictException|AttendanceException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        $count = count($dates);

        return redirect()
            ->route('admin.attendances.index', $this->indexFilters($startDate, $endDate, $employee->id))
            ->with('success', "Absensi {$status->label()} berhasil ditambahkan untuk {$count} hari.");
    }

    public function edit(Attendance $attendance): View
    {
        return view('admin.attendances.edit', [
            'attendance' => $attendance->load('user'),
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function update(UpdateAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        try {
            $this->adminAttendanceService->update($attendance, $request->validated());
        } catch (AttendanceException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.attendances.index', [
                'tanggal' => $attendance->tanggal->toDateString(),
                'employee_id' => $attendance->user_id,
            ])
            ->with('success', 'Absensi berhasil diperbarui.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $attendance->delete();

        return back()->with('success', 'Absensi berhasil dihapus.');
    }

    /**
     * @return array<string, int|string>
     */
    private function indexFilters(Carbon $startDate, ?Carbon $endDate, int $employeeId): array
    {
        if ($endDate === null || $startDate->isSameDay($endDate)) {
            return [
                'tanggal' => $startDate->toDateString(),
                'employee_id' => $employeeId,
            ];
        }

        return [
            'dari' => $startDate->toDateString(),
            'sampai' => $endDate->toDateString(),
            'employee_id' => $employeeId,
        ];
    }
}
