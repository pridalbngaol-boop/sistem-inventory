@extends('layouts.app')
@section('title', 'Manajemen Stok')
@section('breadcrumb', 'Beranda / Stok / Mutasi Stok')

@section('content')
@php
    $me    = auth()->user();
    $input = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
    $badge = [
        'initial'      => 'bg-slate-100 text-slate-700',
        'in'           => 'bg-emerald-100 text-emerald-700',
        'out'          => 'bg-rose-100 text-rose-700',
        'adjustment'   => 'bg-amber-100 text-amber-700',
        'transfer_in'  => 'bg-sky-100 text-sky-700',
        'transfer_out' => 'bg-sky-100 text-sky-700',
    ];
@endphp

@include('stocks._tabs')

<form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
    <input type="date" name="from" value="{{ request('from') }}" class="{{ $input }}">
    <span class="text-sm">s/d</span>
    <input type="date" name="to" value="{{ request('to') }}" class="{{ $input }}">

    <select name="type" class="{{ $input }}">
        <option value="">Semua Jenis Mutasi</option>
        @foreach ($typeFilters as $key => $label)
            <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
        @endforeach
    </select>

    <button type="submit"
            class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg">Tampilkan</button>

    @if ($me->canAccess('stocks', 'create'))
        <a href="{{ route('stocks.transfer') }}"
           class="ml-auto rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">+ Mutasi Antar Lokasi</a>
    @endif
</form>

<div class="overflow-x-auto rounded-2xl bg-white shadow">
    <table class="w-full text-left text-sm">
        <thead class="bg-indigo-50 text-indigo-800">
            <tr>
                <th class="px-4 py-3 font-bold">Tanggal</th>
                <th class="px-4 py-3 font-bold">Kode</th>
                <th class="px-4 py-3 font-bold">Nama Barang</th>
                <th class="px-4 py-3 font-bold">Lokasi</th>
                <th class="px-4 py-3 font-bold">Jenis</th>
                <th class="px-4 py-3 font-bold">Jumlah</th>
                <th class="px-4 py-3 font-bold">No. Referensi</th>
                <th class="px-4 py-3 font-bold">Petugas</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($movements as $m)
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-3">{{ $m->movement_date?->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $m->item?->code ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $m->item?->name ?? '-' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $m->location?->full_name ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold {{ $badge[$m->type] ?? 'bg-slate-100 text-slate-700' }}">
                            {{ $types[$m->type] ?? $m->type }}
                        </span>
                    </td>
                    <td class="px-4 py-3 font-bold {{ $m->quantity > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $m->reference_no ?? '-' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $m->user?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-10 text-center text-slate-400">Belum ada mutasi stok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
    <span>Menampilkan {{ $movements->firstItem() ?? 0 }}-{{ $movements->lastItem() ?? 0 }} dari {{ $movements->total() }} mutasi</span>
    <div>{{ $movements->onEachSide(1)->links() }}</div>
</div>
@endsection