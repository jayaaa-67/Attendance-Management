<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetEmployeePasswordRequest;
use App\Http\Requests\Admin\StoreEmployeeRequest;
use App\Http\Requests\Admin\UpdateEmployeeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $employees = User::query()
            ->where('role', Role::Karyawan->value)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.employees.index', [
            'employees' => $employees,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.employees.create');
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        User::create([
            ...$request->validated(),
            'role' => Role::Karyawan,
        ]);

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(User $employee): View
    {
        $this->ensureIsEmployee($employee);

        return view('admin.employees.edit', [
            'employee' => $employee,
        ]);
    }

    public function update(UpdateEmployeeRequest $request, User $employee): RedirectResponse
    {
        $this->ensureIsEmployee($employee);

        $employee->update($request->validated());

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(User $employee): RedirectResponse
    {
        $this->ensureIsEmployee($employee);

        $employee->delete();

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Karyawan berhasil dihapus.');
    }

    public function resetPassword(ResetEmployeePasswordRequest $request, User $employee): RedirectResponse
    {
        $this->ensureIsEmployee($employee);

        $employee->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Password karyawan berhasil direset.');
    }

    private function ensureIsEmployee(User $employee): void
    {
        abort_unless($employee->isKaryawan(), 403);
    }
}
