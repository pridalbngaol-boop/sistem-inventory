@extends('layouts.app')
@section('title', $cfg['title'])
@section('breadcrumb', $cfg['breadcrumb'])

@section('content')
@php
    $user   = auth()->user();
    $module = $cfg['module'];
    $input  = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

{{-- Pencarian, filter, dan tombol tambah --}}
<form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari {{ $cfg['label'] }}..."
           class="{{ $input }} w-64">

    @foreach ($filters as $f)
        <select name="{{ $f['name'] }}" onchange="this.form.submit()" class="{{ $input }}">
            <option value="">{{ $f['label'] }}</option>
            @foreach ($f['options'] as $val => $text)
                <option value="{{ $val }}" @selected((string) request($f['name']) === (string) $val)>{{ $text }}</option>
            @endforeach
        </select>
    @endforeach

    <button type="submit"
            class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Cari</button>

    @if ($user->canAccess($module, 'create'))
        <a href="{{ route($module . '.create') }}"
           class="ml-auto rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg">
            + Tambah {{ ucfirst($cfg['label']) }}
        </a>
    @endif
</form>

{{-- Tabel data --}}
<div class="overflow-x-auto rounded-2xl bg-white shadow">
    <table class="w-full text-left text-sm">
        <thead class="bg-indigo-50 text-indigo-800">
            <tr>
                @foreach ($cfg['columns'] as $col)
                    <th class="px-4 py-3 font-bold">{{ $col[0] }}</th>
                @endforeach
                <th class="px-4 py-3 font-bold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($records as $row)
                <tr class="hover:bg-slate-50">
                    @foreach ($cfg['columns'] as $col)
                        <td class="px-4 py-3">
                            @if (($col[2] ?? null) === 'status')
                                <span class="rounded-full px-3 py-1 text-xs font-bold
                                    {{ $row->{$col[1]} ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $row->{$col[1]} ? 'Aktif' : 'Tidak Aktif' }}
                                </span>
                            @else
                                {{ $row->{$col[1]} ?? '-' }}
                            @endif
                        </td>
                    @endforeach

                    <td class="whitespace-nowrap px-4 py-3">
                        @if ($user->canAccess($module, 'update'))
                            <a href="{{ route($module . '.edit', $row->id) }}"
                               class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Ubah</a>
                        @endif

                        @if ($user->canAccess($module, 'delete'))
                            @php
                                $payload = [
                                    'title'       => 'Konfirmasi Hapus',
                                    'message'     => 'Hapus data ' . $cfg['label'] . ' ini? Data yang dihapus tidak dapat dikembalikan.',
                                    'confirmText' => 'Ya, Hapus',
                                    'action'      => route($module . '.destroy', $row->id),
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
                {{-- Tampilan saat data kosong --}}
                <tr>
                    <td colspan="{{ count($cfg['columns']) + 1 }}" class="px-4 py-10 text-center text-slate-400">
                        Belum ada data {{ $cfg['label'] }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Info jumlah + pagination --}}
<div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
    <span>Menampilkan {{ $records->firstItem() ?? 0 }}-{{ $records->lastItem() ?? 0 }} dari {{ $records->total() }} data</span>
    <div>{{ $records->onEachSide(1)->links() }}</div>
</div>
@endsection