<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Validation\Rule;

class LocationController extends MasterController
{
    protected string $model = Location::class;
    protected string $module = 'locations';
    protected string $title = 'Data Lokasi / Gudang';
    protected string $label = 'lokasi';
    protected string $codePrefix = 'LK';
    protected array $searchable = ['code', 'warehouse', 'rack'];

    protected array $columns = [
        ['Kode', 'code'],
        ['Gudang', 'warehouse'],
        ['Rak', 'rack'],
        ['Kapasitas', 'capacity'],
        ['Keterangan', 'description'],
    ];

    protected array $fields = [
        ['name' => 'warehouse', 'label' => 'Gudang', 'required' => true, 'placeholder' => 'Contoh: Gudang A'],
        ['name' => 'rack', 'label' => 'Rak', 'required' => true, 'placeholder' => 'Contoh: Rak 4'],
        ['name' => 'capacity', 'label' => 'Kapasitas', 'type' => 'number', 'required' => true, 'placeholder' => '0'],
        ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'placeholder' => 'Keterangan lokasi (opsional)'],
    ];

    // Filter gudang diambil dari data yang ada
    protected function filters(): array
    {
        return [[
            'name' => 'warehouse', 'label' => 'Semua Gudang', 'column' => 'warehouse',
            'options' => Location::orderBy('warehouse')->distinct()->pluck('warehouse', 'warehouse')->all(),
        ]];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'warehouse' => ['required', 'string', 'max:100'],
            // Nama rak tidak boleh kembar dalam satu gudang
            'rack' => ['required', 'string', 'max:50',
                Rule::unique('locations', 'rack')->ignore($id)
                    ->where('warehouse', request('warehouse'))->whereNull('deleted_at')],
            'capacity'    => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
    protected function cannotDelete($record): ?string
{
    return $record->items()->exists()
        ? 'Lokasi masih dipakai oleh barang dan tidak dapat dihapus.'
        : null;
}
}