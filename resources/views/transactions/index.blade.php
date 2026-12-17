@extends('layouts.app')
@section('title', $cfg['indexTitle'])
@section('breadcrumb', 'Beranda / Transaksi / ' . $cfg['indexTitle'])

@section('content')
@php
    $me     = auth()->user();
    $module = $cfg['module'];
    $input  = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

{{-- Filter tanggal, pihak terkait, status --}}
<form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
    <input type="date" name="from" value="{{ request('from') }}" class="{{ $input }}">
    <span class="text-sm">s/d</span>
    <input type="date" name="to" value="{{ request('to') }}" class="{{ $input }}">

    <select name="party" class="{{ $input }}">
        <option value="">Semua {{ $cfg['partyShort'] }}</option>
        @foreach ($parties as $val => $label)
            <option value="{{ $val }}" @selected((string) request('party') === (string) $val)>{{ $label }}</option>
        @endforeach
    </select>

    <select name="status" class="{{ $input }}">
        <option value="">Semua Status</option>
        @if ($cfg['allowDraft'])
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
        @endif
        <option value="final" @selected(request('status') === 'final')>Final</option>
    </select>

    <button type="submit"
            class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg">Cari</button>

    <a href="{{ route($module . '.export', request()->query()) }}"
       class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Ekspor</a>

    @if ($me->canAccess($module, 'create'))
        <a href="{{ route($module . '.create') }}"
           class="ml-auto rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg">
            + {{ $cfg['title'] }}
        </a>
    @endif
</form>

<div class="overflow-x-auto rounded-2xl bg-white shadow">
    <table class="w-full text-left text-sm">
        <thead class="bg-indigo-50 text-indigo-800">
            <tr>
                <th class="px-4 py-3 font-bold">No. Transaksi</th>
                <th class="px-4 py-3 font-bold">Tanggal</th>
                <th class="px-4 py-3 font-bold">{{ $cfg['partyShort'] }}</th>
                <th class="px-4 py-3 font-bold">Jml Item</th>
                <th class="px-4 py-3 font-bold">Total Qty</th>
                <th class="px-4 py-3 font-bold">Petugas</th>
                <th class="px-4 py-3 font-bold">Status</th>
                <th class="px-4 py-3 font-bold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($records as $r)
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-3">{{ $r->transaction_no }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $r->transaction_date->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">{{ $r->party_name ?? '-' }}</td>
                    <td class="px-4 py-3">{{ $r->details_count }}</td>
                    <td class="px-4 py-3">{{ (int) $r->details_sum_quantity }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $r->user?->name ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $r->status === 'final' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ $r->status === 'final' ? 'Final' : 'Draft' }}
                        </span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                        <a href="{{ route($module . '.show', $r->id) }}"
                           class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Detail</a>
                        <a href="{{ route($module . '.print', $r->id) }}" target="_blank"
                           class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Cetak</a>

                        {{-- Draft masih bisa dilanjutkan atau dihapus --}}
                        @if ($r->status === 'draft' && $me->canAccess($module, 'update'))
                            <a href="{{ route($module . '.edit', $r->id) }}"
                               class="rounded-full bg-amber-50 px-4 py-1.5 text-xs font-bold text-amber-700">Lanjut</a>
                            @php
                                $payload = [
                                    'title'       => 'Konfirmasi Hapus',
                                    'message'     => 'Hapus draft ' . $r->transaction_no . '? Data yang dihapus tidak dapat dikembalikan.',
                                    'confirmText' => 'Ya, Hapus',
                                    'action'      => route($module . '.destroy', $r->id),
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
                    <td colspan="8" class="px-4 py-10 text-center text-slate-400">Belum ada transaksi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
    <span>Menampilkan {{ $records->firstItem() ?? 0 }}-{{ $records->lastItem() ?? 0 }} dari {{ $records->total() }} transaksi</span>
    <div>{{ $records->onEachSide(1)->links() }}</div>
</div>
@endsection