@extends('layouts.app')
@section('title', 'Stock Opname')
@section('breadcrumb', 'Beranda / Stok / Stock Opname')

@section('content')
@php
    $me    = auth()->user();
    $input = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari no. opname..." class="{{ $input }} w-64">

    <select name="warehouse" onchange="this.form.submit()" class="{{ $input }}">
        <option value="">Semua Gudang</option>
        @foreach ($warehouses as $w)
            <option value="{{ $w }}" @selected(request('warehouse') === $w)>{{ $w }}</option>
        @endforeach
    </select>

    <select name="status" onchange="this.form.submit()" class="{{ $input }}">
        <option value="">Semua Status</option>
        <option value="draft" @selected(request('status') === 'draft')>Draft</option>
        <option value="final" @selected(request('status') === 'final')>Selesai</option>
    </select>

    <button type="submit"
            class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Cari</button>

    @if ($me->canAccess('opnames', 'create'))
        <a href="{{ route('opnames.create') }}"
           class="ml-auto rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg">
            + Buat Opname
        </a>
    @endif
</form>

<div class="overflow-x-auto rounded-2xl bg-white shadow">
    <table class="w-full text-left text-sm">
        <thead class="bg-indigo-50 text-indigo-800">
            <tr>
                <th class="px-4 py-3 font-bold">No. Opname</th>
                <th class="px-4 py-3 font-bold">Tanggal</th>
                <th class="px-4 py-3 font-bold">Gudang</th>
                <th class="px-4 py-3 font-bold">Petugas</th>
                <th class="px-4 py-3 font-bold">Jml Selisih</th>
                <th class="px-4 py-3 font-bold">Status</th>
                <th class="px-4 py-3 font-bold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($opnames as $o)
                @php $isDraft = $o->status === 'draft'; @endphp
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-3">{{ $o->transaction_no }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $o->opname_date->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">{{ $o->warehouse }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $o->user?->name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $isDraft ? '-' : $o->difference_count }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $isDraft ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                            {{ $isDraft ? 'Draft' : 'Selesai' }}
                        </span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                        @if ($isDraft && $me->canAccess('opnames', 'update'))
                            <a href="{{ route('opnames.edit', $o->id) }}"
                               class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Lanjut</a>
                            @php
                                $payload = [
                                    'title'       => 'Konfirmasi Hapus',
                                    'message'     => 'Hapus draft ' . $o->transaction_no . '? Data yang dihapus tidak dapat dikembalikan.',
                                    'confirmText' => 'Ya, Hapus',
                                    'action'      => route('opnames.destroy', $o->id),
                                    'method'      => 'DELETE',
                                    'danger'      => true,
                                ];
                            @endphp
                            <button type="button" @click='$dispatch("confirm-open", @json($payload, JSON_HEX_APOS))'
                                    class="rounded-full border border-red-200 bg-red-50 px-4 py-1.5 text-xs font-bold text-red-600">Hapus</button>
                        @else
                            <a href="{{ route('opnames.show', $o->id) }}"
                               class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Lihat</a>
                            <a href="{{ route('opnames.print', $o->id) }}" target="_blank"
                               class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Cetak</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada stock opname.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
    <span>Menampilkan {{ $opnames->firstItem() ?? 0 }}-{{ $opnames->lastItem() ?? 0 }} dari {{ $opnames->total() }} opname</span>
    <div>{{ $opnames->onEachSide(1)->links() }}</div>
</div>
@endsection