<x-app-layout title="Tambah Izin/Sakit/Cuti">
    <x-slot name="header">
        <div>
            <h1 class="h4 mb-0">Tambah Izin/Sakit/Cuti</h1>
            <p class="text-muted small mb-0">Input absensi non-hadir secara manual untuk satu hari atau rentang hari kerja.</p>
        </div>
    </x-slot>

    @if ($errors->any())
        <x-alert type="danger" class="mb-4">
            <p class="fw-semibold mb-1">Terjadi kesalahan:</p>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="card">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.attendances.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="employee_id" class="form-label fw-semibold">Karyawan</label>
                        <select name="employee_id" id="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                            <option value="">Pilih karyawan</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected((int) old('employee_id') === $employee->id)>
                                    {{ $employee->name }}{{ $employee->nip ? ' - '.$employee->nip : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('employee_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label fw-semibold">Status</label>
                        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', 'izin') === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal_mulai" class="form-label fw-semibold">Tanggal Mulai</label>
                        <input
                            type="date"
                            name="tanggal_mulai"
                            id="tanggal_mulai"
                            value="{{ old('tanggal_mulai', now()->toDateString()) }}"
                            class="form-control @error('tanggal_mulai') is-invalid @enderror"
                            required
                        >
                        @error('tanggal_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal_selesai" class="form-label fw-semibold">Tanggal Selesai <span class="text-muted fw-normal">(opsional)</span></label>
                        <input
                            type="date"
                            name="tanggal_selesai"
                            id="tanggal_selesai"
                            value="{{ old('tanggal_selesai') }}"
                            class="form-control @error('tanggal_selesai') is-invalid @enderror"
                        >
                        @error('tanggal_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="keterangan" class="form-label fw-semibold">Keterangan</label>
                        <textarea
                            name="keterangan"
                            id="keterangan"
                            rows="3"
                            maxlength="1000"
                            class="form-control @error('keterangan') is-invalid @enderror"
                            required
                        >{{ old('keterangan') }}</textarea>
                        @error('keterangan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="alert alert-light border mt-4 mb-0 small text-muted">
                    <div>Kosongkan <strong>Tanggal Selesai</strong> untuk input satu hari.</div>
                    <div class="mt-1">Jika rentang diisi, sistem membuat satu catatan per hari kerja Senin-Jumat.</div>
                    <div class="mt-1">Jika salah satu tanggal sudah memiliki absensi, seluruh input dibatalkan.</div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Simpan Absensi</button>
                    <a href="{{ route('admin.attendances.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
