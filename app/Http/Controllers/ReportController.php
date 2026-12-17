<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\Category;
use App\Models\Location;
use App\Services\AuditLogger;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    private const PER_PAGE = 15;

    // Halaman laporan: filter di kiri, hasil di kanan
    public function index(Request $request)
    {
        $f      = $this->filters($request);
        $report = ReportService::build($f['type'], $f);

        // Pagination manual: laporan berupa array baris
        $page = LengthAwarePaginator::resolveCurrentPage();
        $rows = new LengthAwarePaginator(
            array_slice($report['rows'], ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            count($report['rows']),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reports.index', [
            'f'          => $f,
            'report'     => $report,
            'rows'       => $rows,
            'types'      => ReportService::TYPES,
            'warehouses' => Location::select('warehouse')->distinct()->orderBy('warehouse')->pluck('warehouse'),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    // Halaman cetak (dialog cetak browser)
    public function print(Request $request)
    {
        [$f, $report] = $this->make($request);

        AuditLogger::log('Laporan', 'Cetak', "Mencetak {$report['title']}", null, $this->logData($f, $report));

        return view('reports.document', ['report' => $report, 'mode' => 'print', 'org' => ReportService::organization()]);
    }

    // Unduh PDF
    public function pdf(Request $request)
    {
        [$f, $report] = $this->make($request);

        AuditLogger::log('Laporan', 'Ekspor', "Ekspor PDF {$report['title']}", null, $this->logData($f, $report));

        return Pdf::loadView('reports.document', ['report' => $report, 'mode' => 'pdf', 'org' => ReportService::organization()])
            ->setPaper('a4', $report['landscape'] ? 'landscape' : 'portrait')
            ->download($this->filename($f) . '.pdf');
    }

    // Unduh Excel
    public function excel(Request $request)
    {
        [$f, $report] = $this->make($request);

        AuditLogger::log('Laporan', 'Ekspor', "Ekspor Excel {$report['title']}", null, $this->logData($f, $report));

        return Excel::download(new ReportExport($report), $this->filename($f) . '.xlsx');
    }

    // ------------------------------------------------------------------
    // Bagian dalam
    // ------------------------------------------------------------------

    private function make(Request $request): array
    {
        $f = $this->filters($request);

        return [$f, ReportService::build($f['type'], $f)];
    }

    // Validasi filter dengan pesan berbahasa Indonesia
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'type'        => ['nullable', Rule::in(array_keys(ReportService::TYPES))],
            'from'        => ['nullable', 'date'],
            'to'          => ['nullable', 'date', 'after_or_equal:from'],
            'warehouse'   => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
        ], [
            'type.in'              => 'Jenis laporan tidak valid.',
            'date'                 => 'Format tanggal tidak valid.',
            'to.after_or_equal'    => 'Periode sampai tidak boleh lebih awal dari periode dari.',
            'integer'              => 'Pilihan kategori tidak valid.',
            'max'                  => ':Attribute terlalu panjang.',
        ], [
            'from' => 'periode dari', 'to' => 'periode sampai', 'warehouse' => 'gudang', 'category_id' => 'kategori',
        ]);

        return [
            'type'        => $data['type'] ?? 'stock',
            'from'        => $data['from'] ?? null,
            'to'          => $data['to'] ?? null,
            'warehouse'   => $data['warehouse'] ?? null,
            'category_id' => isset($data['category_id']) ? (int) $data['category_id'] : null,
        ];
    }

    private function filename(array $f): string
    {
        return 'laporan-' . str_replace('_', '-', $f['type']) . '-' . now()->format('Ymd-His');
    }

    // Data ringkas untuk audit log
    private function logData(array $f, array $report): array
    {
        return [
            'Jenis'   => $report['title'],
            'Periode' => $report['period'],
            'Filter'  => implode(', ', $report['filters']) ?: '-',
            'Jumlah Baris' => count($report['rows']),
        ];
    }
}