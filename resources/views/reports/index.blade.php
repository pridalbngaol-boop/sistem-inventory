@extends('layouts.app')
@section('title', 'Laporan')
@section('breadcrumb', 'Beranda / Laporan')

@section('content')
@php
    $input = 'w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';

    // Parameter filter yang dibawa ke tombol Cetak, PDF, dan Excel
    $query = array_filter($f, fn ($v) => $v !== null && $v !== '');

    $statusClass = [
        'Aman'    => 'bg-emerald-100 text-emerald-700',
        'Minimum' => 'bg-rose-500 text-white',
        'Habis'   => 'bg-red-700 text-white',
    ];
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-5 lg:grid-cols-[20rem_1fr]">

    {{-- Filter laporan --}}
    <form method="GET" action="{{ route('reports.index') }}" x-data="{ loading: false }" @submit="loading = true"
          class="h-fit space-y-4 rounded-2xl bg-white p-5 shadow">
        <h2 class="font-bold">Filter Laporan</h2>

        <div>
            <label class="mb-1 block text-sm font-semibold">Jenis Laporan</label>
            <select name="type" class="{{ $input }}">
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected($f['type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Periode Dari</label>
            <input type="date" name="from" value="{{ $f['from'] }}" class="{{ $input }}">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Periode Sampai</label>
            <input type="date" name="to" value="{{ $f['to'] }}" class="{{ $input }}">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Gudang</label>
            <select name="warehouse" class="{{ $input }}">
                <option value="">Semua Gudang</option>
                @foreach ($warehouses as $w)
                    <option value="{{ $w }}" @selected($f['warehouse'] === $w)>{{ $w }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Kategori</label>
            <select name="category_id" class="{{ $input }}">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $id => $name)
                    <option value="{{ $id }}" @selected((int) $f['category_id'] === (int) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" :disabled="loading"
                class="w-full rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 py-3 text-sm font-bold text-white shadow-lg disabled:opacity-60">
            <span x-show="!loading">Tampilkan Laporan</span>
            <span x-show="loading" x-cloak>Memuat...</span>
        </button>

        <div class="border-t border-slate-100 pt-3 text-xs text-slate-500">
            <p class="mb-1 font-bold text-slate-700">Jenis laporan:</p>
            <ul class="list-inside list-disc space-y-0.5">
                @foreach ($types as $label)
                    <li>{{ \Illuminate\Support\Str::after($label, 'Laporan ') }}</li>
                @endforeach
            </ul>
        </div>
    </form>

    {{-- Hasil laporan --}}
    <div class="min-w-0 rounded-2xl bg-white p-5 shadow">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold">{{ $report['title'] }}</h2>
                <p class="text-sm text-slate-500">Periode: {{ $report['period'] }}</p>
                @if ($report['filters'])
                    <p class="text-sm text-slate-500">{{ implode(' · ', $report['filters']) }}</p>
                @endif
            </div>

            <div class="flex gap-2">
                <a href="{{ route('reports.print', $query) }}" target="_blank"
                   class="rounded-xl border border-slate-300 bg-white px-5 py-2 text-sm font-semibold hover:bg-slate-50">Cetak</a>
                <a href="{{ route('reports.pdf', $query) }}"
                   class="rounded-xl border border-slate-300 bg-white px-5 py-2 text-sm font-semibold hover:bg-slate-50">PDF</a>
                <a href="{{ route('reports.excel', $query) }}"
                   class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2 text-sm font-bold text-white shadow-lg">Excel</a>
            </div>
        </div>

        @if ($report['note'])
            <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm text-amber-800">{{ $report['note'] }}</div>
        @endif

        {{-- Ringkasan --}}
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach ($report['summary'] as $label => $value)
                <span class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-semibold text-indigo-800">
                    {{ $label }}: <b>{{ number_format($value, 0, ',', '.') }}</b>
                </span>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-indigo-50 text-indigo-800">
                    <tr>
                        @foreach ($report['headings'] as $i => $heading)
                            <th class="whitespace-nowrap px-3 py-3 font-bold {{ in_array($i, $report['numeric']) ? 'text-right' : '' }}">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50">
                            @foreach ($row as $i => $value)
                                @php
                                    $shown   = \App\Services\ReportService::cell($report, $i, $value);
                                    $isNum   = in_array($i, $report['numeric']);
                                    $signed  = in_array($i, $report['signed']);
                                @endphp
                                <td class="px-3 py-2.5 {{ $isNum ? 'text-right' : '' }} {{ $i === 0 || ($report['headings'][$i] ?? '') === 'Lokasi' ? 'whitespace-nowrap' : '' }}">
                                    @if (($report['headings'][$i] ?? '') === 'Status' && isset($statusClass[$value]))
                                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusClass[$value] }}">{{ $value }}</span>
                                    @elseif ($signed && is_int($value) && $value !== 0)
                                        <span class="font-bold {{ $value > 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $shown }}</span>
                                    @else
                                        {{ $shown }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['headings']) }}" class="px-4 py-10 text-center text-slate-400">
                                Tidak ada data untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
            <span>Halaman {{ $rows->currentPage() }} dari {{ max(1, $rows->lastPage()) }} ({{ number_format($rows->total(), 0, ',', '.') }} baris)</span>
            <div>{{ $rows->onEachSide(1)->links() }}</div>
        </div>
    </div>
</div>
@endsection