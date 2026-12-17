@extends('layouts.guest')
@section('title', 'Buat Kata Sandi Baru')

@section('content')
<x-org-logo />
<h1 class="mb-6 text-center text-2xl font-bold text-slate-900">Buat Kata Sandi Baru</h1>

<form method="POST" action="{{ route('password.store') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <input type="hidden" name="email" value="{{ old('email', $request->email) }}">

    <div>
        <label class="mb-1 block text-sm font-semibold">Kata Sandi Baru *</label>
        <input type="password" name="password" placeholder="••••••••" required
               class="w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">Konfirmasi Kata Sandi *</label>
        <input type="password" name="password_confirmation" placeholder="••••••••" required
               class="w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
    </div>

    <p class="text-xs text-slate-500">Minimal 8 karakter, kombinasi huruf & angka</p>

    <button type="submit"
            class="w-full rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 py-3 font-bold text-white shadow-lg">
        SIMPAN KATA SANDI
    </button>

    @if ($errors->any())
        <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif
</form>
@endsection