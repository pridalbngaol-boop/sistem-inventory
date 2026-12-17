<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
{
    // Hak akses sudah dijaga middleware di route
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');                 // ada saat ubah, kosong saat tambah
        $exists = fn (string $table) => Rule::exists($table, 'id')->whereNull('deleted_at');

        $rules = [
            'name' => ['required', 'string', 'max:150',
                Rule::unique('items', 'name')->ignore($id)->whereNull('deleted_at')],
            'category_id' => ['required', $exists('categories')],
            'unit_id'     => ['required', $exists('units')],
            'supplier_id' => ['required', $exists('suppliers')],
            'min_stock'   => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'photo'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($id) {
            // Saat ubah: status boleh diubah, lokasi & stok tidak
            $rules['is_active'] = ['required', 'in:0,1'];
        } else {
            // Saat tambah: lokasi dan stok awal wajib
            $rules['location_id']   = ['required', $exists('locations')];
            $rules['initial_stock'] = ['required', 'integer', 'min:0'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'required'  => ':Attribute wajib diisi.',
            'unique'    => ':Attribute sudah digunakan.',
            'max'       => ':Attribute maksimal :max karakter.',
            'integer'   => ':Attribute harus berupa angka.',
            'min'       => ':Attribute minimal :min.',
            'exists'    => ':Attribute tidak valid.',
            'in'        => ':Attribute tidak valid.',
            'image'     => ':Attribute harus berupa gambar.',
            'mimes'     => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'          => 'nama barang',
            'category_id'   => 'kategori',
            'unit_id'       => 'satuan',
            'supplier_id'   => 'supplier',
            'location_id'   => 'lokasi penyimpanan',
            'initial_stock' => 'stok awal',
            'min_stock'     => 'stok minimum',
            'description'   => 'keterangan',
            'photo'         => 'foto barang',
            'is_active'     => 'status',
        ];
    }
}