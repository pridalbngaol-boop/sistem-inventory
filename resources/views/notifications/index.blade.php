@extends('layouts.app')
@section('title', 'Notifikasi')
@section('breadcrumb', 'Beranda / Notifikasi')

@section('content')
@php
    $tabs = ['all' => 'Semua', 'unread' => 'Belum Dibaca', 'low_stock' => 'Stok Minimum', 'transaction' => 'Transaksi'];
@endphp

<div class="mb-4 flex flex-wrap items-center gap-2">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('notifications.index', ['tab' => $key]) }}"
           class="rounded-xl px-5 py-2.5 text-sm font-bold {{ $tab === $key ? 'bg-gradient-to-r from-indigo-500 to-violet-600 text-white shadow-lg' : 'bg-white text-indigo-800' }}">
            {{ $label }}
        </a>
    @endforeach

    <form method="POST" action="{{ route('notifications.read-all') }}" class="ml-auto">
        @csrf
        <button type="submit"
                class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Tandai Semua Dibaca</button>
    </form>
</div>

<div class="space-y-3">
    @forelse ($notifications as $n)
        @php
            $isRead = in_array($n->id, $readIds);
            $warn   = $n->type === 'low_stock';
        @endphp
        <a href="{{ route('notifications.open', $n->id) }}"
           class="flex items-start gap-4 rounded-2xl p-4 shadow hover:shadow-md {{ $isRead ? 'bg-white' : 'bg-indigo-50' }}">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full font-bold {{ $warn ? 'bg-amber-100 text-amber-700' : 'bg-sky-100 text-sky-700' }}">
                {{ $warn ? '!' : 'i' }}
            </span>

            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-3">
                    <p class="{{ $isRead ? '' : 'font-bold' }}">{{ $n->title }}</p>
                    <span class="shrink-0 text-xs text-slate-500">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                <p class="mt-0.5 text-sm text-slate-500">{{ $n->message }}</p>
            </div>

            @unless ($isRead)
                <span class="mt-1 h-3 w-3 shrink-0 rounded-full bg-indigo-600"></span>
            @endunless
        </a>
    @empty
        <div class="rounded-2xl bg-white p-10 text-center text-slate-400 shadow">Belum ada notifikasi.</div>
    @endforelse
</div>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
    <span>Menampilkan {{ $notifications->firstItem() ?? 0 }}-{{ $notifications->lastItem() ?? 0 }} dari {{ $notifications->total() }} notifikasi</span>
    <div>{{ $notifications->onEachSide(1)->links() }}</div>
</div>
@endsection