<x-app-layout>
    <x-slot name="header">
        <h1 class="h4 mb-0">Dashboard Karyawan</h1>
    </x-slot>

    @php
        $canCheckIn = $attendance === null;
        $canCheckOut = $attendance !== null
            && $attendance->status->isPresent()
            && $attendance->jam_masuk !== null
            && $attendance->jam_keluar === null;

        $statusClass = match ($attendance?->status?->value) {
            'hadir' => 'text-bg-success',
            'terlambat' => 'text-bg-warning',
            'izin' => 'text-bg-info',
            'sakit' => 'text-bg-danger',
            'cuti' => 'text-bg-secondary',
            default => 'text-bg-light border text-dark',
        };

        $todayState = match (true) {
            $attendance === null => 'Belum check-in',
            $attendance->status->isLeave() => $attendance->status->label(),
            $attendance->jam_keluar !== null => 'Sudah check-out',
            default => 'Sudah check-in',
        };
    @endphp

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <p class="text-muted mb-1">Halo, {{ Auth::user()->name }}</p>
                            <h2 class="h4 mb-0">Absensi Hari Ini</h2>
                        </div>
                        <span class="badge {{ $statusClass }} fs-6">{{ $todayState }}</span>
                    </div>

                    <hr class="my-4">

                    <div class="row g-3">
                        <div class="col-sm-4">
                            <div class="text-muted small">Tanggal</div>
                            <div class="fw-semibold">{{ now()->translatedFormat('l, d F Y') }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted small">Jam sekarang</div>
                            <div class="fw-semibold" id="live-clock">{{ now()->format('H:i:s') }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="text-muted small">Zona waktu</div>
                            <div class="fw-semibold">Asia/Jakarta</div>
                        </div>
                    </div>

                    <hr class="my-4">

                    @if ($attendance === null)
                        <p class="text-muted mb-0">
                            Anda belum melakukan check-in hari ini. Silakan gunakan tombol check-in di samping.
                        </p>
                    @else
                        <div class="row g-3">
                            <div class="col-sm-4">
                                <div class="text-muted small">Jam masuk</div>
                                <div class="fw-semibold">
                                    {{ $attendance->jam_masuk ? substr($attendance->jam_masuk, 0, 5) : '-' }}
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-muted small">Jam keluar</div>
                                <div class="fw-semibold">
                                    {{ $attendance->jam_keluar ? substr($attendance->jam_keluar, 0, 5) : '-' }}
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="text-muted small">Durasi kerja</div>
                                <div class="fw-semibold">{{ $duration ?? '-' }}</div>
                            </div>
                        </div>

                        @if ($attendance->keterangan)
                            <div class="alert alert-light border mt-4 mb-0">
                                <span class="fw-semibold">Keterangan:</span> {{ $attendance->keterangan }}
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Aksi Absensi</h2>

                    <div class="d-grid gap-3">
                        <form method="POST" action="{{ route('employee.attendance.checkin') }}" class="js-attendance-form">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg w-100" id="check-in-button" @disabled(! $canCheckIn)>
                                Check-in Sekarang
                            </button>
                        </form>

                        <form method="POST" action="{{ route('employee.attendance.checkout') }}" class="js-attendance-form">
                            @csrf
                            <button type="submit" class="btn btn-success btn-lg w-100" id="check-out-button" @disabled(! $canCheckOut)>
                                Check-out Sekarang
                            </button>
                        </form>
                    </div>

                    <div class="alert alert-light border mt-4 mb-0 small text-muted">
                        <div>Check-in setelah pukul 08:00 tercatat sebagai <strong>Terlambat</strong>.</div>
                        <div class="mt-1">Satu karyawan hanya dapat memiliki satu absensi per hari.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const clock = document.getElementById('live-clock');

                function updateClock() {
                    if (!clock) {
                        return;
                    }

                    clock.textContent = new Intl.DateTimeFormat('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                    }).format(new Date());
                }

                updateClock();
                setInterval(updateClock, 1000);

                document.querySelectorAll('.js-attendance-form').forEach(function (form) {
                    form.addEventListener('submit', function () {
                        const button = form.querySelector('button[type="submit"]');

                        if (button) {
                            button.disabled = true;
                            button.textContent = 'Memproses...';
                        }
                    });
                });
            });
        </script>
    @endpush
</x-app-layout>
