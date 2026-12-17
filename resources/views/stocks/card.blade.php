@extends('layouts.app')
@section('title', 'Manajemen Stok')
@section('breadcrumb', 'Beranda / Stok / Kartu Stok')

@section('content')
@php $input = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500'; @endphp

@include('stocks._tabs')

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

{{-- Pilih barang dan periode --}}
<form method="GET" action="{{ route('stocks.card') }}" class="mb-4 flex flex-wrap items-center gap-3">
    <select name="item_id" class="{{ $input }} min-w-[16rem]">
        <option value="">Pilih barang</option>
        @foreach ($items as $it)
            <option value="{{ $it->id }}" @selected((string) request('item_id') === (string) $it->id)>{{ $it->code }} - {{ $it->name }}</option>
        @endforeach
    </select>

    <select name="location_id" class="{{ $input }}">
        <option value="">Semua Lokasi</option>
        @foreach ($locations as $id => $name)
            <option value="{{ $id }}" @selected((string) request('location_id') === (string) $id)>{{ $name }}</option>
        @endforeach
    </select>

    <input type="date" name="from" value="{{ request('from') }}" class="{{ $input }}">
    <span class="text-sm">s/d</span>
    <input type="date" name="to" value="{{ request('to') }}" class="{{ $input }}">

    <button type="submit"
            class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg">Tampilkan</button>

    @if ($item)
        <a href="{{ route('stocks.card', array_merge(request()->query(), ['print' => 1])) }}" target="_blank"
           class="ml-auto rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Cetak</a>
    @endif
</form>

@if (!$item)
    <div class="rounded-2xl bg-white p-10 text-center text-slate-400 shadow">
        {{ request('item_id') ? 'Barang tidak ditemukan.' : 'Pilih barang lalu klik Tampilkan untuk melihat kartu stok.' }}
    </div>
@else
    {{-- Informasi barang --}}
    <div class="mb-4 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4">
        <div class="font-bold">{{ $item->code }} - {{ $item->name }}</div>
        <div class="text-sm text-slate-500">
            Satuan: {{ $item->unit?->name }} | Lokasi: {{ $item->location?->full_name }} | Stok Min: {{ $item->min_stock }}
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-indigo-50 text-indigo-800">
                <tr>
                    <th class="px-4 py-3 font-bold">Tanggal</th>
                    <th class="px-4 py-3 font-bold">Keterangan</th>
                    <th class="px-4 py-3 font-bold">No. Referensi</th>
                    <th class="px-4 py-3 font-bold">Masuk</th>
                    <th class="px-4 py-3 font-bold">Keluar</th>
                    <th class="px-4 py-3 font-bold">Saldo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {{-- Saldo awal periode (jika tanggal awal diisi) --}}
                @if (request()->filled('from'))
                    <tr class="bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3">{{ \Carbon\Carbon::parse(request('from'))->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">Saldo awal</td>
                        <td class="px-4 py-3">-</td>
                        <td class="px-4 py-3">-</td>
                        <td class="px-4 py-3">-</td>
                        <td class="px-4 py-3 font-bold">{{ $opening }}</td>
                    </tr>
                @endif

                @forelse ($rows as $r)
                    @php $m = $r['m']; $isInitial = $m->type === 'initial'; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3">{{ $m->movement_date?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            {{ $m->notes ?? ($isInitial ? 'Saldo awal' : '-') }}
                            @unless (request()->filled('location_id'))
                                <span class="text-xs text-slate-400">({{ $m->location?->full_name }})</span>
                            @endunless
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $m->reference_no ?? '-' }}</td>
                        <td class="px-4 py-3">{{ !$isInitial && $m->quantity > 0 ? $m->quantity : '-' }}</td>
                        <td class="px-4 py-3">{{ !$isInitial && $m->quantity < 0 ? abs($m->quantity) : '-' }}</td>
                        <td class="px-4 py-3 font-bold">{{ $r['balance'] }}</td>
                    </tr>
                @empty
                    @unless (request()->filled('from'))
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada mutasi untuk barang ini.</td>
                        </tr>
                    @endunless
                @endforelse
            </tbody>
            <tfoot class="bg-slate-50 font-bold">
                <tr>
                    <td class="px-4 py-3"></td>
                    <td class="px-4 py-3">Saldo akhir</td>
                    <td class="px-4 py-3"></td>
                    <td class="px-4 py-3">{{ $totalIn }}</td>
                    <td class="px-4 py-3">{{ $totalOut }}</td>
                    <td class="px-4 py-3">{{ $closing }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
@endsection