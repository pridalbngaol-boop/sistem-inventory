@extends('layouts.app')
@section('title', 'Detail Audit Log')
@section('breadcrumb', 'Beranda / Pengaturan / Audit Log / Detail')

@section('content')
@php
    $meta = [
        'Waktu'      => $log->created_at->format('d/m/Y H:i:s'),
        'Pengguna'   => $log->user ? $log->user->username . ' (' . ($log->user->role?->label ?? '-') . ')' : '-',
        'Modul'      => $log->module,
        'Aksi'       => ucfirst($log->action),
        'Keterangan' => $log->description ?? '-',
        'IP Address' => $log->ip_address ?? '-',
    ];
@endphp

<div class="max-w-5xl space-y-6">
    <div class="overflow-hidden rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            @foreach ($meta as $label => $value)
                <tr class="border-b border-slate-100 last:border-0">
                    <th class="w-48 bg-indigo-50/60 px-4 py-3 font-bold text-indigo-800">{{ $label }}</th>
                    <td class="px-4 py-3">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    </div>

    @if (count($rows))
        <div class="grid gap-6 md:grid-cols-2">
            @foreach (['old' => 'Data Lama', 'new' => 'Data Baru'] as $side => $heading)
                <div>
                    <h2 class="mb-2 font-bold">{{ $heading }}</h2>
                    <div class="overflow-hidden rounded-2xl bg-white shadow">
                        <table class="w-full text-left text-sm">
                            @foreach ($rows as $r)
                                <tr class="border-b border-slate-100 last:border-0 {{ $side === 'new' && $r['changed'] ? 'bg-indigo-50/60' : '' }}">
                                    <th class="w-40 px-4 py-2.5 font-bold text-indigo-800">{{ $r['key'] }}</th>
                                    <td class="break-all px-4 py-2.5 {{ $side === 'new' && $r['changed'] ? 'font-bold' : '' }}">
                                        {{ $r[$side] }}
                                        @if ($side === 'new' && $r['changed']) <span class="text-xs text-indigo-600">(berubah)</span> @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-2xl bg-white p-8 text-center text-sm text-slate-400 shadow">Aktivitas ini tidak menyimpan data lama/baru.</div>
    @endif

    <a href="{{ route('audit.index') }}" class="inline-block rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Kembali</a>
</div>
@endsection