@extends('layouts.app')

@php
    $isEdit = $item->exists;
    $input  = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';

    // [nama field, label, teks awal, daftar pilihan]
    $selects = [
        ['category_id', 'Kategori', 'Pilih kategori', $categories],
        ['unit_id', 'Satuan', 'Pilih satuan', $units],
        ['supplier_id', 'Supplier', 'Pilih supplier', $suppliers],
        ['location_id', 'Lokasi Penyimpanan', 'Pilih gudang / rak', $locations],
    ];
@endphp

@section('title', $isEdit ? 'Ubah Barang' : 'Tambah Barang')
@section('breadcrumb', 'Beranda / Master Data / Barang / ' . ($isEdit ? 'Ubah' : 'Tambah'))

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('items.update', $item->id) : route('items.store') }}"
      x-data="{ loading: false, preview: '{{ $item->photo_url }}' }" @submit="loading = true"
      class="rounded-2xl bg-white p-6 shadow">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="flex flex-col gap-6 lg:flex-row">

        {{-- Foto barang --}}
        <div class="w-full lg:w-64">
            <div class="flex h-56 items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-indigo-200 bg-indigo-50">
                <img x-show="preview" x-cloak :src="preview" alt="Foto barang" class="h-full w-full object-cover">
                <span x-show="!preview" class="text-sm text-slate-400">Foto Barang</span>
            </div>
            <label class="mt-3 block cursor-pointer rounded-xl border border-slate-300 py-2.5 text-center text-sm font-semibold hover:bg-slate-50">
                Unggah Foto
                <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="hidden"
                       @change="preview = URL.createObjectURL($event.target.files[0])">
            </label>
            <p class="mt-1 text-xs text-slate-400">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
            @error('photo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Isian --}}
        <div class="grid flex-1 gap-5 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold">Kode Barang</label>
                <input type="text" value="{{ $item->code ?: $nextCode }}" readonly
                       class="{{ $input }} bg-slate-100 text-slate-500">
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold">Nama Barang <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $item->name) }}"
                       placeholder="Masukkan nama barang" class="{{ $input }}">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            @foreach ($selects as [$name, $label, $placeholder, $options])
                @php $isLocked = $isEdit && $name === 'location_id'; @endphp
                <div>
                    <label class="mb-1 block text-sm font-semibold">{{ $label }} <span class="text-red-500">*</span></label>
                    <select name="{{ $name }}" @disabled($isLocked)
                            class="{{ $input }} {{ $isLocked ? 'bg-slate-100 text-slate-500' : '' }}">
                        <option value="">{{ $placeholder }}</option>
                        @foreach ($options as $id => $text)
                            <option value="{{ $id }}" @selected((string) old($name, $item->{$name}) === (string) $id)>{{ $text }}</option>
                        @endforeach
                    </select>
                    @if ($isLocked)
                        <p class="mt-1 text-xs text-slate-400">Lokasi diubah lewat mutasi stok.</p>
                    @endif
                    @error($name) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach

            @if ($isEdit)
                {{-- Nonaktifkan barang (pengganti hapus jika sudah punya transaksi) --}}
                <div>
                    <label class="mb-1 block text-sm font-semibold">Status <span class="text-red-500">*</span></label>
                    <select name="is_active" class="{{ $input }}">
                        <option value="1" @selected((string) old('is_active', (int) $item->is_active) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('is_active', (int) $item->is_active) === '0')>Tidak Aktif</option>
                    </select>
                    @error('is_active') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @else
                <div>
                    <label class="mb-1 block text-sm font-semibold">Stok Awal <span class="text-red-500">*</span></label>
                    <input type="number" name="initial_stock" min="0" value="{{ old('initial_stock', 0) }}" class="{{ $input }}">
                    @error('initial_stock') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label class="mb-1 block text-sm font-semibold">Stok Minimum <span class="text-red-500">*</span></label>
                <input type="number" name="min_stock" min="0" value="{{ old('min_stock', $item->min_stock ?? 0) }}" class="{{ $input }}">
                @error('min_stock') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-semibold">Keterangan</label>
                <textarea name="description" rows="3" placeholder="Catatan tambahan (opsional)"
                          class="{{ $input }}">{{ old('description', $item->description) }}</textarea>
                @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
        <a href="{{ route('items.index') }}"
           class="rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold">Batal</a>
        <button type="submit" :disabled="loading"
                class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
            <span x-show="!loading">Simpan</span>
            <span x-show="loading" x-cloak>Menyimpan...</span>
        </button>
    </div>
</form>
@endsection