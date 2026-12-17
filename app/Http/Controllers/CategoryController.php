<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Validation\Rule;

class CategoryController extends MasterController
{
    protected string $model = Category::class;
    protected string $module = 'categories';
    protected string $title = 'Kategori Barang';
    protected string $label = 'kategori';
    protected string $codePrefix = 'KT';
    protected array $searchable = ['code', 'name'];
    protected array $withCount = ['items'];

    protected array $columns = [
       ['Kode', 'code'],
    ['Nama Kategori', 'name'],
    ['Deskripsi', 'description'],
    ['Jml Barang', 'items_count'],
];

    protected array $fields = [
        ['name' => 'name', 'label' => 'Nama Kategori', 'required' => true, 'placeholder' => 'Masukkan nama kategori'],
        ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'placeholder' => 'Deskripsi kategori (opsional)'],
    ];

    protected function rules(?int $id = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100',
                Rule::unique('categories', 'name')->ignore($id)->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
    protected function cannotDelete($record): ?string
{
    return $record->items()->exists()
        ? 'Kategori masih dipakai oleh barang dan tidak dapat dihapus.'
        : null;
}
}