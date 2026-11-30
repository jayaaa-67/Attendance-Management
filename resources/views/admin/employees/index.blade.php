<x-app-layout title="Karyawan">
    <x-slot name="header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0">Karyawan</h1>
                <p class="text-muted small mb-0">Kelola data karyawan yang terdaftar di aplikasi.</p>
            </div>
            <a href="{{ route('admin.employees.create') }}" class="btn btn-primary">
                Tambah Karyawan
            </a>
        </div>
    </x-slot>

    <div class="card">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.employees.index') }}" class="row g-2 align-items-center mb-4">
                <div class="col-12 col-md-5 col-lg-4">
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        class="form-control"
                        placeholder="Cari nama, email, atau NIP"
                        aria-label="Cari karyawan"
                    >
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-outline-primary">Cari</button>
                    @if ($search !== '')
                        <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </div>
                <div class="col text-md-end text-muted small">
                    Total: {{ $employees->total() }} karyawan
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Email</th>
                            <th scope="col">NIP</th>
                            <th scope="col">Jabatan</th>
                            <th scope="col">No. HP</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $employee)
                            <tr>
                                <td class="fw-semibold text-break">{{ $employee->name }}</td>
                                <td class="text-break">{{ $employee->email }}</td>
                                <td>{{ $employee->nip ?: '-' }}</td>
                                <td>{{ $employee->jabatan ?: '-' }}</td>
                                <td>{{ $employee->no_hp ?: '-' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <a href="{{ route('admin.employees.edit', $employee) }}" class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-warning"
                                            data-bs-toggle="modal"
                                            data-bs-target="#resetPasswordModal{{ $employee->id }}"
                                        >
                                            Reset Kata Sandi
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteEmployeeModal{{ $employee->id }}"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty-state
                                        :title="$search !== '' ? 'Karyawan tidak ditemukan' : 'Belum ada data karyawan'"
                                        :description="$search !== '' ? 'Coba kata kunci lain atau reset pencarian.' : 'Tambahkan karyawan pertama untuk mulai mengelola absensi.'"
                                    >
                                        @if ($search !== '')
                                            <a href="{{ route('admin.employees.index') }}" class="btn btn-sm btn-outline-secondary">
                                                Reset Pencarian
                                            </a>
                                        @else
                                            <a href="{{ route('admin.employees.create') }}" class="btn btn-sm btn-primary">
                                                Tambah Karyawan
                                            </a>
                                        @endif
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($employees->hasPages())
                <div class="mt-4 overflow-auto">
                    {{ $employees->links() }}
                </div>
            @endif
        </div>
    </div>

    @foreach ($employees as $employee)
        <div class="modal fade" id="resetPasswordModal{{ $employee->id }}" tabindex="-1" aria-labelledby="resetPasswordModalLabel{{ $employee->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.employees.reset-password', $employee) }}">
                        @csrf
                        @method('patch')

                        <div class="modal-header">
                            <h2 class="modal-title h5" id="resetPasswordModalLabel{{ $employee->id }}">Reset Kata Sandi</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            <p class="small text-muted">
                                Buat password baru untuk <strong>{{ $employee->name }}</strong>.
                            </p>

                            @if (session('reset_password_employee_id') == $employee->id && $errors->any())
                                <x-alert type="danger" :dismissible="false" class="py-2 px-3 small">
                                    <ul class="mb-0 ps-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </x-alert>
                            @endif

                            <div class="mb-3">
                                <label for="reset_password_{{ $employee->id }}" class="form-label fw-semibold">Kata Sandi Baru</label>
                                <input
                                    id="reset_password_{{ $employee->id }}"
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                >
                            </div>

                            <div>
                                <label for="reset_password_confirmation_{{ $employee->id }}" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
                                <input
                                    id="reset_password_confirmation_{{ $employee->id }}"
                                    type="password"
                                    name="password_confirmation"
                                    class="form-control"
                                    required
                                    minlength="8"
                                    autocomplete="new-password"
                                >
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-warning">Reset Kata Sandi</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="deleteEmployeeModal{{ $employee->id }}" tabindex="-1" aria-labelledby="deleteEmployeeModalLabel{{ $employee->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}">
                        @csrf
                        @method('delete')

                        <div class="modal-header">
                            <h2 class="modal-title h5" id="deleteEmployeeModalLabel{{ $employee->id }}">Hapus Karyawan</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            <p class="mb-1">
                                Yakin ingin menghapus <strong>{{ $employee->name }}</strong>?
                            </p>
                            <p class="small text-muted mb-0">
                                Karyawan tidak akan bisa login lagi. Riwayat absensi tetap tersimpan.
                            </p>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @if (session('reset_password_employee_id'))
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const modal = document.getElementById('resetPasswordModal{{ session('reset_password_employee_id') }}');

                    if (modal) {
                        new bootstrap.Modal(modal).show();
                    }
                });
            </script>
        @endpush
    @endif
</x-app-layout>
