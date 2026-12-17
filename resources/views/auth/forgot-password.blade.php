@extends('layouts.guest')
@section('title', 'Lupa Kata Sandi')

@section('content')
<x-org-logo />
<h1 class="text-center text-2xl font-bold text-slate-900">Lupa Kata Sandi</h1>
<p class="mb-6 text-center text-sm text-slate-500">Masukkan email terdaftar. Tautan reset kata sandi akan dikirim ke email Anda.</p>

<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf

    <div>
        <label class="mb-1 block text-sm font-semibold">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus
               class="w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:border-indigo-500 focus:ring-indigo-500">
    </div>

    <button type="submit"
            class="w-full rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 py-3 font-bold text-white shadow-lg">
        KIRIM TAUTAN RESET
    </button>

    <a href="{{ route('login') }}" class="block text-center text-sm font-bold text-slate-900">‹ Kembali ke halaman login</a>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Tautan reset telah dikirim ke email Anda
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif
</form>
@endsection