@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
<x-org-logo />
<h1 class="text-center text-2xl font-bold text-slate-900">Masuk ke Sistem Inventory</h1>
<p class="mb-6 text-center text-sm text-slate-500">Silakan masuk dengan akun Anda</p>

<form method="POST" action="{{ route('login') }}" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">
    @csrf
        @if (session('status'))
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif


    <div>
        <label class="mb-1 block text-sm font-semibold">Username</label>
        <input type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" required autofocus
               class="w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">Kata Sandi</label>
        <input type="password" name="password" placeholder="••••••••" required
               class="w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
    </div>

    <div class="flex items-center justify-between text-sm">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="remember" class="rounded border-indigo-300 text-indigo-600"> Ingat saya
        </label>
        <a href="{{ route('password.request') }}" class="font-bold text-slate-900">Lupa kata sandi?</a>
    </div>

    <button type="submit" :disabled="loading"
            class="w-full rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 py-3 font-bold text-white shadow-lg disabled:opacity-60">
        <span x-show="!loading">MASUK</span>
        <span x-show="loading" x-cloak>Memproses...</span>
    </button>

    {{-- Pesan error saat gagal --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif
</form>
@endsection