<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Validation\Rule;

class SupplierController extends MasterController
{
    protected string $model = Supplier::class;
    protected string $module = 'suppliers';
    protected string $title = 'Data Supplier';
    protected string $label = 'supplier';
    protected string $codePrefix = 'SP';
    protected array $searchable = ['code', 'name', 'contact_person', 'email'];

    protected array $columns = [
        ['Kode', 'code'],
        ['Nama Supplier', 'name'],
        ['Telepon', 'phone'],
        ['Email', 'email'],
        ['Kontak Person', 'contact_person'],
        ['Status', 'is_active', 'status'],
    ];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nama Supplier', 'required' => true, 'placeholder' => 'Masukkan nama supplier'],
        ['name' => 'phone', 'label' => 'Telepon', 'required' => true, 'placeholder' => '021-xxxxxxx'],
        ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'placeholder' => 'supplier@email.com'],
        ['name' => 'contact_person', 'label' => 'Kontak Person', 'required' => true, 'placeholder' => 'Nama kontak'],
        ['name' => 'is_active', 'label' => 'Status', 'type' => 'select', 'required' => true,
            'options' => [1 => 'Aktif', 0 => 'Tidak Aktif']],
        ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'placeholder' => 'Alamat lengkap supplier'],
    ];

    protected function filters(): array
    {
        return [[
            'name' => 'status', 'label' => 'Semua Status', 'column' => 'is_active',
            'options' => ['1' => 'Aktif', '0' => 'Tidak Aktif'],
        ]];
    }

    protected function rules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:150',
                Rule::unique('suppliers', 'name')->ignore($id)->whereNull('deleted_at')],
            'phone'          => ['required', 'string', 'max:30'],
            'email'          => ['required', 'email', 'max:100'],
            'contact_person' => ['required', 'string', 'max:100'],
            'is_active'      => ['required', 'in:0,1'],
            'address'        => ['nullable', 'string', 'max:500'],
        ];
    }
    protected function cannotDelete($record): ?string
{
    return $record->items()->exists()
        ? 'Supplier masih dipakai oleh barang dan tidak dapat dihapus.'
        : null;
}
}