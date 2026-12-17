<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Services\AuditLogger;
use App\Services\StockService;
use App\Services\TransactionNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    // Label jenis mutasi untuk tampilan
    private const TYPES = [
        'initial'      => 'Saldo Awal',
        'in'           => 'Masuk',
        'out'          => 'Keluar',
        'adjustment'   => 'Penyesuaian',
        'transfer_in'  => 'Pindah Masuk',
        'transfer_out' => 'Pindah Keluar',
    ];

    // Pilihan filter jenis mutasi: kunci => [label, jenis di database]
    private const TYPE_FILTERS = [
        'initial'    => ['Saldo Awal', ['initial']],
        'in'         => ['Masuk', ['in']],
        'out'        => ['Keluar', ['out']],
        'adjustment' => ['Penyesuaian', ['adjustment']],
        'transfer'   => ['Mutasi Lokasi', ['transfer_in', 'transfer_out']],
    ];

    // ------------------------------------------------------------------
    // Tab 1: Stok Tersedia
    // ------------------------------------------------------------------
    public function index(Request $request)
    {
        $loc = (int) $request->location_id;

        // total_qty = stok semua lokasi, atau stok di lokasi terpilih
        $query = Item::with(['category', 'unit'])
            ->withSum(['stocks as total_qty' => fn ($q) => $loc ? $q->where('location_id', $loc) : $q], 'quantity');

        if ($q = $request->q) {
            $query->where(fn ($w) => $w->where('code', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($loc) {
            $query->whereHas('stocks', fn ($s) => $s->where('location_id', $loc));
        }
        // Hanya barang yang stoknya <= stok minimum
        if ($request->boolean('low')) {
            $query->whereRaw(
                'COALESCE((select sum(quantity) from stocks where stocks.item_id = items.id'
                . ($loc ? ' and stocks.location_id = ?' : '') . '), 0) <= items.min_stock',
                $loc ? [$loc] : []
            );
        }

        return view('stocks.index', [
            'items'      => $query->orderBy('code')->paginate(10)->withQueryString(),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'locations'  => $this->locations(),
        ]);
    }

    // Atur stok minimum satu barang
    public function updateMin(Request $request, int $id)
    {
        $item = Item::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], [
            'required' => ':Attribute wajib diisi.',
            'integer'  => ':Attribute harus berupa angka.',
            'min'      => ':Attribute minimal :min.',
            'max'      => ':Attribute terlalu besar.',
        ], ['min_stock' => 'stok minimum']);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }

        $old = ['Stok Minimum' => $item->min_stock];
        $item->update(['min_stock' => (int) $request->min_stock]);

        AuditLogger::log('Manajemen Stok', 'Ubah', "Mengatur stok minimum {$item->code}",
            $old, ['Stok Minimum' => $item->min_stock]);

        return back()->with('success', "Stok minimum {$item->name} berhasil diperbarui.");
    }

    // ------------------------------------------------------------------
    // Tab 2: Mutasi Stok
    // ------------------------------------------------------------------
    public function movements(Request $request)
    {
        $query = StockMovement::with(['item', 'location', 'user']);

        if ($request->filled('from')) {
            $query->whereDate('movement_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('movement_date', '<=', $request->to);
        }
        if ($filter = self::TYPE_FILTERS[$request->type] ?? null) {
            $query->whereIn('type', $filter[1]);
        }

        return view('stocks.movements', [
            'movements'   => $query->orderByDesc('movement_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'types'       => self::TYPES,
            'typeFilters' => collect(self::TYPE_FILTERS)->map(fn ($f) => $f[0])->all(),
        ]);
    }

    // ------------------------------------------------------------------
    // Tab 3: Kartu Stok
    // ------------------------------------------------------------------
    public function card(Request $request)
    {
        $request->validate([
            'item_id'     => ['nullable', 'integer'],
            'location_id' => ['nullable', 'integer'],
            'from'        => ['nullable', 'date'],
            'to'          => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'date'           => 'Format tanggal tidak valid.',
            'after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'integer'        => 'Pilihan tidak valid.',
        ]);

        $item    = $request->filled('item_id') ? Item::with(['unit', 'location'])->find($request->item_id) : null;
        $rows    = collect();
        $opening = 0;
        $closing = 0;
        $totalIn = 0;
        $totalOut = 0;

        if ($item) {
            $base = StockMovement::where('item_id', $item->id)
                ->when($request->filled('location_id'), fn ($q) => $q->where('location_id', $request->location_id));

            // Saldo awal = jumlah semua mutasi sebelum tanggal awal
            if ($request->filled('from')) {
                $opening = (int) (clone $base)->whereDate('movement_date', '<', $request->from)->sum('quantity');
            }

            $movements = (clone $base)->with(['location', 'user'])
                ->when($request->filled('from'), fn ($q) => $q->whereDate('movement_date', '>=', $request->from))
                ->when($request->filled('to'), fn ($q) => $q->whereDate('movement_date', '<=', $request->to))
                ->orderBy('movement_date')->orderBy('id')
                ->get();

            // Saldo berjalan dihitung baris demi baris
            $balance = $opening;
            $rows = $movements->map(function ($m) use (&$balance) {
                $balance += $m->quantity;
                return ['m' => $m, 'balance' => $balance];
            });

            $closing  = $balance;
            $real     = $movements->where('type', '!=', 'initial'); // saldo awal bukan transaksi masuk
            $totalIn  = (int) $real->where('quantity', '>', 0)->sum('quantity');
            $totalOut = (int) abs($real->where('quantity', '<', 0)->sum('quantity'));
        }

        $data = [
            'items'     => Item::orderBy('code')->get(['id', 'code', 'name']),
            'locations' => $this->locations(),
            'item'      => $item,
            'rows'      => $rows,
            'opening'   => $opening,
            'closing'   => $closing,
            'totalIn'   => $totalIn,
            'totalOut'  => $totalOut,
        ];

        return $request->boolean('print') ? view('stocks.card_print', $data) : view('stocks.card', $data);
    }

    // ------------------------------------------------------------------
    // Mutasi antar lokasi
    // ------------------------------------------------------------------
    public function transferCreate()
    {
        $items = Item::where('is_active', true)->with('unit')->orderBy('code')->get();

        return view('stocks.transfer', [
            'items'     => $items,
            'locations' => $this->locations(),
            'number'    => TransactionNumber::next('TR', 'stock_transfers') . ' (otomatis)',
            'js'        => [
                'items'  => $items->map(fn ($i) => [
                    'id' => (string) $i->id, 'code' => $i->code, 'name' => $i->name,
                    'unit' => $i->unit?->name, 'location_id' => (string) $i->location_id,
                ])->values(),
                'stocks' => Stock::all()->mapWithKeys(fn ($s) => [$s->item_id . '-' . $s->location_id => $s->quantity]),
                'old'    => [
                    'item_id' => (string) old('item_id', ''),
                    'from'    => (string) old('from_location_id', ''),
                    'to'      => (string) old('to_location_id', ''),
                ],
            ],
        ]);
    }

    public function transferStore(Request $request)
    {
        $exists = fn (string $table) => Rule::exists($table, 'id')->whereNull('deleted_at');

        $data = $request->validate([
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'item_id'          => ['required', Rule::exists('items', 'id')->whereNull('deleted_at')->where('is_active', 1)],
            'from_location_id' => ['required', $exists('locations')],
            'to_location_id'   => ['required', 'different:from_location_id', $exists('locations')],
            'quantity'         => ['required', 'integer', 'min:1', 'max:1000000'],
            'notes'            => ['nullable', 'string', 'max:255'],
        ], [
            'required'        => ':Attribute wajib diisi.',
            'exists'          => ':Attribute tidak valid.',
            'integer'         => ':Attribute harus berupa angka.',
            'min'             => ':Attribute minimal :min.',
            'max'             => ':Attribute terlalu besar.',
            'date'            => 'Format tanggal tidak valid.',
            'before_or_equal' => 'Tanggal tidak boleh lebih dari hari ini.',
            'different'       => 'Lokasi tujuan harus berbeda dari lokasi asal.',
        ], [
            'transaction_date' => 'tanggal',
            'item_id'          => 'barang',
            'from_location_id' => 'lokasi asal',
            'to_location_id'   => 'lokasi tujuan',
            'quantity'         => 'jumlah',
            'notes'            => 'catatan',
        ]);

        $from = Location::findOrFail($data['from_location_id']);
        $to   = Location::findOrFail($data['to_location_id']);
        $qty  = (int) $data['quantity'];

        try {
            // Kurangi di asal dan tambah di tujuan harus berhasil bersamaan
            $transfer = DB::transaction(function () use ($data, $from, $to, $qty) {
                $transfer = StockTransfer::create($data + [
                    'transaction_no' => TransactionNumber::next('TR', 'stock_transfers', true),
                    'user_id'        => auth()->id(),
                ]);

                StockService::apply($data['item_id'], $from->id, -$qty, 'transfer_out',
                    $transfer->transaction_no, "Mutasi ke {$to->full_name}", $data['transaction_date']);

                StockService::apply($data['item_id'], $to->id, $qty, 'transfer_in',
                    $transfer->transaction_no, "Mutasi dari {$from->full_name}", $data['transaction_date']);

                return $transfer;
            });
        } catch (\RuntimeException $e) {
            // Stok di lokasi asal kurang (stok tidak boleh minus)
            $available = (int) Stock::where('item_id', $data['item_id'])->where('location_id', $from->id)->value('quantity');

            throw ValidationException::withMessages([
                'quantity' => "Stok di {$from->full_name} tidak cukup. Tersedia {$available}, diminta {$qty}.",
            ]);
        }

        $item = Item::find($data['item_id']);

        AuditLogger::log('Manajemen Stok', 'Tambah', "Mutasi lokasi {$transfer->transaction_no}", null, [
            'No. Transaksi' => $transfer->transaction_no,
            'Barang'        => "{$item->code} x {$qty}",
            'Dari'          => $from->full_name,
            'Ke'            => $to->full_name,
        ]);

        return redirect()->route('stocks.movements', ['type' => 'transfer'])
            ->with('success', "Mutasi {$transfer->transaction_no} berhasil disimpan.");
    }

    // Pilihan lokasi "Gudang A / Rak 1"
    private function locations()
    {
        return Location::orderBy('warehouse')->orderBy('rack')->get()->pluck('full_name', 'id');
    }
}