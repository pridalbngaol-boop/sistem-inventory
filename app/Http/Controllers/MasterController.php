<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;

/**
 * Controller induk untuk modul master data sederhana
 * (kategori, satuan, supplier, lokasi). Modul turunan hanya
 * mengatur properti dan aturan validasinya.
 */
abstract class MasterController extends Controller
{
    protected string $model;        // class model
    protected string $module;       // nama modul = prefix route = nama hak akses
    protected string $title;        // judul halaman
    protected string $label;        // nama singkat, mis. "kategori"
    protected string $codePrefix;   // awalan kode, mis. "KT"
    protected array $columns = [];  // kolom tabel: [label, field, (tipe)]
    protected array $fields = [];   // isian form
    protected array $searchable = ['name'];
    protected array $withCount = [];   // relasi yang dihitung (mis. jumlah barang)

    // Aturan validasi tiap modul
    abstract protected function rules(?int $id = null): array;

    // Filter dropdown tambahan (opsional)
    protected function filters(): array
    {
        return [];
    }

    // Isi pesan jika data tidak boleh dihapus (null = boleh)
    protected function cannotDelete($record): ?string
    {
        return null;
    }

    // Daftar data: cari, filter, pagination
    public function index(Request $request)
    {
        $query = $this->model::query()->withCount($this->withCount);

        if ($search = $request->q) {
            $query->where(function ($q) use ($search) {
                foreach ($this->searchable as $col) {
                    $q->orWhere($col, 'like', "%{$search}%");
                }
            });
        }

        foreach ($this->filters() as $f) {
            $value = $request->input($f['name']);
            if ($value !== null && $value !== '') {
                $query->where($f['column'], $value);
            }
        }

        $records = $query->orderBy('id')->paginate(10)->withQueryString();

        return view('master.index', [
            'records' => $records,
            'filters' => $this->filters(),
            'cfg'     => $this->cfg(),
        ]);
    }

    public function create()
    {
        return view('master.form', [
            'record'   => new $this->model,
            'nextCode' => $this->nextCode(),
            'cfg'      => $this->cfg(),
        ]);
    }

    public function store(Request $request)
    {
        $data         = $this->validated($request);
        $data['code'] = $this->nextCode();

        $record = $this->model::create($data);

        AuditLogger::log($this->title, 'Tambah', "Menambah {$record->code}", null, $record->toArray());

        return redirect()->route("{$this->module}.index")
            ->with('success', ucfirst($this->label) . ' berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        return view('master.form', [
            'record'   => $this->model::findOrFail($id),
            'nextCode' => null,
            'cfg'      => $this->cfg(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $record = $this->model::findOrFail($id);
        $old    = $record->toArray();

        $record->update($this->validated($request, $id));

        AuditLogger::log($this->title, 'Ubah', "Mengubah {$record->code}", $old, $record->fresh()->toArray());

        return redirect()->route("{$this->module}.index")
            ->with('success', ucfirst($this->label) . ' berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $record = $this->model::findOrFail($id);

        if ($message = $this->cannotDelete($record)) {
            return back()->with('error', $message);
        }

        $old = $record->toArray();
        $record->delete(); // soft delete

        AuditLogger::log($this->title, 'Hapus', "Menghapus {$record->code}", $old, null);

        return redirect()->route("{$this->module}.index")
            ->with('success', ucfirst($this->label) . ' berhasil dihapus.');
    }

    // Kode otomatis berikutnya, mis. KT-07
    protected function nextCode(): string
    {
        $next = ((int) $this->model::withTrashed()->max('id')) + 1;

        return sprintf('%s-%02d', $this->codePrefix, $next);
    }

    // Validasi dengan pesan berbahasa Indonesia
    protected function validated(Request $request, ?int $id = null): array
    {
        $attributes = collect($this->fields)
            ->mapWithKeys(fn ($f) => [$f['name'] => strtolower($f['label'])])
            ->all();

        $messages = [
            'required' => ':Attribute wajib diisi.',
            'unique'   => ':Attribute sudah digunakan.',
            'email'    => 'Format :attribute tidak valid.',
            'max'      => ':Attribute maksimal :max karakter.',
            'integer'  => ':Attribute harus berupa angka.',
            'min'      => ':Attribute minimal :min.',
            'in'       => ':Attribute tidak valid.',
        ];

        return $request->validate($this->rules($id), $messages, $attributes);
    }

    // Konfigurasi yang dikirim ke tampilan
    protected function cfg(): array
    {
        return [
            'title'      => $this->title,
            'label'      => $this->label,
            'module'     => $this->module,
            'breadcrumb' => 'Beranda / Master Data',
            'columns'    => $this->columns,
            'fields'     => $this->fields,
        ];
    }
}