<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Validation\Rule;

class UnitController extends MasterController
{
    protected string $model = Unit::class;
    protected string $module = 'units';
    protected string $title = 'Satuan Barang';
    protected string $label = 'satuan';
    protected string $codePrefix = 'ST';
    protected array $searchable = ['code', 'name', 'symbol'];

    protected array $columns = [
        ['Kode', 'code'],
        ['Nama Satuan', 'name'],
        ['Simbol', 'symbol'],
        ['Keterangan', 'description'],
    ];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nama Satuan', 'required' => true, 'placeholder' => 'Contoh: Pieces'],
        ['name' => 'symbol', 'label' => 'Simbol', 'required' => true, 'placeholder' => 'Contoh: pcs'],
        ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'placeholder' => 'Keterangan (opsional)'],
    ];

    protected function rules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100',
                Rule::unique('units', 'name')->ignore($id)->whereNull('deleted_at')],
            'symbol'      => ['required', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    
    }
    protected function cannotDelete($record): ?string
{
    return $record->items()->exists()
        ? 'Satuan masih dipakai oleh barang dan tidak dapat dihapus.'
        : null;
}
}