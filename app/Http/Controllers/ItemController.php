<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\AuditLogger;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    // Daftar barang: cari, filter kategori dan lokasi, pagination
    public function index(Request $request)
    {
        $query = Item::with(['category', 'unit', 'location'])->withSum('stocks', 'quantity');

        if ($q = $request->q) {
            $query->where(fn ($w) => $w->where('code', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        return view('items.index', [
            'items'      => $query->orderBy('code')->paginate(10)->withQueryString(),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'locations'  => Location::orderBy('warehouse')->orderBy('rack')->get()->pluck('full_name', 'id'),
        ]);
    }

    public function create()
    {
        return view('items.form', ['item' => new Item, 'nextCode' => $this->nextCode()] + $this->lookups());
    }

    public function store(ItemRequest $request)
    {
        $data              = $request->safe()->except(['photo', 'initial_stock']);
        $data['code']      = $this->nextCode();
        $data['is_active'] = true;

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('items', 'public');
        }

        // Barang dan saldo awal disimpan bersamaan (all or nothing)
        $item = DB::transaction(function () use ($data, $request) {
            $item    = Item::create($data);
            $initial = (int) $request->initial_stock;

            if ($initial > 0) {
                StockService::apply($item->id, $item->location_id, $initial, 'initial', null, 'Saldo awal');
            }

            return $item;
        });

        AuditLogger::log('Master Barang', 'Tambah', "Menambah {$item->code}", null, $item->toArray());

        return redirect()->route('items.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $item = Item::with(['category', 'unit', 'supplier', 'location', 'stocks.location'])
            ->withSum('stocks', 'quantity')
            ->findOrFail($id);

        return view('items.show', compact('item'));
    }

    public function edit(int $id)
    {
        return view('items.form', ['item' => Item::findOrFail($id), 'nextCode' => null] + $this->lookups());
    }

    public function update(ItemRequest $request, int $id)
    {
        $item = Item::findOrFail($id);
        $old  = $item->toArray();

        // Lokasi dan stok tidak diubah di sini (stok berubah lewat transaksi/mutasi)
        $data = $request->safe()->except(['photo', 'initial_stock', 'location_id']);

        if ($request->hasFile('photo')) {
            if ($item->photo) {
                Storage::disk('public')->delete($item->photo);
            }
            $data['photo'] = $request->file('photo')->store('items', 'public');
        }

        $item->update($data);

        AuditLogger::log('Master Barang', 'Ubah', "Mengubah {$item->code}", $old, $item->fresh()->toArray());

        return redirect()->route('items.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $item = Item::findOrFail($id);

        // Aturan bisnis: barang yang sudah punya transaksi tidak boleh dihapus
        $hasTransaction = $item->movements()->where('type', '!=', 'initial')->exists();
        if ($hasTransaction) {
            return back()->with('error', 'Barang sudah memiliki transaksi dan tidak dapat dihapus. Ubah statusnya menjadi Tidak Aktif.');
        }

        $old = $item->toArray();
        $item->delete(); // soft delete

        AuditLogger::log('Master Barang', 'Hapus', "Menghapus {$item->code}", $old, null);

        return redirect()->route('items.index')->with('success', 'Barang berhasil dihapus.');
    }

    // Kode berikutnya: BRG-001, BRG-002, ... (angka terbesar + 1)
    private function nextCode(): string
    {
        $max = Item::withTrashed()->pluck('code')
            ->map(fn ($code) => (int) substr($code, 4))
            ->max() ?? 0;

        return sprintf('BRG-%03d', $max + 1);
    }

    // Data pilihan untuk dropdown form
    private function lookups(): array
    {
        return [
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'units'      => Unit::orderBy('name')->pluck('name', 'id'),
            'suppliers'  => Supplier::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'locations'  => Location::orderBy('warehouse')->orderBy('rack')->get()->pluck('full_name', 'id'),
        ];
    }
}