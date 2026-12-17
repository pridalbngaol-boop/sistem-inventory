<?php

namespace App\Services;

use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    // Jenis laporan: kode => judul
    public const TYPES = [
        'stock'     => 'Laporan Stok Barang',
        'incoming'  => 'Laporan Barang Masuk',
        'outgoing'  => 'Laporan Barang Keluar',
        'movements' => 'Laporan Mutasi Stok',
        'low_stock' => 'Laporan Stok Minimum',
        'opname'    => 'Laporan Stock Opname',
    ];

    private const MOVE_TYPES = [
        'initial'      => 'Saldo Awal',
        'in'           => 'Masuk',
        'out'          => 'Keluar',
        'adjustment'   => 'Penyesuaian',
        'transfer_in'  => 'Pindah Masuk',
        'transfer_out' => 'Pindah Keluar',
    ];

    // Stok total satu barang (semua lokasi); alias tabel barang = i
    private const STOCK_SQL = '(select coalesce(sum(s.quantity), 0) from stocks s where s.item_id = i.id)';

    /**
     * Susun laporan. Hasil berupa array standar:
     * title, headings, rows, numeric (kolom rata kanan), signed (kolom +/-),
     * landscape, summary, period, filters, note.
     * $f = ['type', 'from', 'to', 'warehouse', 'category_id']
     */
    public static function build(string $type, array $f): array
    {
        $type = array_key_exists($type, self::TYPES) ? $type : 'stock';

        $report = match ($type) {
            'incoming'  => self::transactions('incoming', $f),
            'outgoing'  => self::transactions('outgoing', $f),
            'movements' => self::movements($f),
            'low_stock' => self::lowStock($f),
            'opname'    => self::opname($f),
            default     => self::stock($f),
        };

        return $report + [
            'type'    => $type,
            'title'   => self::TYPES[$type],
            'filters' => self::describeFilters($f, $type),
            'note'    => null,
        ];
    }

    // Nilai sel untuk ditampilkan (kolom bertanda diberi + jika positif)
    public static function cell(array $report, int $col, mixed $value): mixed
    {
        if (in_array($col, $report['signed'], true) && is_int($value) && $value > 0) {
            return '+' . $value;
        }

        return $value;
    }

    // Nama organisasi untuk kop laporan (memakai Pengaturan jika sudah ada di Tahap 6B)
    public static function organization(): array
    {
        $name    = config('app.name');
        $address = null;

        if (class_exists(\App\Models\Setting::class)) {
            try {
                $name    = \App\Models\Setting::get('org_name') ?: $name;
                $address = \App\Models\Setting::get('org_address');
            } catch (\Throwable) {
                // tabel pengaturan belum ada, pakai nilai bawaan
            }
        }

        return ['name' => $name, 'address' => $address];
    }

    // ------------------------------------------------------------------
    // 1. Stok barang (per tanggal "Sampai", atau saat ini)
    // ------------------------------------------------------------------
    private static function stock(array $f): array
    {
        // Stok dihitung dari kartu stok. Tanggal awal tidak berlaku (stok adalah saldo).
        $q = DB::table('stock_movements as m')
            ->join('items as i', 'i.id', '=', 'm.item_id')
            ->join('locations as l', 'l.id', '=', 'm.location_id')
            ->leftJoin('categories as c', 'c.id', '=', 'i.category_id')
            ->leftJoin('units as u', 'u.id', '=', 'i.unit_id')
            ->whereNull('i.deleted_at');

        self::common($q, ['from' => null] + $f, 'm.movement_date', 'l.warehouse', 'i.category_id');

        $data = $q->groupBy('i.id', 'i.code', 'i.name', 'i.min_stock', 'c.name', 'u.name')
            ->orderBy('i.code')
            ->selectRaw('i.code, i.name, c.name as category, u.name as unit, i.min_stock, SUM(m.quantity) as qty')
            ->get();

        $low  = 0;
        $rows = $data->map(function ($r) use ($f, &$low) {
            $qty = (int) $r->qty;

            // Status dibandingkan dengan stok minimum seluruh gudang, jadi tidak dipakai saat difilter per gudang
            $status = '-';
            if (!$f['warehouse']) {
                $status = $qty <= 0 ? 'Habis' : ($qty <= $r->min_stock ? 'Minimum' : 'Aman');
                $low   += $status === 'Aman' ? 0 : 1;
            }

            return [$r->code, $r->name, $r->category ?? '-', $r->unit ?? '-', $qty, (int) $r->min_stock, $status];
        })->all();

        $summary = ['Jumlah Barang' => count($rows)];
        if (!$f['warehouse']) {
            $summary['Barang Minimum / Habis'] = $low;
        }

        return [
            'headings'  => ['Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Stok Min', 'Status'],
            'rows'      => $rows,
            'numeric'   => [4, 5],
            'signed'    => [],
            'landscape' => false,
            'summary'   => $summary,
            'period'    => $f['to'] ? 'Per tanggal ' . self::d($f['to']) : 'Stok saat ini (per ' . now()->format('d/m/Y') . ')',
        ];
    }

    // ------------------------------------------------------------------
    // 2 dan 3. Barang masuk / keluar (hanya transaksi final)
    // ------------------------------------------------------------------
    private static function transactions(string $kind, array $f): array
    {
        $isIn = $kind === 'incoming';

        $q = DB::table("{$kind}_details as d")
            ->join("{$kind}_transactions as t", 't.id', '=', "d.{$kind}_transaction_id")
            ->join('items as i', 'i.id', '=', 'd.item_id')
            ->join('locations as l', 'l.id', '=', 'd.location_id')
            ->leftJoin('units as u', 'u.id', '=', 'i.unit_id')
            ->where('t.status', 'final');

        if ($isIn) {
            $q->leftJoin('suppliers as s', 's.id', '=', 't.supplier_id');
        }

        self::common($q, $f, 't.transaction_date', 'l.warehouse', 'i.category_id');

        $data = $q->orderBy('t.transaction_date')->orderBy('t.id')->orderBy('i.code')
            ->selectRaw('t.transaction_date, t.transaction_no, ' . ($isIn ? 's.name' : 't.destination')
                . ' as party, i.code, i.name, l.warehouse, l.rack, d.quantity, u.name as unit')
            ->get();

        $rows = $data->map(fn ($r) => [
            self::d($r->transaction_date), $r->transaction_no, $r->party ?? '-', $r->code, $r->name,
            $r->warehouse . ' / ' . $r->rack, (int) $r->quantity, $r->unit ?? '-',
        ])->all();

        return [
            'headings'  => ['Tanggal', 'No. Transaksi', $isIn ? 'Supplier' : 'Tujuan', 'Kode', 'Nama Barang', 'Lokasi', 'Jumlah', 'Satuan'],
            'rows'      => $rows,
            'numeric'   => [6],
            'signed'    => [],
            'landscape' => true,
            'summary'   => [
                'Jumlah Transaksi'   => $data->pluck('transaction_no')->unique()->count(),
                'Total Jumlah Barang' => (int) $data->sum('quantity'),
            ],
            'period'    => self::period($f),
        ];
    }

    // ------------------------------------------------------------------
    // 4. Mutasi stok (kartu stok semua barang)
    // ------------------------------------------------------------------
    private static function movements(array $f): array
    {
        $q = DB::table('stock_movements as m')
            ->join('items as i', 'i.id', '=', 'm.item_id')
            ->join('locations as l', 'l.id', '=', 'm.location_id');

        self::common($q, $f, 'm.movement_date', 'l.warehouse', 'i.category_id');

        $data = $q->orderBy('m.movement_date')->orderBy('m.id')
            ->selectRaw('m.movement_date, i.code, i.name, l.warehouse, l.rack, m.type, m.quantity, m.balance_after, m.reference_no')
            ->get();

        $rows = $data->map(fn ($r) => [
            self::d($r->movement_date), $r->code, $r->name, $r->warehouse . ' / ' . $r->rack,
            self::MOVE_TYPES[$r->type] ?? $r->type, (int) $r->quantity, (int) $r->balance_after, $r->reference_no ?? '-',
        ])->all();

        // Saldo awal bukan transaksi, jadi tidak dihitung sebagai penambahan
        $real = $data->where('type', '!=', 'initial');

        return [
            'headings'  => ['Tanggal', 'Kode', 'Nama Barang', 'Lokasi', 'Jenis', 'Jumlah', 'Saldo', 'No. Referensi'],
            'rows'      => $rows,
            'numeric'   => [5, 6],
            'signed'    => [5],
            'landscape' => true,
            'summary'   => [
                'Jumlah Mutasi'    => count($rows),
                'Total Penambahan' => (int) $real->where('quantity', '>', 0)->sum('quantity'),
                'Total Pengurangan' => (int) abs($real->where('quantity', '<', 0)->sum('quantity')),
            ],
            'period'    => self::period($f),
        ];
    }

    // ------------------------------------------------------------------
    // 5. Stok minimum (kondisi saat ini)
    // ------------------------------------------------------------------
    private static function lowStock(array $f): array
    {
        $data = DB::table('items as i')
            ->leftJoin('categories as c', 'c.id', '=', 'i.category_id')
            ->leftJoin('units as u', 'u.id', '=', 'i.unit_id')
            ->whereNull('i.deleted_at')
            ->whereRaw(self::STOCK_SQL . ' <= i.min_stock')
            ->when($f['category_id'], fn ($x, $v) => $x->where('i.category_id', $v))
            ->orderByRaw(self::STOCK_SQL . ' - i.min_stock')
            ->orderBy('i.code')
            ->selectRaw('i.code, i.name, c.name as category, u.name as unit, i.min_stock, ' . self::STOCK_SQL . ' as qty')
            ->get();

        $rows = $data->map(function ($r) {
            $qty = (int) $r->qty;

            return [$r->code, $r->name, $r->category ?? '-', $r->unit ?? '-', $qty, (int) $r->min_stock,
                max(0, $r->min_stock - $qty), $qty <= 0 ? 'Habis' : 'Minimum'];
        })->all();

        return [
            'headings'  => ['Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Stok Min', 'Kurang', 'Status'],
            'rows'      => $rows,
            'numeric'   => [4, 5, 6],
            'signed'    => [],
            'landscape' => false,
            'summary'   => [
                'Barang Habis'    => $data->filter(fn ($r) => (int) $r->qty <= 0)->count(),
                'Barang Minimum'  => $data->filter(fn ($r) => (int) $r->qty > 0)->count(),
            ],
            'period'    => 'Kondisi saat ini (per ' . now()->format('d/m/Y') . ')',
            'note'      => 'Laporan ini menampilkan kondisi stok saat ini. Filter periode dan gudang tidak berlaku.',
        ];
    }

    // ------------------------------------------------------------------
    // 6. Stock opname (hanya opname selesai)
    // ------------------------------------------------------------------
    private static function opname(array $f): array
    {
        $q = DB::table('stock_opname_details as d')
            ->join('stock_opnames as o', 'o.id', '=', 'd.stock_opname_id')
            ->join('items as i', 'i.id', '=', 'd.item_id')
            ->where('o.status', 'final');

        self::common($q, $f, 'o.opname_date', 'o.warehouse', 'i.category_id');

        $data = $q->orderBy('o.opname_date')->orderBy('o.id')->orderBy('i.code')
            ->selectRaw('o.opname_date, o.transaction_no, o.warehouse, i.code, i.name, d.system_qty, d.physical_qty, d.difference, d.notes')
            ->get();

        $rows = $data->map(fn ($r) => [
            self::d($r->opname_date), $r->transaction_no, $r->warehouse, $r->code, $r->name,
            (int) $r->system_qty, (int) $r->physical_qty, (int) $r->difference, $r->notes ?? '-',
        ])->all();

        return [
            'headings'  => ['Tanggal', 'No. Opname', 'Gudang', 'Kode', 'Nama Barang', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'Keterangan'],
            'rows'      => $rows,
            'numeric'   => [5, 6, 7],
            'signed'    => [7],
            'landscape' => true,
            'summary'   => [
                'Jumlah Opname'         => $data->pluck('transaction_no')->unique()->count(),
                'Barang dengan Selisih' => $data->filter(fn ($r) => (int) $r->difference !== 0)->count(),
                'Total Selisih'         => (int) $data->sum('difference'),
            ],
            'period'    => self::period($f),
        ];
    }

    // ------------------------------------------------------------------
    // Pembantu
    // ------------------------------------------------------------------

    // Filter umum: tanggal, gudang, kategori
    private static function common($q, array $f, ?string $dateCol, ?string $warehouseCol, ?string $categoryCol)
    {
        return $q
            ->when($dateCol && $f['from'], fn ($x) => $x->whereDate($dateCol, '>=', $f['from']))
            ->when($dateCol && $f['to'], fn ($x) => $x->whereDate($dateCol, '<=', $f['to']))
            ->when($warehouseCol && $f['warehouse'], fn ($x) => $x->where($warehouseCol, $f['warehouse']))
            ->when($categoryCol && $f['category_id'], fn ($x) => $x->where($categoryCol, $f['category_id']));
    }

    private static function d($date): string
    {
        return Carbon::parse($date)->format('d/m/Y');
    }

    private static function period(array $f): string
    {
        return match (true) {
            (bool) ($f['from'] && $f['to']) => self::d($f['from']) . ' - ' . self::d($f['to']),
            (bool) $f['from']               => 'Sejak ' . self::d($f['from']),
            (bool) $f['to']                 => 'Sampai ' . self::d($f['to']),
            default                         => 'Semua periode',
        };
    }

    // Keterangan filter gudang dan kategori untuk kop laporan
    private static function describeFilters(array $f, string $type): array
    {
        $out = [];

        if ($f['warehouse'] && $type !== 'low_stock') {
            $out[] = 'Gudang: ' . $f['warehouse'];
        }
        if ($f['category_id']) {
            $out[] = 'Kategori: ' . (Category::withTrashed()->find($f['category_id'])?->name ?? '-');
        }

        return $out;
    }
}