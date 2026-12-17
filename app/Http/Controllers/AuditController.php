<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    // Riwayat aktivitas: filter pengguna, modul, aksi, tanggal
    public function index(Request $request)
    {
        $this->validateFilters($request);

        return view('audit.index', [
            'logs'    => $this->query($request)->paginate(15)->withQueryString(),
            'users'   => User::withTrashed()->orderBy('username')->pluck('username', 'id'),
            'modules' => AuditLog::query()->distinct()->orderBy('module')->pluck('module'),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    // Detail satu log: data lama dan data baru berdampingan
    public function show(int $id)
    {
        $log = AuditLog::with(['user' => fn ($q) => $q->withTrashed()->with('role')])->findOrFail($id);

        return view('audit.show', [
            'log'  => $log,
            'rows' => $this->compare($log->old_data, $log->new_data),
        ]);
    }

    // Ekspor log (sesuai filter) ke CSV
    public function export(Request $request)
    {
        $this->validateFilters($request);

        $logs = $this->query($request)->get();
        AuditLogger::log('Audit Log', 'Ekspor', 'Ekspor audit log (' . $logs->count() . ' baris)');

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar terbaca benar di Excel
            fputcsv($out, ['Waktu', 'Pengguna', 'Modul', 'Aksi', 'Keterangan', 'IP'], ';', '"', '\\');

            foreach ($logs as $l) {
                fputcsv($out, [
                    $l->created_at->format('d/m/Y H:i:s'), $l->user?->username ?? '-', $l->module,
                    $l->action, $l->description, $l->ip_address,
                ], ';', '"', '\\');
            }
            fclose($out);
        }, 'audit-log-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validateFilters(Request $request): void
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'date'              => 'Format tanggal tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);
    }

    private function query(Request $r)
    {
        return AuditLog::with(['user' => fn ($q) => $q->withTrashed()])
            ->when($r->filled('user_id'), fn ($q) => $q->where('user_id', $r->user_id))
            ->when($r->filled('module'), fn ($q) => $q->where('module', $r->module))
            ->when($r->filled('action'), fn ($q) => $q->where('action', $r->action))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $r->from))
            ->when($r->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $r->to))
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    // Gabungkan kunci data lama dan baru; tandai yang berubah
    private function compare(?array $old, ?array $new): array
    {
        $keys = array_values(array_unique(array_merge(array_keys($old ?? []), array_keys($new ?? []))));

        return array_map(fn ($k) => [
            'key'     => $k,
            'old'     => $this->formatValue($old[$k] ?? null),
            'new'     => $this->formatValue($new[$k] ?? null),
            'changed' => $old !== null && $new !== null && ($old[$k] ?? null) !== ($new[$k] ?? null),
        ], $keys);
    }

    private function formatValue(mixed $v): string
    {
        return match (true) {
            $v === null  => '-',
            is_bool($v)  => $v ? 'Ya' : 'Tidak',
            is_array($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default      => (string) $v,
        };
    }
}