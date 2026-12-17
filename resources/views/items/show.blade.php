@extends('layouts.app')
@section('title', 'Detail Barang')
@section('breadcrumb', 'Beranda / Master Data / Barang / Detail')

@section('content')
@php
    $stock  = (int) ($item->stocks_sum_quantity ?? 0);
    $isLow  = $stock <= $item->min_stock;
    $rows   = [
        'Kode Barang'  => $item->code,
        'Nama Barang'  => $item->name,
        'Kategori'     => $item->category?->name,
        'Satuan'       => $item->unit?->name,
        'Supplier'     => $item->supplier?->name,
        'Lokasi'       => $item->location?->full_name,
        'Stok Saat Ini'=> $stock . ' ' . $item->unit?->name,
        'Stok Minimum' => $item->min_stock . ' ' . $item->unit?->name,
        'Keterangan'   => $item->description ?: '-',
    ];
@endphp

<div class="flex flex-col gap-6 lg:flex-row">
    {{-- Foto --}}
    <div class="w-full lg:w-64">
        <div class="flex h-56 items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-indigo-200 bg-indigo-50">
            @if ($item->photo_url)
                <img src="{{ $item->photo_url }}" alt="Foto {{ $item->name }}" class="h-full w-full object-cover">
            @else
                <span class="text-sm text-slate-400">Foto Barang</span>
            @endif
        </div>
    </div>

    <div class="flex-1">
        <div class="overflow-hidden rounded-2xl bg-white shadow">
            <table class="w-full text-left text-sm">
                @foreach ($rows as $label => $value)
                    <tr class="border-b border-slate-100 last:border-0">
                        <th class="w-48 bg-indigo-50/60 px-4 py-3 font-bold text-indigo-800">{{ $label }}</th>
                        <td class="px-4 py-3">
                            {{ $value ?? '-' }}
                            @if ($label === 'Stok Saat Ini')
                                <span class="ml-2 rounded-full px-3 py-0.5 text-xs font-bold {{ $isLow ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $isLow ? 'Minimum' : 'Aman' }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr>
                    <th class="w-48 bg-indigo-50/60 px-4 py-3 font-bold text-indigo-800">Status</th>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-3 py-0.5 text-xs font-bold {{ $item->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                            {{ $item->is_active ? 'Aktif' : 'Tidak Aktif' }}
                        </span>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Stok per lokasi --}}
        @if ($item->stocks->count())
            <h2 class="mb-2 mt-6 font-bold">Stok per Lokasi</h2>
            <div class="overflow-hidden rounded-2xl bg-white shadow">
                <table class="w-full text-left text-sm">
                    <thead class="bg-indigo-50 text-indigo-800">
                        <tr><th class="px-4 py-2 font-bold">Lokasi</th><th class="px-4 py-2 font-bold">Stok</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($item->stocks as $s)
                            <tr>
                                <td class="px-4 py-2">{{ $s->location?->full_name }}</td>
                                <td class="px-4 py-2">{{ $s->quantity }} {{ $item->unit?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="mt-4 flex gap-3">
            @if (auth()->user()->canAccess('items', 'update'))
                <a href="{{ route('items.edit', $item->id) }}"
                   class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Ubah</a>
            @endif
            <a href="{{ route('items.index') }}"
               class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Kembali</a>
        </div>
    </div>
</div>
@endsection