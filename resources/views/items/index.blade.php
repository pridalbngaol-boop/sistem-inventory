@extends('layouts.app')
@section('title', 'Master Data Barang')
@section('breadcrumb', 'Beranda / Master Data / Barang')

@section('content')
@php
    $user  = auth()->user();
    $input = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

{{-- Pencarian, filter, tombol tambah --}}
<form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama barang..."
           class="{{ $input }} w-64">

    <select name="category_id" onchange="this.form.submit()" class="{{ $input }}">
        <option value="">Semua Kategori</option>
        @foreach ($categories as $id => $name)
            <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
        @endforeach
    </select>

    <select name="location_id" onchange="this.form.submit()" class="{{ $input }}">
        <option value="">Semua Lokasi</option>
        @foreach ($locations as $id => $name)
            <option value="{{ $id }}" @selected((string) request('location_id') === (string) $id)>{{ $name }}</option>
        @endforeach
    </select>

    <button type="submit"
            class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Cari</button>

    @if ($user->canAccess('items', 'create'))
        <a href="{{ route('items.create') }}"
           class="ml-auto rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg">
            + Tambah Barang
        </a>
    @endif
</form>

{{-- Tabel barang --}}
<div class="overflow-x-auto rounded-2xl bg-white shadow">
    <table class="w-full text-left text-sm">
        <thead class="bg-indigo-50 text-indigo-800">
            <tr>
                <th class="px-4 py-3 font-bold">Kode</th>
                <th class="px-4 py-3 font-bold">Nama Barang</th>
                <th class="px-4 py-3 font-bold">Kategori</th>
                <th class="px-4 py-3 font-bold">Satuan</th>
                <th class="px-4 py-3 font-bold">Stok</th>
                <th class="px-4 py-3 font-bold">Lokasi</th>
                <th class="px-4 py-3 font-bold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($items as $item)
                @php $stock = (int) ($item->stocks_sum_quantity ?? 0); @endphp
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-3">{{ $item->code }}</td>
                    <td class="px-4 py-3">
                        {{ $item->name }}
                        @unless ($item->is_active)
                            <span class="ml-1 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700">Nonaktif</span>
                        @endunless
                    </td>
                    <td class="px-4 py-3">{{ $item->category?->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $item->unit?->name ?? '-' }}</td>
                    {{-- Merah jika stok <= stok minimum --}}
                    <td class="px-4 py-3 {{ $stock <= $item->min_stock ? 'font-bold text-red-600' : '' }}">{{ $stock }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $item->location?->full_name ?? '-' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">
                        <a href="{{ route('items.show', $item->id) }}"
                           class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Detail</a>

                        @if ($user->canAccess('items', 'update'))
                            <a href="{{ route('items.edit', $item->id) }}"
                               class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Ubah</a>
                        @endif

                        @if ($user->canAccess('items', 'delete'))
                            @php
                                $payload = [
                                    'title'       => 'Konfirmasi Hapus',
                                    'message'     => 'Hapus data barang ini? Data yang dihapus tidak dapat dikembalikan.',
                                    'confirmText' => 'Ya, Hapus',
                                    'action'      => route('items.destroy', $item->id),
                                    'method'      => 'DELETE',
                                    'danger'      => true,
                                ];
                            @endphp
                            <button type="button" @click='$dispatch("confirm-open", @json($payload, JSON_HEX_APOS))'
                                    class="rounded-full border border-red-200 bg-red-50 px-4 py-1.5 text-xs font-bold text-red-600">Hapus</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada data barang.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
    <span>Menampilkan {{ $items->firstItem() ?? 0 }}-{{ $items->lastItem() ?? 0 }} dari {{ number_format($items->total(), 0, ',', '.') }} barang</span>
    <div>{{ $items->onEachSide(1)->links() }}</div>
</div>
@endsection