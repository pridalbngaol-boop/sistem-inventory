<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Pilihan filter periode
    private const PERIODS = [
        'this_month' => 'Bulan ini',
        'last_month' => 'Bulan lalu',
        'last_3'     => '3 bulan terakhir',
        'this_year'  => 'Tahun ini',
    ];

    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    // Stok total satu barang (semua lokasi), dipakai dalam query mentah
    private const STOCK_SQL = '(select coalesce(sum(quantity), 0) from stocks where stocks.item_id = items.id)';

    public function index(Request $request)
    {
        $user   = $request->user();
        $period = in_array($request->period, array_keys(self::PERIODS), true) ? $request->period : 'this_month';
        [$from, $to] = $this->range($period);

        $canItems    = $user->canAccess('items', 'view');
        $canIncoming = $user->canAccess('incoming', 'view');
        $canOutgoing = $user->canAccess('outgoing', 'view');
        $canStocks   = $user->canAccess('stocks', 'view');

        // ---- Kartu statistik (hanya untuk modul yang boleh dilihat) ----
        $cards = [];

        if ($canItems) {
            $cards[] = [
                'key' => 'items', 'label' => 'Total Barang', 'url' => route('items.index'),
                'value' => number_format(Item::count(), 0, ',', '.'), 'sub' => 'jenis barang',
            ];
        }
        if ($canIncoming) {
            [$qty, $docs] = $this->totals('incoming', $from, $to);
            $cards[] = [
                'key' => 'incoming', 'label' => 'Barang Masuk', 'url' => route('incoming.index'),
                'value' => number_format($qty, 0, ',', '.'), 'sub' => self::PERIODS[$period] . ' · ' . $docs . ' transaksi',
            ];
        }
        if ($canOutgoing) {
            [$qty, $docs] = $this->totals('outgoing', $from, $to);
            $cards[] = [
                'key' => 'outgoing', 'label' => 'Barang Keluar', 'url' => route('outgoing.index'),
                'value' => number_format($qty, 0, ',', '.'), 'sub' => self::PERIODS[$period] . ' · ' . $docs . ' transaksi',
            ];
        }

        // ---- Stok minimum, stok per kategori ----
        $lowCount   = 0;
        $lowItems   = collect();
        $categories = collect();

        if ($canStocks) {
            $lowCount = Item::whereRaw(self::STOCK_SQL . ' <= items.min_stock')->count();

            // Paling kritis (stok paling jauh di bawah minimum) tampil lebih dulu
            $lowItems = Item::with(['category', 'unit'])
                ->select('items.*')
                ->selectRaw(self::STOCK_SQL . ' as total_qty')
                ->whereRaw(self::STOCK_SQL . ' <= items.min_stock')
                ->orderByRaw('(' . self::STOCK_SQL . ' - items.min_stock) asc')
                ->orderBy('code')
                ->limit(10)->get();

            $categories = Category::query()
                ->leftJoin('items', fn ($j) => $j->on('items.category_id', '=', 'categories.id')->whereNull('items.deleted_at'))
                ->leftJoin('stocks', 'stocks.item_id', '=', 'items.id')
                ->groupBy('categories.id', 'categories.name')
                ->orderByDesc('total')->orderBy('categories.name')
                ->get(['categories.name', DB::raw('COALESCE(SUM(stocks.quantity), 0) as total')]);

            $cards[] = [
                'key' => 'low', 'label' => 'Stok Minimum', 'url' => route('stocks.index', ['low' => 1]),
                'value' => number_format($lowCount, 0, ',', '.'), 'sub' => 'barang perlu restok',
            ];
        }

        return view('dashboard', [
            'cards'      => $cards,
            'periods'    => self::PERIODS,
            'period'     => $period,
            'chart'      => $this->chart($canIncoming, $canOutgoing),
            'categories' => $categories,
            'lowItems'   => $lowItems,
            'lowCount'   => $lowCount,
            'canStocks'  => $canStocks,
        ]);
    }

    // Rentang tanggal dari pilihan periode
    private function range(string $key): array
    {
        return match ($key) {
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'last_3'     => [now()->subMonthsNoOverflow(2)->startOfMonth(), now()->endOfMonth()],
            'this_year'  => [now()->startOfYear(), now()->endOfYear()],
            default      => [now()->startOfMonth(), now()->endOfMonth()],
        };
    }

    // Total jumlah barang dan jumlah transaksi final dalam periode
    private function totals(string $kind, $from, $to): array
    {
        $row = DB::table("{$kind}_details as d")
            ->join("{$kind}_transactions as t", 't.id', '=', "d.{$kind}_transaction_id")
            ->where('t.status', 'final')
            ->whereBetween('t.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('COALESCE(SUM(d.quantity), 0) as qty, COUNT(DISTINCT t.id) as docs')
            ->first();

        return [(int) $row->qty, (int) $row->docs];
    }

    // Data grafik batang 6 bulan terakhir (null jika tidak ada hak lihat)
    private function chart(bool $canIncoming, bool $canOutgoing): ?array
    {
        if (!$canIncoming && !$canOutgoing) {
            return null;
        }

        $start  = now()->startOfMonth()->subMonths(5);
        $keys   = [];
        $labels = [];

        for ($i = 0; $i < 6; $i++) {
            $m        = $start->copy()->addMonths($i);
            $keys[]   = $m->format('Y-m');
            $labels[] = self::MONTHS[$m->month - 1] . ($m->year !== now()->year ? ' ' . substr((string) $m->year, 2) : '');
        }

        $datasets = [];
        $total    = 0;

        foreach ([['incoming', 'Masuk', '#6366F1', $canIncoming], ['outgoing', 'Keluar', '#10B981', $canOutgoing]] as [$kind, $label, $color, $allowed]) {
            if (!$allowed) {
                continue;
            }

            $monthly = DB::table("{$kind}_details as d")
                ->join("{$kind}_transactions as t", 't.id', '=', "d.{$kind}_transaction_id")
                ->where('t.status', 'final')
                ->where('t.transaction_date', '>=', $start->toDateString())
                ->selectRaw("DATE_FORMAT(t.transaction_date, '%Y-%m') as ym, SUM(d.quantity) as qty")
                ->groupBy('ym')->pluck('qty', 'ym');

            $data     = array_map(fn ($k) => (int) ($monthly[$k] ?? 0), $keys);
            $total   += array_sum($data);
            $datasets[] = ['label' => $label, 'data' => $data, 'backgroundColor' => $color];
        }

        return ['labels' => $labels, 'datasets' => $datasets, 'empty' => $total === 0];
    }
}