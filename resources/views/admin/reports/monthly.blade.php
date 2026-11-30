<x-app-layout title="Rekap Bulanan">
    <x-slot name="header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h4 mb-0">Rekap Bulanan</h1>
                <p class="text-muted small mb-0">
                    Rekap kehadiran seluruh karyawan untuk periode {{ $periodLabel }}.
                </p>
            </div>
            <a
                href="{{ route('admin.reports.monthly.export', array_filter([
                    'month' => $filters['month'],
                    'year' => $filters['year'],
                    'employee_id' => $filters['employee_id'],
                ], fn ($value) => $value !== null && $value !== '')) }}"
                class="btn btn-success"
                title="Ekspor rekap bulanan ke CSV"
            >
                Export CSV
            </a>
        </div>
    </x-slot>

    <div class="card mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('admin.reports.monthly') }}" class="row g-3 align-items-end">
                <div class="col-6 col-md-2">
                    <label for="month" class="form-label small fw-semibold">Bulan</label>
                    <select name="month" id="month" class="form-select">
                        @foreach ($months as $monthValue => $monthLabel)
                            <option value="{{ $monthValue }}" @selected((int) $filters['month'] === $monthValue)>
                                {{ $monthLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label for="year" class="form-label small fw-semibold">Tahun</label>
                    <select name="year" id="year" class="form-select">
                        @foreach ($years as $yearOption)
                            <option value="{{ $yearOption }}" @selected((int) $filters['year'] === $yearOption)>
                                {{ $yearOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4">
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

                <div class="col-12 col-md-auto">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                    <a href="{{ route('admin.reports.monthly') }}" class="btn btn-outline-secondary">Bulan Ini</a>
                </div>

                <div class="col-12 col-md text-md-end text-muted small">
                    Periode: <span class="fw-semibold">{{ $periodLabel }}</span>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-0">Rekap Karyawan</h2>
                    <p class="text-muted small mb-0">
                        Alfa dihitung dari hari kerja Senin-Jumat yang sudah lewat tanpa catatan, sejak tanggal karyawan terdaftar.
                    </p>
                </div>
                <span class="text-muted small">
                    Menampilkan {{ $rows->firstItem() ?? 0 }}&ndash;{{ $rows->lastItem() ?? 0 }}
                    dari {{ $rows->total() }} karyawan
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">NIP</th>
                            <th scope="col">Jabatan</th>
                            <th scope="col" class="text-center">Hadir</th>
                            <th scope="col" class="text-center">Terlambat</th>
                            <th scope="col" class="text-center">Izin</th>
                            <th scope="col" class="text-center">Sakit</th>
                            <th scope="col" class="text-center">Cuti</th>
                            <th scope="col" class="text-center">Alfa</th>
                            <th scope="col" class="text-end">Total Jam Kerja</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="text-break">
                                    <a
                                        href="{{ route('admin.attendances.index', [
                                            'dari' => $periodStart->toDateString(),
                                            'sampai' => $periodEnd->toDateString(),
                                            'employee_id' => $row['id'],
                                        ]) }}"
                                        class="text-decoration-none fw-semibold"
                                    >
                                        {{ $row['name'] }}
                                    </a>
                                    @if ($row['is_deleted'])
                                        <span class="badge text-bg-secondary ms-1">(dihapus)</span>
                                    @endif
                                </td>
                                <td>{{ $row['nip'] ?: '-' }}</td>
                                <td>{{ $row['jabatan'] ?: '-' }}</td>
                                <td class="text-center">{{ $row['hadir'] }}</td>
                                <td class="text-center">{{ $row['terlambat'] }}</td>
                                <td class="text-center">{{ $row['izin'] }}</td>
                                <td class="text-center">{{ $row['sakit'] }}</td>
                                <td class="text-center">{{ $row['cuti'] }}</td>
                                <td class="text-center">{{ $row['alfa'] }}</td>
                                <td class="text-end">{{ $row['total_formatted'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">
                                    <x-empty-state
                                        title="Tidak ada data rekap"
                                        description="Tidak ada karyawan yang sesuai dengan filter periode ini."
                                    >
                                        <a href="{{ route('admin.reports.monthly') }}" class="btn btn-sm btn-outline-secondary">
                                            Tampilkan Bulan Ini
                                        </a>
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-semibold">
                        <tr>
                            <td>Total</td>
                            <td colspan="2" class="text-muted">{{ $rows->total() }} karyawan</td>
                            <td class="text-center">{{ $totals['hadir'] }}</td>
                            <td class="text-center">{{ $totals['terlambat'] }}</td>
                            <td class="text-center">{{ $totals['izin'] }}</td>
                            <td class="text-center">{{ $totals['sakit'] }}</td>
                            <td class="text-center">{{ $totals['cuti'] }}</td>
                            <td class="text-center">{{ $totals['alfa'] }}</td>
                            <td class="text-end">{{ $totals['total_formatted'] }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p class="text-muted small mt-3 mb-0">
                CSV menggunakan pemisah titik koma (;) dan UTF-8 BOM agar aman dibuka di Excel Indonesia.
                Kolom <strong>Total Jam Kerja (menit)</strong> disertakan untuk pengolahan data.
            </p>

            @if ($rows->hasPages())
                <div class="mt-4 overflow-auto">
                    {{ $rows->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
