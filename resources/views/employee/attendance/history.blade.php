<x-app-layout title="Riwayat Absensi">
    <x-slot name="header">
        <div>
            <h1 class="h4 mb-0">Riwayat Absensi</h1>
            <p class="text-muted small mb-0">Lihat riwayat dan rekap absensi Anda per bulan.</p>
        </div>
    </x-slot>

    @php
        $statusCards = [
            ['label' => 'Hadir', 'value' => $recap['hadir'], 'border' => 'border-success'],
            ['label' => 'Terlambat', 'value' => $recap['terlambat'], 'border' => 'border-warning'],
            ['label' => 'Izin', 'value' => $recap['izin'], 'border' => 'border-info'],
            ['label' => 'Sakit', 'value' => $recap['sakit'], 'border' => 'border-danger'],
            ['label' => 'Cuti', 'value' => $recap['cuti'], 'border' => 'border-secondary'],
            ['label' => 'Alfa', 'value' => $recap['alfa'], 'border' => 'border-dark'],
        ];
    @endphp

    <div class="card mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('employee.attendance.history') }}" class="row g-3 align-items-end">
                <div class="col-6 col-md-3">
                    <label for="month" class="form-label small fw-semibold">Bulan</label>
                    <select name="month" id="month" class="form-select">
                        @foreach ($months as $monthValue => $monthLabel)
                            <option value="{{ $monthValue }}" @selected($month === $monthValue)>{{ $monthLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label for="year" class="form-label small fw-semibold">Tahun</label>
                    <select name="year" id="year" class="form-select">
                        @foreach ($years as $yearOption)
                            <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                    <a href="{{ route('employee.attendance.history') }}" class="btn btn-outline-secondary">Bulan Ini</a>
                </div>

                <div class="col-12 col-md text-md-end text-muted small">
                    Periode: <span class="fw-semibold">{{ $periodLabel }}</span>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ($statusCards as $card)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card h-100 border-start border-4 {{ $card['border'] }}">
                    <div class="card-body">
                        <div class="text-muted small">{{ $card['label'] }}</div>
                        <div class="fs-3 fw-semibold">{{ $card['value'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-muted small mb-4">
        Alfa dihitung dari hari kerja Senin-Jumat yang sudah lewat pada periode ini dan tidak memiliki catatan absensi.
        Hari ini, hari yang belum terjadi, dan hari sebelum karyawan terdaftar tidak dihitung.
    </p>

    <div class="card mb-4 border-start border-4 border-primary">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="text-muted small">Total Jam Kerja</div>
                <div class="fs-4 fw-semibold">{{ $recap['total_formatted'] }}</div>
            </div>
            <div class="text-muted small text-md-end">
                Dihitung dari catatan yang memiliki jam masuk dan jam keluar.
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 mb-0">Daftar Absensi</h2>
                <span class="text-muted small">{{ $attendances->total() }} catatan</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Jam Masuk</th>
                            <th scope="col">Jam Keluar</th>
                            <th scope="col">Durasi Kerja</th>
                            <th scope="col">Status</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attendances as $attendance)
                            <tr>
                                <td class="fw-semibold">
                                    {{ $attendance->tanggal->translatedFormat('l, d M Y') }}
                                </td>
                                <td>{{ $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : '-' }}</td>
                                <td>{{ $attendance->jam_keluar ? substr($attendance->jam_keluar, 0, 5) : '-' }}</td>
                                <td>{{ $durations[$attendance->id] ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $attendance->status->badgeClass() }}">
                                        {{ $attendance->status->label() }}
                                    </span>
                                </td>
                                <td class="text-break">{{ $attendance->keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty-state
                                        title="Tidak ada data absensi"
                                        description="Belum ada absensi pada periode {{ $periodLabel }}."
                                    >
                                        <a href="{{ route('employee.dashboard') }}" class="btn btn-sm btn-outline-primary">
                                            Kembali ke Dashboard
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
</x-app-layout>
