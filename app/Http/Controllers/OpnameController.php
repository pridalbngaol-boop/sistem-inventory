<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Location;
use App\Models\Stock;
use App\Models\StockOpname;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\StockService;
use App\Services\TransactionNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OpnameController extends Controller
{
    // Daftar opname: cari, filter gudang dan status
    public function index(Request $request)
    {
        $query = StockOpname::with('user');

        if ($q = $request->q) {
            $query->where('transaction_no', 'like', "%{$q}%");
        }
        if ($request->filled('warehouse')) {
            $query->where('warehouse', $request->warehouse);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return view('opnames.index', [
            'opnames'    => $query->orderByDesc('opname_date')->orderByDesc('id')->paginate(10)->withQueryString(),
            'warehouses' => $this->warehouses(),
        ]);
    }

    // Langkah 1: pilih gudang dan tanggal
    public function create()
    {
        return view('opnames.create', [
            'warehouses' => $this->warehouses(),
            'number'     => TransactionNumber::next('SO', 'stock_opnames', false, 3) . ' (otomatis)',
        ]);
    }

    // Buat draft opname + daftar barang di gudang itu (stok sistem dicatat)
    public function store(Request $request)
    {
        $data = $request->validate([
            'opname_date' => ['required', 'date', 'before_or_equal:today'],
            'warehouse'   => ['required', Rule::exists('locations', 'warehouse')->whereNull('deleted_at')],
        ], [
            'required'        => ':Attribute wajib diisi.',
            'exists'          => ':Attribute tidak valid.',
            'date'            => 'Format tanggal tidak valid.',
            'before_or_equal' => 'Tanggal tidak boleh lebih dari hari ini.',
        ], ['opname_date' => 'tanggal', 'warehouse' => 'gudang']);

        // Satu gudang hanya boleh punya satu draft opname
        $draft = StockOpname::where('warehouse', $data['warehouse'])->where('status', 'draft')->first();
        if ($draft) {
            throw ValidationException::withMessages([
                'warehouse' => "Masih ada opname draft untuk {$data['warehouse']} ({$draft->transaction_no}). Selesaikan atau hapus dulu.",
            ]);
        }

        $lines = $this->linesFor($data['warehouse']);
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['warehouse' => "{$data['warehouse']} belum memiliki barang."]);
        }

        $opname = DB::transaction(function () use ($data, $lines) {
            $opname = StockOpname::create($data + [
                'transaction_no' => TransactionNumber::next('SO', 'stock_opnames', true, 3),
                'status'         => 'draft',
                'user_id'        => auth()->id(),
            ]);

            $opname->details()->createMany($lines->all());

            return $opname;
        });

        AuditLogger::log('Stock Opname', 'Tambah', "Membuat opname {$opname->transaction_no}", null, [
            'No. Opname'    => $opname->transaction_no,
            'Gudang'        => $opname->warehouse,
            'Tanggal'       => $opname->opname_date->format('d/m/Y'),
            'Jumlah Barang' => $lines->count(),
        ]);

        return redirect()->route('opnames.edit', $opname->id)
            ->with('success', "Opname {$opname->transaction_no} dibuat. Isi stok fisik tiap barang.");
    }

    // Detail opname (selesai maupun draft, hanya baca)
    public function show(int $id)
    {
        return view('opnames.show', ['opname' => $this->load($id)]);
    }

    public function print(int $id)
    {
        return view('opnames.print', ['opname' => $this->load($id)]);
    }

    // Form pencatatan stok fisik
    public function edit(int $id)
    {
        $opname = $this->load($id);

        if ($opname->status !== 'draft') {
            return redirect()->route('opnames.show', $id)->with('error', 'Opname yang sudah selesai tidak dapat diubah.');
        }

        // Stok sistem terkini (bisa berubah sejak draft dibuat)
        $live = Stock::whereIn('item_id', $opname->details->pluck('item_id'))->get()
            ->mapWithKeys(fn ($s) => [$s->item_id . '-' . $s->location_id => (int) $s->quantity]);

        // Jika validasi gagal, isian sebelumnya dipertahankan
        $old = collect(old('lines', []))->keyBy('id');

        $rows = $opname->details->map(function ($d) use ($live, $old) {
            $o = $old->get($d->id);

            return [
                'id'       => $d->id,
                'code'     => $d->item?->code,
                'name'     => $d->item?->name,
                'unit'     => $d->item?->unit?->name,
                'location' => $d->location?->full_name,
                'system'   => $live[$d->item_id . '-' . $d->location_id] ?? 0,
                'physical' => (string) ($o ? ($o['physical'] ?? '') : ($d->physical_qty ?? '')),
                'notes'    => (string) ($o ? ($o['notes'] ?? '') : ($d->notes ?? '')),
            ];
        })->values()->all();

        return view('opnames.form', ['opname' => $opname, 'js' => ['rows' => $rows]]);
    }

    // Simpan draft, atau selesaikan dan sesuaikan stok (action = final)
    public function update(Request $request, int $id)
    {
        $final = $request->input('action') === 'final';

        $request->validate([
            'opname_date'        => ['required', 'date', 'before_or_equal:today'],
            'lines'              => ['required', 'array', 'min:1'],
            'lines.*.id'         => ['required', 'integer'],
            'lines.*.physical'   => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'lines.*.notes'      => ['nullable', 'string', 'max:255'],
        ], [
            'required'                 => ':Attribute wajib diisi.',
            'date'                     => 'Format tanggal tidak valid.',
            'before_or_equal'          => 'Tanggal tidak boleh lebih dari hari ini.',
            'lines.required'           => 'Data barang opname tidak ditemukan.',
            'lines.*.physical.integer' => 'Baris :position: stok fisik harus berupa angka.',
            'lines.*.physical.min'     => 'Baris :position: stok fisik tidak boleh negatif.',
            'lines.*.physical.max'     => 'Baris :position: stok fisik terlalu besar.',
            'lines.*.notes.max'        => 'Baris :position: keterangan maksimal :max karakter.',
        ], ['opname_date' => 'tanggal']);

        // Tahap 1: simpan isian (tersimpan sebagai draft walau penyelesaian nanti gagal)
        $opname = DB::transaction(function () use ($id, $request) {
            $opname = StockOpname::lockForUpdate()->findOrFail($id);
            abort_if($opname->status !== 'draft', 409, 'Opname sudah selesai dan tidak dapat diubah.');

            $input = collect($request->input('lines'))->keyBy('id');

            foreach ($opname->details as $d) {
                $line = $input->get($d->id);
                if (!$line) {
                    continue;
                }

                $physical = $line['physical'] ?? null;
                $d->update([
                    'physical_qty' => $physical === null ? null : (int) $physical,
                    'notes'        => $line['notes'] ?? null,
                ]);
            }

            $opname->update(['opname_date' => $request->opname_date]);

            return $opname;
        });

        if (!$final) {
            return redirect()->route('opnames.edit', $id)->with('success', 'Draft opname berhasil disimpan.');
        }

        // Tahap 2: selesaikan dan sesuaikan stok
        $changed = $this->finalize($id);

        AuditLogger::log('Stock Opname', 'Ubah', "Menyelesaikan opname {$opname->transaction_no}",
            ['Status' => 'Draft'], ['Status' => 'Selesai', 'Barang dengan selisih' => $changed]);

        return redirect()->route('opnames.index')
            ->with('success', "Stock opname {$opname->transaction_no} selesai. {$changed} barang disesuaikan.");
    }

    // Hapus draft (opname selesai tidak boleh dihapus)
    public function destroy(int $id)
    {
        $opname = StockOpname::findOrFail($id);

        if ($opname->status !== 'draft') {
            return back()->with('error', 'Hanya draft yang dapat dihapus. Opname yang sudah selesai tidak dapat dihapus.');
        }

        $old = ['No. Opname' => $opname->transaction_no, 'Gudang' => $opname->warehouse, 'Status' => 'Draft'];
        $opname->delete(); // detail ikut terhapus (cascade)

        AuditLogger::log('Stock Opname', 'Hapus', "Menghapus draft opname {$opname->transaction_no}", $old, null);

        return redirect()->route('opnames.index')->with('success', 'Draft opname berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // Bagian dalam
    // ------------------------------------------------------------------

    /**
     * Selesaikan opname: selisih = stok fisik - stok sistem (saat ini),
     * lalu stok disesuaikan dan dicatat sebagai mutasi "Penyesuaian".
     * Mengembalikan jumlah barang yang selisih.
     */
    private function finalize(int $id): int
    {
        return DB::transaction(function () use ($id) {
            $opname = StockOpname::lockForUpdate()->findOrFail($id);
            abort_if($opname->status !== 'draft', 409, 'Opname sudah selesai dan tidak dapat diubah.');

            $opname->load('details.item', 'details.location');

            // Pemeriksaan: semua stok fisik terisi, dan selisih wajib diberi keterangan
            $errors = [];
            foreach ($opname->details as $d) {
                $label = trim(($d->item?->code ?? '') . ' ' . ($d->item?->name ?? ''));

                if ($d->physical_qty === null) {
                    $errors[] = "{$label}: stok fisik belum diisi.";
                    continue;
                }

                $system = (int) Stock::where('item_id', $d->item_id)
                    ->where('location_id', $d->location_id)->lockForUpdate()->value('quantity');

                if ($d->physical_qty !== $system && blank($d->notes)) {
                    $errors[] = "{$label}: keterangan wajib diisi karena ada selisih.";
                }
            }

            if ($errors) {
                throw ValidationException::withMessages(['lines' => $errors]);
            }

            // Sesuaikan stok
            $changed = 0;
            foreach ($opname->details as $d) {
                $system = (int) Stock::where('item_id', $d->item_id)
                    ->where('location_id', $d->location_id)->value('quantity');
                $diff = $d->physical_qty - $system;

                if ($diff !== 0) {
                    StockService::apply(
                        $d->item_id, $d->location_id, $diff, 'adjustment', $opname->transaction_no,
                        'Penyesuaian opname' . ($d->notes ? " - {$d->notes}" : ''), $opname->opname_date
                    );
                    $changed++;
                }

                $d->update(['system_qty' => $system, 'difference' => $diff]);
            }

            $opname->update(['status' => 'final', 'difference_count' => $changed, 'finalized_at' => now()]);

            NotificationService::opnameFinished($opname, $changed);

            return $changed;
        });
    }

    // Baris opname untuk satu gudang: tiap barang per lokasi beserta stok sistemnya
    private function linesFor(string $warehouse)
    {
        $locationIds = Location::where('warehouse', $warehouse)->pluck('id');

        // Stok yang tercatat di gudang ini
        $lines = Stock::whereIn('location_id', $locationIds)
            ->whereHas('item')
            ->get(['item_id', 'location_id', 'quantity'])
            ->mapWithKeys(fn ($s) => [
                $s->item_id . '-' . $s->location_id => [
                    'item_id' => $s->item_id, 'location_id' => $s->location_id, 'system_qty' => (int) $s->quantity,
                ],
            ]);

        // Barang aktif yang lokasi utamanya di gudang ini walau stoknya belum tercatat
        Item::where('is_active', true)->whereIn('location_id', $locationIds)->get(['id', 'location_id'])
            ->each(function ($i) use ($lines) {
                $key = $i->id . '-' . $i->location_id;
                if (!$lines->has($key)) {
                    $lines->put($key, ['item_id' => $i->id, 'location_id' => $i->location_id, 'system_qty' => 0]);
                }
            });

        return $lines->values();
    }

    // Opname + detail, diurutkan menurut kode barang
    private function load(int $id): StockOpname
    {
        $opname = StockOpname::with(['user', 'details.item.unit', 'details.location'])->findOrFail($id);
        $opname->setRelation('details', $opname->details->sortBy(fn ($d) => $d->item?->code)->values());

        return $opname;
    }

    private function warehouses()
    {
        return Location::select('warehouse')->distinct()->orderBy('warehouse')->pluck('warehouse', 'warehouse');
    }
}