<x-app-layout title="Kehadiran">
    <x-slot name="header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0">Kehadiran</h1>
                <p class="text-muted small mb-0">Lihat dan koreksi data kehadiran seluruh karyawan.</p>
            </div>
            <a href="{{ route('admin.attendances.create') }}" class="btn btn-primary">
                Tambah Izin/Sakit/Cuti
            </a>
        </div>
    </x-slot>

    <div class="card mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.attendances.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-xl-2">
                    <label for="tanggal" class="form-label small fw-semibold">Tanggal</label>
                    <input
                        type="date"
                        name="tanggal"
                        id="tanggal"
                        value="{{ $filters['tanggal'] }}"
                        class="form-control"
                    >
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="dari" class="form-label small fw-semibold">Dari</label>
                    <input
                        type="date"
                        name="dari"
                        id="dari"
                        value="{{ $filters['dari'] }}"
                        class="form-control"
                    >
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="sampai" class="form-label small fw-semibold">Sampai</label>
                    <input
                        type="date"
                        name="sampai"
                        id="sampai"
                        value="{{ $filters['sampai'] }}"
                        class="form-control"
                    >
                </div>

                <div class="col-12 col-md-6 col-xl-2">
                    <label for="employee_id" class="form-label small fw-semibold">Karyawan</label>
                    <select name="employee_id" id="employee_id" class="form-select">
                        <option value="">Semua karyawan</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected($filters['employee_id'] === $employee->id)>
                                {{ $employee->name }}{{ $employee->trashed() ? ' (dihapus)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-6 col-xl-2">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected($filters['status'] === $statusOption->value)>
                                {{ $statusOption->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-xl-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('admin.attendances.index') }}" class="btn btn-outline-secondary">Hari Ini</a>
                </div>
            </form>

            <p class="text-muted small mb-0 mt-3">
                Isi <strong>Tanggal</strong> untuk satu hari, atau isi <strong>Dari/Sampai</strong> untuk rentang tanggal.
                Jika tanggal dan rentang diisi bersamaan, filter tanggal tunggal yang dipakai.
            </p>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 mb-0">Daftar Kehadiran</h2>
                <span class="text-muted small">{{ $attendances->total() }} catatan</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Karyawan</th>
                            <th scope="col">NIP</th>
                            <th scope="col">Jam Masuk</th>
                            <th scope="col">Jam Keluar</th>
                            <th scope="col">Durasi</th>
                            <th scope="col">Status</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attendances as $attendance)
                            <tr>
                                <td class="fw-semibold">{{ $attendance->tanggal->translatedFormat('d M Y') }}</td>
                                <td class="text-break">
                                    {{ $attendance->user?->name ?? '-' }}
                                    @if ($attendance->user?->trashed())
                                        <span class="badge text-bg-secondary ms-1">(dihapus)</span>
                                    @endif
                                </td>
                                <td>{{ $attendance->user?->nip ?: '-' }}</td>
                                <td>{{ $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : '-' }}</td>
                                <td>{{ $attendance->jam_keluar ? substr($attendance->jam_keluar, 0, 5) : '-' }}</td>
                                <td>{{ $durations[$attendance->id] ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $attendance->status->badgeClass() }}">
                                        {{ $attendance->status->label() }}
                                    </span>
                                </td>
                                <td class="text-break">{{ $attendance->keterangan ?: '-' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <a href="{{ route('admin.attendances.edit', $attendance) }}" class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteAttendanceModal{{ $attendance->id }}"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <x-empty-state
                                        title="Tidak ada data kehadiran"
                                        description="Tidak ada absensi yang sesuai dengan filter yang dipilih."
                                    >
                                        <a href="{{ route('admin.attendances.create') }}" class="btn btn-sm btn-primary">
                                            Tambah Izin/Sakit/Cuti
                                        </a>
                                        <a href="{{ route('admin.attendances.index') }}" class="btn btn-sm btn-outline-secondary">
                                            Reset Filter
                                        </a>
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($attendances->hasPages())
                <div class="mt-4 overflow-auto">
                    {{ $attendances->links() }}
                </div>
            @endif
        </div>
    </div>

    @foreach ($attendances as $attendance)
        <div class="modal fade" id="deleteAttendanceModal{{ $attendance->id }}" tabindex="-1" aria-labelledby="deleteAttendanceModalLabel{{ $attendance->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.attendances.destroy', $attendance) }}">
                        @csrf
                        @method('delete')

                        <div class="modal-header">
                            <h2 class="modal-title h5" id="deleteAttendanceModalLabel{{ $attendance->id }}">Hapus Absensi</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            <p class="mb-1">
                                Yakin ingin menghapus absensi <strong>{{ $attendance->user?->name ?? '-' }}</strong>
                                pada <strong>{{ $attendance->tanggal->translatedFormat('d M Y') }}</strong>?
                            </p>
                            <p class="small text-muted mb-0">Tindakan ini tidak dapat dibatalkan.</p>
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
</x-app-layout>
