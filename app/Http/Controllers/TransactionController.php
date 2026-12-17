<?php

namespace App\Http\Controllers;
use App\Services\NotificationService;
use App\Models\Item;
use App\Models\Location;
use App\Models\Stock;
use App\Services\AuditLogger;
use App\Services\StockService;
use App\Services\TransactionNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Controller induk untuk transaksi barang masuk dan keluar.
 * Controller turunan hanya mengatur label, field header, dan aturan validasinya.
 */
abstract class TransactionController extends Controller
{
    protected string $model;
    protected string $module;        // incoming | outgoing (juga nama hak akses & prefix route)
    protected string $table;
    protected string $prefix;        // BM | BK
    protected string $title;
    protected string $formTitle;
    protected string $indexTitle;
    protected string $moveType;      // in | out (jenis mutasi stok)
    protected string $moveLabel;     // teks keterangan di kartu stok
    protected int $direction;        // +1 menambah stok, -1 mengurangi stok
    protected bool $allowDraft = false;

    protected string $partyColumn;   // kolom pihak terkait (supplier_id | destination)
    protected string $partyLabel;
    protected string $partyShort;
    protected string $partyPlaceholder;
    protected string $refField;      // kolom nomor referensi (document_no | request_no)
    protected string $refLabel;
    protected string $refPlaceholder;
    protected bool $refRequired = false;
    protected string $notesLabel;
    protected string $notesPlaceholder;

    protected array $with = ['user'];
    protected array $headerFields = [];

    // Aturan validasi kolom header (berbeda tiap modul)
    abstract protected function headerRules(bool $final): array;

    // Pilihan dropdown pihak terkait [nilai => teks]
    abstract protected function partyOptions(bool $activeOnly = false): array;

    // Pemeriksaan stok sebelum disimpan final (barang keluar menimpa ini)
    protected function checkStock(Model $tx): void
    {
    }

    // ------------------------------------------------------------------
    // Riwayat transaksi
    // ------------------------------------------------------------------
    public function index(Request $request)
    {
        return view('transactions.index', [
            'records' => $this->filteredQuery($request)->paginate(10)->withQueryString(),
            'parties' => $this->partyOptions(),
            'cfg'     => $this->cfg(),
        ]);
    }

    // Ekspor riwayat (sesuai filter) ke CSV, bisa dibuka di Excel
    public function export(Request $request)
    {
        $records  = $this->filteredQuery($request)->get();
        $filename = $this->module . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar huruf terbaca benar di Excel
            fputcsv($out, ['No. Transaksi', 'Tanggal', $this->partyShort, 'Jml Item', 'Total Qty', 'Petugas', 'Status'], ';', '"', '\\');

            foreach ($records as $r) {
                fputcsv($out, [
                    $r->transaction_no,
                    $r->transaction_date->format('d/m/Y'),
                    $r->party_name,
                    $r->details_count,
                    (int) $r->details_sum_quantity,
                    $r->user?->name,
                    $r->status === 'final' ? 'Final' : 'Draft',
                ], ';', '"', '\\');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ------------------------------------------------------------------
    // Form tambah / lanjutkan draft
    // ------------------------------------------------------------------
    public function create()
    {
        return view('transactions.form', $this->formData(new $this->model));
    }

    public function store(Request $request)
    {
        $final = $this->isFinal($request);
        $data  = $this->validated($request, $final);

        // Header, detail, dan perubahan stok disimpan bersamaan (all or nothing)
        $tx = DB::transaction(function () use ($data, $final) {
            $tx = $this->model::create($data['header'] + [
                'transaction_no' => TransactionNumber::next($this->prefix, $this->table, true),
                'status'         => 'draft',
                'user_id'        => auth()->id(),
            ]);

            $this->saveDetails($tx, $data['rows']);

            if ($final) {
                $this->finalize($tx);
            }

            return $tx;
        });

        AuditLogger::log($this->title, 'Tambah',
            ($final ? 'Menyimpan ' : 'Menyimpan draft ') . $tx->transaction_no, null, $this->describe($tx));

        return redirect()->route("{$this->module}.index")->with('success',
            $final ? "{$this->title} {$tx->transaction_no} berhasil disimpan."
                   : "Draft {$tx->transaction_no} berhasil disimpan.");
    }

    public function edit(int $id)
    {
        $tx = $this->model::with('details')->findOrFail($id);

        if ($tx->status !== 'draft') {
            return redirect()->route("{$this->module}.show", $id)
                ->with('error', 'Transaksi final tidak dapat diubah.');
        }

        return view('transactions.form', $this->formData($tx));
    }

    public function update(Request $request, int $id)
    {
        $current = $this->model::findOrFail($id);

        if ($current->status !== 'draft') {
            return redirect()->route("{$this->module}.show", $id)
                ->with('error', 'Transaksi final tidak dapat diubah.');
        }

        $final = $this->isFinal($request);
        $data  = $this->validated($request, $final);
        $old   = $this->describe($current);

        $tx = DB::transaction(function () use ($id, $data, $final) {
            // Kunci baris agar draft tidak bisa difinalkan dua kali bersamaan
            $tx = $this->model::lockForUpdate()->findOrFail($id);
            abort_if($tx->status !== 'draft', 409, 'Transaksi sudah final dan tidak dapat diubah.');

            $tx->update($data['header']);
            $this->saveDetails($tx, $data['rows']);

            if ($final) {
                $this->finalize($tx);
            }

            return $tx;
        });

        AuditLogger::log($this->title, 'Ubah',
            ($final ? 'Memfinalkan ' : 'Mengubah draft ') . $tx->transaction_no, $old, $this->describe($tx->fresh()));

        return redirect()->route("{$this->module}.index")->with('success',
            $final ? "{$this->title} {$tx->transaction_no} berhasil disimpan."
                   : "Draft {$tx->transaction_no} berhasil diperbarui.");
    }

    // ------------------------------------------------------------------
    // Detail, cetak, hapus draft
    // ------------------------------------------------------------------
    public function show(int $id)
    {
        $tx = $this->model::with(['user', 'details.item.unit', 'details.location'])->findOrFail($id);

        return view('transactions.show', ['tx' => $tx, 'summary' => $this->summary($tx), 'cfg' => $this->cfg()]);
    }

    public function print(int $id)
    {
        $tx = $this->model::with(['user', 'details.item.unit', 'details.location'])->findOrFail($id);

        return view('transactions.print', ['tx' => $tx, 'summary' => $this->summary($tx), 'cfg' => $this->cfg()]);
    }

    public function destroy(int $id)
    {
        $tx = $this->model::findOrFail($id);

        // Transaksi final sudah mengubah stok, jadi tidak boleh dihapus
        if ($tx->status !== 'draft') {
            return back()->with('error', 'Hanya draft yang dapat dihapus. Transaksi final tidak dapat dihapus.');
        }

        $old = $this->describe($tx);
        $tx->delete(); // detail ikut terhapus (cascade)

        AuditLogger::log($this->title, 'Hapus', "Menghapus draft {$tx->transaction_no}", $old, null);

        return redirect()->route("{$this->module}.index")->with('success', 'Draft berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // Bagian dalam
    // ------------------------------------------------------------------

    // Simpan final jika tombol "Simpan Transaksi" ditekan (atau modul tanpa draft)
    private function isFinal(Request $request): bool
    {
        return !$this->allowDraft || $request->input('action') !== 'draft';
    }

    // Query riwayat + filter tanggal, pihak terkait, dan status
    protected function filteredQuery(Request $request)
    {
        $query = $this->model::with($this->with)->withCount('details')->withSum('details', 'quantity');

        if ($request->filled('from')) {
            $query->whereDate('transaction_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('transaction_date', '<=', $request->to);
        }
        if ($request->filled('party')) {
            $query->where($this->partyColumn, $request->party);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query->orderByDesc('transaction_date')->orderByDesc('id');
    }

    // Validasi header + baris barang, pesan berbahasa Indonesia
    protected function validated(Request $request, bool $final): array
    {
        $rules = $this->headerRules($final) + [
            'transaction_date'   => ['required', 'date', 'before_or_equal:today'],
            'rows'               => ['required', 'array', 'min:1', 'max:50'],
            'rows.*.item_id'     => ['required', Rule::exists('items', 'id')->whereNull('deleted_at')->where('is_active', 1)],
            'rows.*.location_id' => ['required', Rule::exists('locations', 'id')->whereNull('deleted_at')],
            'rows.*.quantity'    => ['required', 'integer', 'min:1', 'max:1000000'],
        ];

        $messages = [
            'required'        => ':Attribute wajib diisi.',
            'exists'          => ':Attribute tidak valid.',
            'in'              => ':Attribute tidak valid.',
            'max'             => ':Attribute maksimal :max karakter.',
            'date'            => 'Format tanggal tidak valid.',
            'before_or_equal' => 'Tanggal tidak boleh lebih dari hari ini.',
            'rows.required'   => 'Minimal satu barang harus diisi.',
            'rows.min'        => 'Minimal satu barang harus diisi.',
            'rows.max'        => 'Maksimal :max baris barang.',
            'rows.*.item_id.required'     => 'Baris :position: barang wajib dipilih.',
            'rows.*.item_id.exists'       => 'Baris :position: barang tidak valid atau tidak aktif.',
            'rows.*.location_id.required' => 'Baris :position: lokasi wajib dipilih.',
            'rows.*.location_id.exists'   => 'Baris :position: lokasi tidak valid.',
            'rows.*.quantity.required'    => 'Baris :position: jumlah wajib diisi.',
            'rows.*.quantity.integer'     => 'Baris :position: jumlah harus berupa angka.',
            'rows.*.quantity.min'         => 'Baris :position: jumlah minimal 1.',
            'rows.*.quantity.max'         => 'Baris :position: jumlah terlalu besar.',
        ];

        $attributes = [
            'transaction_date' => 'tanggal',
            $this->partyColumn => strtolower($this->partyShort),
            $this->refField    => strtolower($this->refLabel),
            'notes'            => strtolower($this->notesLabel),
        ];

        $valid = $request->validate($rules, $messages, $attributes);

        return [
            'header' => Arr::only($valid, array_merge(['transaction_date'], $this->headerFields)),
            'rows'   => $this->mergeRows($valid['rows']),
        ];
    }

    // Baris dengan barang + lokasi yang sama digabung (jumlahnya dijumlahkan)
    private function mergeRows(array $rows): array
    {
        return collect($rows)
            ->groupBy(fn ($r) => $r['item_id'] . '-' . $r['location_id'])
            ->map(fn ($group) => [
                'item_id'     => (int) $group->first()['item_id'],
                'location_id' => (int) $group->first()['location_id'],
                'quantity'    => $group->sum(fn ($r) => (int) $r['quantity']),
            ])
            ->values()
            ->all();
    }

    private function saveDetails(Model $tx, array $rows): void
    {
        $tx->details()->delete();
        $tx->details()->createMany($rows);
    }

    // Finalkan: periksa stok, ubah stok per baris, lalu tandai final
    protected function finalize(Model $tx): void
    {
        $tx->load('details.item', 'details.location');

        $this->checkStock($tx);

        foreach ($tx->details as $d) {
            StockService::apply(
                $d->item_id, $d->location_id, $this->direction * $d->quantity, $this->moveType,
                $tx->transaction_no, "{$this->moveLabel} - {$tx->party_name}", $tx->transaction_date
            );
        }

              $tx->update(['status' => 'final']);

        // Notifikasi transaksi tersimpan (tampil di header dan halaman Notifikasi)
        NotificationService::transactionSaved($tx, $this->module);
    }
    

    // Data untuk form (dropdown, nomor, baris awal)
    protected function formData(Model $tx): array
    {
        $items     = Item::where('is_active', true)->with('unit')->orderBy('code')->get();
        $locations = Location::orderBy('warehouse')->orderBy('rack')->get()->pluck('full_name', 'id');

        // Baris awal: dari input sebelumnya (validasi gagal), dari draft, atau satu baris kosong
        $source = old('rows', $tx->exists
            ? $tx->details->map(fn ($d) => [
                'item_id' => $d->item_id, 'location_id' => $d->location_id, 'quantity' => $d->quantity,
            ])->all()
            : []);

        $rows = collect($source)->map(fn ($r) => [
            'item_id'     => (string) ($r['item_id'] ?? ''),
            'location_id' => (string) ($r['location_id'] ?? ''),
            'quantity'    => (string) ($r['quantity'] ?? ''),
        ])->values()->all();

        // Stok per barang + lokasi (untuk peringatan di form barang keluar)
        $stocks = $this->moveType === 'out'
            ? Stock::all()->mapWithKeys(fn ($s) => [$s->item_id . '-' . $s->location_id => $s->quantity])
            : [];

        return [
            'tx'        => $tx,
            'cfg'       => $this->cfg(),
            'items'     => $items,
            'locations' => $locations,
            'parties'   => $this->partyOptions(true),
            'number'    => $tx->exists
                ? $tx->transaction_no
                : TransactionNumber::next($this->prefix, $this->table) . ' (otomatis)',
            'js' => [
                'mode'   => $this->moveType,
                'items'  => $items->map(fn ($i) => [
                    'id' => (string) $i->id, 'code' => $i->code, 'name' => $i->name,
                    'unit' => $i->unit?->name, 'location_id' => (string) $i->location_id,
                ])->values(),
                'stocks' => $stocks,
                'rows'   => $rows,
            ],
        ];
    }

    // Ringkasan header untuk halaman detail dan cetak
    protected function summary(Model $tx): array
    {
        return [
            'No. Transaksi'  => $tx->transaction_no,
            'Tanggal'        => $tx->transaction_date->format('d/m/Y'),
            $this->partyShort => $tx->party_name ?? '-',
            $this->refLabel  => $tx->{$this->refField} ?: '-',
            'Petugas'        => $tx->user?->name ?? '-',
            'Status'         => $tx->status === 'final' ? 'Final' : 'Draft',
            $this->notesLabel => $tx->notes ?: '-',
        ];
    }

    // Data ringkas untuk audit log
    protected function describe(Model $tx): array
    {
        $tx->loadMissing('details.item');

        return [
            'No. Transaksi'   => $tx->transaction_no,
            'Tanggal'         => $tx->transaction_date->format('d/m/Y'),
            $this->partyShort => $tx->party_name,
            'Status'          => $tx->status === 'final' ? 'Final' : 'Draft',
            'Barang'          => $tx->details
                ->map(fn ($d) => ($d->item?->code ?? '?') . ' x ' . $d->quantity)->implode(', '),
        ];
    }

    // Konfigurasi yang dikirim ke tampilan
    protected function cfg(): array
    {
        return [
            'module'           => $this->module,
            'title'            => $this->title,
            'formTitle'        => $this->formTitle,
            'indexTitle'       => $this->indexTitle,
            'mode'             => $this->moveType,
            'allowDraft'       => $this->allowDraft,
            'partyColumn'      => $this->partyColumn,
            'partyLabel'       => $this->partyLabel,
            'partyShort'       => $this->partyShort,
            'partyPlaceholder' => $this->partyPlaceholder,
            'refField'         => $this->refField,
            'refLabel'         => $this->refLabel,
            'refPlaceholder'   => $this->refPlaceholder,
            'refRequired'      => $this->refRequired,
            'notesLabel'       => $this->notesLabel,
            'notesPlaceholder' => $this->notesPlaceholder,
        ];
    }
}