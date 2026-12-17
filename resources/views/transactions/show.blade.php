@extends('layouts.app')
@section('title', 'Detail ' . $cfg['title'])
@section('breadcrumb', 'Beranda / Transaksi / ' . $cfg['title'] . ' / Detail')

@section('content')
@php $module = $cfg['module']; @endphp

<div class="max-w-4xl space-y-6">
    {{-- Ringkasan --}}
    <div class="overflow-hidden rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            @foreach ($summary as $label => $value)
                <tr class="border-b border-slate-100 last:border-0">
                    <th class="w-56 bg-indigo-50/60 px-4 py-3 font-bold text-indigo-800">{{ $label }}</th>
                    <td class="px-4 py-3">
                        @if ($label === 'Status')
                            <span class="rounded-full px-3 py-0.5 text-xs font-bold {{ $value === 'Final' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $value }}</span>
                        @else
                            {{ $value }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    </div>

    {{-- Detail barang --}}
    <div class="overflow-x-auto rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-indigo-50 text-indigo-800">
                <tr>
                    <th class="px-4 py-3 font-bold">No</th>
                    <th class="px-4 py-3 font-bold">Kode</th>
                    <th class="px-4 py-3 font-bold">Nama Barang</th>
                    <th class="px-4 py-3 font-bold">Lokasi</th>
                    <th class="px-4 py-3 font-bold">Jumlah</th>
                    <th class="px-4 py-3 font-bold">Satuan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($tx->details as $d)
                    <tr>
                        <td class="px-4 py-3">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3">{{ $d->item?->code }}</td>
                        <td class="px-4 py-3">{{ $d->item?->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $d->location?->full_name }}</td>
                        <td class="px-4 py-3">{{ $d->quantity }}</td>
                        <td class="px-4 py-3">{{ $d->item?->unit?->name }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-slate-50 font-bold">
                <tr>
                    <td colspan="4" class="px-4 py-3 text-right">Total</td>
                    <td class="px-4 py-3">{{ $tx->details->sum('quantity') }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="flex flex-wrap gap-3">
        <a href="{{ route($module . '.print', $tx->id) }}" target="_blank"
           class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Cetak</a>

        @if ($tx->status === 'draft' && auth()->user()->canAccess($module, 'update'))
            <a href="{{ route($module . '.edit', $tx->id) }}"
               class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg">Lanjutkan Draft</a>
        @endif

        <a href="{{ route($module . '.index') }}"
           class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Kembali</a>
    </div>
</div>
@endsection