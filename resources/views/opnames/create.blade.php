@extends('layouts.app')
@section('title', 'Buat Stock Opname')
@section('breadcrumb', 'Beranda / Stok / Stock Opname / Buat')

@section('content')
@php $input = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500'; @endphp

<form method="POST" action="{{ route('opnames.store') }}" x-data="{ loading: false }" @submit="loading = true"
      class="max-w-2xl rounded-2xl bg-white p-6 shadow">
    @csrf

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-semibold">No. Opname</label>
            <input type="text" value="{{ $number }}" readonly class="{{ $input }} bg-indigo-50 font-bold text-indigo-700">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Tanggal <span class="text-red-500">*</span></label>
            <input type="date" name="opname_date" max="{{ now()->format('Y-m-d') }}"
                   value="{{ old('opname_date', now()->format('Y-m-d')) }}" class="{{ $input }}">
            @error('opname_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Gudang <span class="text-red-500">*</span></label>
            <select name="warehouse" class="{{ $input }}">
                <option value="">Pilih gudang</option>
                @foreach ($warehouses as $w)
                    <option value="{{ $w }}" @selected(old('warehouse') === $w)>{{ $w }}</option>
                @endforeach
            </select>
            @error('warehouse') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Penanggung Jawab</label>
            <input type="text" value="{{ auth()->user()->name }}" readonly class="{{ $input }} bg-slate-100 text-slate-500">
        </div>
    </div>

    <p class="mt-4 text-xs text-slate-400">
        Daftar barang diambil dari stok gudang yang dipilih. Stok fisik diisi pada langkah berikutnya.
    </p>

    <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
        <a href="{{ route('opnames.index') }}" class="rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold">Batal</a>
        <button type="submit" :disabled="loading"
                class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
            <span x-show="!loading">Mulai Opname</span>
            <span x-show="loading" x-cloak>Memproses...</span>
        </button>
    </div>
</form>
@endsection