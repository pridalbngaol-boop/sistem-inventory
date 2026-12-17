@extends('layouts.app')
@section('title', 'Audit Log')
@section('breadcrumb', 'Beranda / Pengaturan / Audit Log')

@section('content')
@php
    $input = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
    $badge = [
        'tambah' => 'bg-emerald-100 text-emerald-700', 'ubah' => 'bg-amber-100 text-amber-700',
        'hapus' => 'bg-rose-100 text-rose-700', 'login' => 'bg-indigo-100 text-indigo-700',
        'logout' => 'bg-slate-100 text-slate-600', 'ekspor' => 'bg-sky-100 text-sky-700',
        'cetak' => 'bg-sky-100 text-sky-700', 'restore' => 'bg-fuchsia-100 text-fuchsia-700',
    ];
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

<form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
    <select name="user_id" class="{{ $input }}">
        <option value="">Semua Pengguna</option>
        @foreach ($users as $id => $username)
            <option value="{{ $id }}" @selected((string) request('user_id') === (string) $id)>{{ $username }}</option>
        @endforeach
    </select>

    <select name="module" class="{{ $input }}">
        <option value="">Semua Modul</option>
        @foreach ($modules as $m)
            <option value="{{ $m }}" @selected(request('module') === $m)>{{ $m }}</option>
        @endforeach
    </select>

    <select name="action" class="{{ $input }}">
        <option value="">Semua Aksi</option>
        @foreach ($actions as $a)
            <option value="{{ $a }}" @selected(request('action') === $a)>{{ ucfirst($a) }}</option>
        @endforeach
    </select>

    <input type="date" name="from" value="{{ request('from') }}" class="{{ $input }}">
    <input type="date" name="to" value="{{ request('to') }}" class="{{ $input }}">

    <button type="submit"
            class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg">Cari</button>

    <a href="{{ route('audit.export', request()->query()) }}"
       class="ml-auto rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Ekspor Log</a>
</form>

<div class="overflow-x-auto rounded-2xl bg-white shadow">
    <table class="w-full text-left text-sm">
        <thead class="bg-indigo-50 text-indigo-800">
            <tr>
                <th class="px-4 py-3 font-bold">Waktu</th>
                <th class="px-4 py-3 font-bold">Pengguna</th>
                <th class="px-4 py-3 font-bold">Modul</th>
                <th class="px-4 py-3 font-bold">Aksi</th>
                <th class="px-4 py-3 font-bold">Keterangan</th>
                <th class="px-4 py-3 font-bold">IP</th>
                <th class="px-4 py-3 font-bold">Detail</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($logs as $log)
                <tr class="hover:bg-slate-50">
                    <td class="whitespace-nowrap px-4 py-3">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3">{{ $log->user?->username ?? '-' }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $log->module }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $badge[strtolower($log->action)] ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($log->action) }}</span>
                    </td>
                    <td class="px-4 py-3">{{ $log->description }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $log->ip_address }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('audit.show', $log->id) }}"
                           class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">Tidak ada catatan aktivitas.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
    <span>Menampilkan {{ $logs->firstItem() ?? 0 }}-{{ $logs->lastItem() ?? 0 }} dari {{ number_format($logs->total(), 0, ',', '.') }} log</span>
    <div>{{ $logs->onEachSide(1)->links() }}</div>
</div>
@endsection