<x-app-layout title="Dashboard Admin">
    <x-slot name="header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0">Dashboard Admin</h1>
                <p class="text-muted small mb-0">
                    {{ $date->translatedFormat('l, d F Y') }} &middot; Zona waktu Asia/Jakarta
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted small d-none d-sm-inline">
                    Diperbarui {{ now()->format('H:i:s') }} WIB
                </span>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-primary">Segarkan</a>
            </div>
        </div>
    </x-slot>

    @php
        $cards = [
            [
                'label' => 'Total Karyawan Aktif',
                'value' => $summary['total'],
                'text' => 'text-primary',
                'hint' => 'Peran karyawan, belum dihapus',
            ],
            [
                'label' => 'Hadir',
                'value' => $summary['hadir'],
                'text' => 'text-success',
                'hint' => 'Check-in tepat waktu',
            ],
            [
                'label' => 'Terlambat',
                'value' => $summary['terlambat'],
                'text' => 'text-warning-emphasis',
                'hint' => 'Check-in setelah 08:00',
            ],
            [
                'label' => 'Belum Check-in',
                'value' => $summary['belum_check_in'],
                'text' => 'text-secondary',
                'hint' => 'Belum ada catatan hari ini',
            ],
            [
                'label' => 'Izin',
                'value' => $summary['izin'],
                'text' => 'text-info-emphasis',
                'hint' => 'Izin tercatat hari ini',
            ],
            [
                'label' => 'Sakit',
                'value' => $summary['sakit'],
                'text' => 'text-danger',
                'hint' => 'Sakit tercatat hari ini',
            ],
            [
                'label' => 'Cuti',
                'value' => $summary['cuti'],
                'text' => 'text-secondary',
                'hint' => 'Cuti tercatat hari ini',
            ],
        ];
    @endphp

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3">
        @foreach ($cards as $card)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small fw-semibold">{{ $card['label'] }}</div>
                        <div class="display-6 fw-semibold lh-1 mt-3 {{ $card['text'] }}">
                            {{ $card['value'] }}
                        </div>
                        <div class="text-muted small mt-2">{{ $card['hint'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-muted small mt-3 mb-4">
        {{ $summary['tercatat'] }} karyawan sudah memiliki catatan hari ini +
        {{ $summary['belum_check_in'] }} belum check-in =
        {{ $summary['total'] }} karyawan aktif.
    </p>

    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-0">Kehadiran Hari Ini</h2>
                    <p class="text-muted small mb-0">
                        Semua karyawan aktif. Terlambat dan belum check-in ditampilkan lebih dulu.
                    </p>
                </div>
                <a
                    href="{{ route('admin.attendances.index', ['tanggal' => $date->toDateString()]) }}"
                    class="btn btn-sm btn-outline-primary"
                >
                    Lihat semua kehadiran
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">NIP</th>
                            <th scope="col">Jam Masuk</th>
                            <th scope="col">Jam Keluar</th>
                            <th scope="col">Status</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attendances as $row)
                            @php
                                $status = $row->status
                                    ? \App\Enums\AttendanceStatus::tryFrom($row->status)
                                    : null;
                            @endphp

                            <tr>
                                <td class="fw-semibold text-break">{{ $row->name }}</td>
                                <td>{{ $row->nip ?: '-' }}</td>
                                <td>{{ $row->jam_masuk ? substr($row->jam_masuk, 0, 5) : '-' }}</td>
                                <td>{{ $row->jam_keluar ? substr($row->jam_keluar, 0, 5) : '-' }}</td>
                                <td>
                                    <span class="badge {{ $status?->badgeClass() ?? 'text-bg-secondary' }}">
                                        {{ $status?->label() ?? 'Belum check-in' }}
                                    </span>
                                </td>
                                <td class="text-break">{{ $row->keterangan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-empty-state
                                        title="Belum ada karyawan aktif"
                                        description="Tambahkan karyawan terlebih dahulu untuk melihat kehadiran."
                                    >
                                        <a href="{{ route('admin.employees.create') }}" class="btn btn-sm btn-primary">
                                            Tambah Karyawan
                                        </a>
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <span class="text-muted small">
                    Menampilkan {{ $attendances->firstItem() ?? 0 }}&ndash;{{ $attendances->lastItem() ?? 0 }}
                    dari {{ $attendances->total() }} karyawan
                </span>

                @if ($attendances->hasPages())
                    <div class="overflow-auto">
                        {{ $attendances->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            window.setTimeout(function () {
                window.location.reload();
            }, 60000);
        </script>
    @endpush
</x-app-layout>
