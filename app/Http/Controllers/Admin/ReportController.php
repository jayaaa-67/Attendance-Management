<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Services\ReportService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function monthly(ReportRequest $request, ReportService $reportService): View
    {
        $filters = $request->validated();
        $month = (int) $filters['month'];
        $year = (int) $filters['year'];
        $employeeId = $filters['employee_id'];

        $report = $reportService->monthly($year, $month, $employeeId);
        $rows = $report['rows'];
        $perPage = 15;
        $lastPage = max(1, (int) ceil($rows->count() / $perPage));
        $page = min(max(1, Paginator::resolveCurrentPage()), $lastPage);

        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'query' => $this->filterQuery($month, $year, $employeeId),
            ],
        );

        $months = collect(range(1, 12))->mapWithKeys(
            fn (int $monthNumber) => [
                $monthNumber => Carbon::create($year, $monthNumber, 1)->translatedFormat('F'),
            ]
        );

        $years = collect(range(2000, now()->year))
            ->sortDesc()
            ->values();

        return view('admin.reports.monthly', [
            ...$report,
            'rows' => $paginator,
            'filters' => $filters,
            'months' => $months,
            'years' => $years,
            'periodLabel' => $report['period_label'],
            'periodStart' => $report['period_start'],
            'periodEnd' => $report['period_end'],
        ]);
    }

    public function export(ReportRequest $request, ReportService $reportService): StreamedResponse
    {
        $filters = $request->validated();
        $month = (int) $filters['month'];
        $year = (int) $filters['year'];
        $report = $reportService->monthly($year, $month, $filters['employee_id']);
        $filename = sprintf('rekap-absensi-%04d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($report) {
            $delimiter = ';';
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nama',
                'NIP',
                'Jabatan',
                'Hadir',
                'Terlambat',
                'Izin',
                'Sakit',
                'Cuti',
                'Alfa',
                'Total Jam Kerja',
                'Total Jam Kerja (menit)',
            ], $delimiter);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $this->csvCell($row['name'].($row['is_deleted'] ? ' (dihapus)' : '')),
                    $this->csvCell($row['nip']),
                    $this->csvCell($row['jabatan']),
                    $row['hadir'],
                    $row['terlambat'],
                    $row['izin'],
                    $row['sakit'],
                    $row['cuti'],
                    $row['alfa'],
                    $row['total_formatted'],
                    $row['total_minutes'],
                ], $delimiter);
            }

            fputcsv($handle, [
                'Total',
                '',
                '',
                $report['totals']['hadir'],
                $report['totals']['terlambat'],
                $report['totals']['izin'],
                $report['totals']['sakit'],
                $report['totals']['cuti'],
                $report['totals']['alfa'],
                $report['totals']['total_formatted'],
                $report['totals']['total_minutes'],
            ], $delimiter);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function filterQuery(int $month, int $year, ?int $employeeId): array
    {
        $query = [
            'month' => $month,
            'year' => $year,
        ];

        if ($employeeId !== null) {
            $query['employee_id'] = $employeeId;
        }

        return $query;
    }

    private function csvCell(mixed $value): string
    {
        $value = (string) ($value ?? '');
        $firstCharacter = ltrim($value)[0] ?? '';

        if ($firstCharacter !== '' && in_array($firstCharacter, ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}
