<x-app-layout title="Koreksi Absensi">
    <x-slot name="header">
        <div>
            <h1 class="h4 mb-0">Koreksi Absensi</h1>
            <p class="text-muted small mb-0">Ubah jam, status, atau keterangan absensi. Tanggal dan karyawan tidak dapat diubah.</p>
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
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="text-muted small">Karyawan</div>
                    <div class="fw-semibold">
                        {{ $attendance->user?->name ?? '-' }}
                        @if ($attendance->user?->trashed())
                            <span class="badge text-bg-secondary ms-1">(dihapus)</span>
                        @endif
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">NIP</div>
                    <div class="fw-semibold">{{ $attendance->user?->nip ?: '-' }}</div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Tanggal</div>
                    <div class="fw-semibold">{{ $attendance->tanggal->translatedFormat('l, d M Y') }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.attendances.update', $attendance) }}">
                @csrf
                @method('put')

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="jam_masuk" class="form-label fw-semibold">Jam Masuk</label>
                        <input
                            type="time"
                            name="jam_masuk"
                            id="jam_masuk"
                            value="{{ old('jam_masuk', $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : '') }}"
                            class="form-control @error('jam_masuk') is-invalid @enderror"
                        >
                        @error('jam_masuk')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="jam_keluar" class="form-label fw-semibold">Jam Keluar</label>
                        <input
                            type="time"
                            name="jam_keluar"
                            id="jam_keluar"
                            value="{{ old('jam_keluar', $attendance->jam_keluar ? substr($attendance->jam_keluar, 0, 5) : '') }}"
                            class="form-control @error('jam_keluar') is-invalid @enderror"
                        >
                        @error('jam_keluar')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="status" class="form-label fw-semibold">Status</label>
                        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $attendance->status->value) === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')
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
                        >{{ old('keterangan', $attendance->keterangan) }}</textarea>
                        @error('keterangan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="alert alert-light border mt-4 mb-0 small text-muted">
                    <div>Status <strong>Hadir</strong> atau <strong>Terlambat</strong> dihitung otomatis dari jam masuk dengan batas pukul 08:00.</div>
                    <div class="mt-1">Status izin, sakit, dan cuti tidak boleh memiliki jam masuk atau jam keluar.</div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    <a href="{{ route('admin.attendances.index', ['tanggal' => $attendance->tanggal->toDateString(), 'employee_id' => $attendance->user_id]) }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const status = document.getElementById('status');
                const checkIn = document.getElementById('jam_masuk');
                const checkOut = document.getElementById('jam_keluar');
                const leaveStatuses = ['izin', 'sakit', 'cuti'];

                function syncTimeFields() {
                    const isLeave = leaveStatuses.includes(status.value);

                    checkIn.disabled = isLeave;
                    checkOut.disabled = isLeave;
                    checkIn.required = !isLeave;

                    if (isLeave) {
                        checkIn.value = '';
                        checkOut.value = '';
                    }
                }

                status.addEventListener('change', syncTimeFields);
                syncTimeFields();
            });
        </script>
    @endpush
</x-app-layout>
