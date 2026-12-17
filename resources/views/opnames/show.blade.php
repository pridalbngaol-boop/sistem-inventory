@extends('layouts.app')
@section('title', 'Detail Stock Opname')
@section('breadcrumb', 'Beranda / Stok / Stock Opname / Detail')

@section('content')
@php
    $isDraft = $opname->status === 'draft';
    $summary = [
        'No. Opname'       => $opname->transaction_no,
        'Tanggal'          => $opname->opname_date->format('d/m/Y'),
        'Gudang'           => $opname->warehouse,
        'Penanggung Jawab' => $opname->user?->name ?? '-',
        'Jml Selisih'      => $isDraft ? '-' : $opname->difference_count . ' barang',
    ];
@endphp

<div class="max-w-5xl space-y-6">
    @if ($isDraft)
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Opname ini masih draft. Stok belum disesuaikan.
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            @foreach ($summary as $label => $value)
                <tr class="border-b border-slate-100">
                    <th class="w-56 bg-indigo-50/60 px-4 py-3 font-bold text-indigo-800">{{ $label }}</th>
                    <td class="px-4 py-3">{{ $value }}</td>
                </tr>
            @endforeach
            <tr>
                <th class="w-56 bg-indigo-50/60 px-4 py-3 font-bold text-indigo-800">Status</th>
                <td class="px-4 py-3">
                    <span class="rounded-full px-3 py-0.5 text-xs font-bold {{ $isDraft ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                        {{ $isDraft ? 'Draft' : 'Selesai' }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-indigo-50 text-indigo-800">
                <tr>
                    <th class="px-4 py-3 font-bold">Kode</th>
                    <th class="px-4 py-3 font-bold">Nama Barang</th>
                    <th class="px-4 py-3 font-bold">Lokasi</th>
                    <th class="px-4 py-3 font-bold">Stok Sistem</th>
                    <th class="px-4 py-3 font-bold">Stok Fisik</th>
                    <th class="px-4 py-3 font-bold">Selisih</th>
                    <th class="px-4 py-3 font-bold">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($opname->details as $d)
                    @php $diff = $d->difference; @endphp
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $d->item?->code }}</td>
                        <td class="px-4 py-3">{{ $d->item?->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $d->location?->full_name }}</td>
                        <td class="px-4 py-3">{{ $d->system_qty }} {{ $d->item?->unit?->name }}</td>
                        <td class="px-4 py-3">{{ $d->physical_qty ?? '-' }}</td>
                        <td class="px-4 py-3 font-bold {{ $diff > 0 ? 'text-emerald-600' : ($diff < 0 ? 'text-rose-600' : '') }}">
                            {{ $diff === null ? '-' : ($diff > 0 ? '+' . $diff : $diff) }}
                        </td>
                        <td class="px-4 py-3">{{ $d->notes ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap gap-3">
        <a href="{{ route('opnames.print', $opname->id) }}" target="_blank"
           class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Cetak</a>

        @if ($isDraft && auth()->user()->canAccess('opnames', 'update'))
            <a href="{{ route('opnames.edit', $opname->id) }}"
               class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg">Lanjutkan Opname</a>
        @endif

        <a href="{{ route('opnames.index') }}"
           class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Kembali</a>
    </div>
</div>
@endsection