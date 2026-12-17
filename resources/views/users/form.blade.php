@extends('layouts.app')

@php
    $isEdit = $user->exists;
    $isSelf = $isEdit && $user->id === auth()->id();
    $input  = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
    $text   = [
        ['name', 'Nama Lengkap', 'text', 'Masukkan nama lengkap'],
        ['username', 'Username', 'text', 'Masukkan username'],
        ['email', 'Email', 'email', 'nama@email.com'],
        ['phone', 'No. Telepon', 'text', '08xxxxxxxxxx'],
    ];
@endphp

@section('title', $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna')
@section('breadcrumb', 'Beranda / Pengaturan / Pengguna / ' . ($isEdit ? 'Ubah' : 'Tambah'))

@section('content')
<form method="POST" autocomplete="off"
      action="{{ $isEdit ? route('users.update', $user->id) : route('users.store') }}"
      x-data="{ loading: false }" @submit="loading = true"
      class="rounded-2xl bg-white p-6 shadow">
    @csrf
    @if ($isEdit) @method('PUT') @endif

    <div class="grid gap-5 md:grid-cols-2">
        @foreach ($text as [$name, $label, $type, $placeholder])
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ $label }} <span class="text-red-500">*</span></label>
                <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $user->{$name}) }}"
                       placeholder="{{ $placeholder }}" class="{{ $input }}">
                @error($name) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        @endforeach

        {{-- Role --}}
        <div>
            <label class="mb-1 block text-sm font-semibold">Role <span class="text-red-500">*</span></label>
            @if ($isSelf)
                <input type="hidden" name="role_id" value="{{ $user->role_id }}">
            @endif
            <select name="role_id" @disabled($isSelf) class="{{ $input }} {{ $isSelf ? 'bg-slate-100 text-slate-500' : '' }}">
                <option value="">Pilih role</option>
                @foreach ($roles as $id => $label)
                    <option value="{{ $id }}" @selected((string) old('role_id', $user->role_id) === (string) $id)>{{ $label }}</option>
                @endforeach
            </select>
            @error('role_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Status --}}
        <div>
            <label class="mb-1 block text-sm font-semibold">Status <span class="text-red-500">*</span></label>
            @if ($isSelf)
                <input type="hidden" name="is_active" value="{{ (int) $user->is_active }}">
            @endif
            <select name="is_active" @disabled($isSelf) class="{{ $input }} {{ $isSelf ? 'bg-slate-100 text-slate-500' : '' }}">
                <option value="1" @selected((string) old('is_active', (int) ($user->is_active ?? true)) === '1')>Aktif</option>
                <option value="0" @selected((string) old('is_active', (int) ($user->is_active ?? true)) === '0')>Tidak Aktif</option>
            </select>
            @if ($isSelf)
                <p class="mt-1 text-xs text-slate-400">Role dan status akun sendiri tidak dapat diubah.</p>
            @endif
            @error('is_active') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        {{-- Kata sandi --}}
        <div>
            <label class="mb-1 block text-sm font-semibold">
                Kata Sandi @unless ($isEdit) <span class="text-red-500">*</span> @endunless
            </label>
            <input type="password" name="password" placeholder="••••••••" autocomplete="new-password" class="{{ $input }}">
            <p class="mt-1 text-xs text-slate-400">
                {{ $isEdit ? 'Kosongkan jika tidak ingin mengubah. ' : '' }}Minimal 8 karakter, kombinasi huruf dan angka.
            </p>
            @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">
                Konfirmasi Kata Sandi @unless ($isEdit) <span class="text-red-500">*</span> @endunless
            </label>
            <input type="password" name="password_confirmation" placeholder="••••••••" autocomplete="new-password" class="{{ $input }}">
        </div>
    </div>

    <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
        <a href="{{ route('users.index') }}"
           class="rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold">Batal</a>
        <button type="submit" :disabled="loading"
                class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
            <span x-show="!loading">Simpan</span>
            <span x-show="loading" x-cloak>Menyimpan...</span>
        </button>
    </div>
</form>
@endsection