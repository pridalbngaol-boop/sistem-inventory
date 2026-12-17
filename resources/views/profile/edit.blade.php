@extends('layouts.app')
@section('title', 'Profil Saya')
@section('breadcrumb', 'Beranda / Profil')

@php
    $input = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';

    // Jika ada error validasi, buka tab yang bersangkutan
    $startTab = $errors->hasAny(['current_password', 'password']) ? 'password'
              : ($errors->hasAny(['name', 'email', 'phone']) ? 'profile' : $tab);

    $tabs = ['profile' => 'Profil Saya', 'password' => 'Ubah Kata Sandi', 'account' => 'Pengaturan Akun'];
    $cols = ['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus'];
@endphp

@section('content')
<div x-data="{ tab: '{{ $startTab }}', loading: false }">

    {{-- Tab --}}
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <button type="button" @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'bg-gradient-to-r from-indigo-500 to-violet-600 text-white shadow-lg' : 'bg-white text-indigo-800'"
                    class="rounded-xl px-5 py-2.5 text-sm font-bold">{{ $label }}</button>
        @endforeach
    </div>

    {{-- Tab 1: Profil Saya --}}
    <form x-show="tab === 'profile'" method="POST" action="{{ route('profile.update') }}"
          @submit="loading = true" class="max-w-3xl rounded-2xl bg-white p-6 shadow">
        @csrf
        @method('PUT')

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold">Username</label>
                <input type="text" value="{{ $user->username }}" readonly class="{{ $input }} bg-slate-100 text-slate-500">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Role</label>
                <input type="text" value="{{ $user->role?->label }}" readonly class="{{ $input }} bg-slate-100 text-slate-500">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" class="{{ $input }}">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="{{ $input }}">
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">No. Telepon <span class="text-red-500">*</span></label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" class="{{ $input }}">
                @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="mt-6 flex justify-end border-t border-slate-200 pt-5">
            <button type="submit" :disabled="loading"
                    class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
                Simpan Profil
            </button>
        </div>
    </form>

    {{-- Tab 2: Ubah Kata Sandi --}}
    <form x-show="tab === 'password'" x-cloak method="POST" action="{{ route('profile.password') }}"
          @submit="loading = true" class="max-w-xl rounded-2xl bg-white p-6 shadow">
        @csrf
        @method('PUT')

        <div class="space-y-5">
            <div>
                <label class="mb-1 block text-sm font-semibold">Kata Sandi Saat Ini <span class="text-red-500">*</span></label>
                <input type="password" name="current_password" placeholder="••••••••" autocomplete="current-password" class="{{ $input }}">
                @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Kata Sandi Baru <span class="text-red-500">*</span></label>
                <input type="password" name="password" placeholder="••••••••" autocomplete="new-password" class="{{ $input }}">
                <p class="mt-1 text-xs text-slate-400">Minimal 8 karakter, kombinasi huruf dan angka.</p>
                @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span></label>
                <input type="password" name="password_confirmation" placeholder="••••••••" autocomplete="new-password" class="{{ $input }}">
            </div>
        </div>

        <div class="mt-6 flex justify-end border-t border-slate-200 pt-5">
            <button type="submit" :disabled="loading"
                    class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
                Simpan Kata Sandi
            </button>
        </div>
    </form>

    {{-- Tab 3: Pengaturan Akun (informasi akun dan hak akses saya) --}}
    <div x-show="tab === 'account'" x-cloak class="max-w-3xl space-y-4">
        <div class="overflow-hidden rounded-2xl bg-white shadow">
            <table class="w-full text-left text-sm">
                @foreach ([
                    'Username'  => $user->username,
                    'Role'      => $user->role?->label,
                    'Status'    => $user->is_active ? 'Aktif' : 'Tidak Aktif',
                    'Terdaftar' => $user->created_at?->translatedFormat('d F Y'),
                ] as $label => $value)
                    <tr class="border-b border-slate-100 last:border-0">
                        <th class="w-48 bg-indigo-50/60 px-4 py-3 font-bold text-indigo-800">{{ $label }}</th>
                        <td class="px-4 py-3">{{ $value ?? '-' }}</td>
                    </tr>
                @endforeach
            </table>
        </div>

        <h2 class="font-bold">Hak Akses Saya</h2>
        <div class="overflow-x-auto rounded-2xl bg-white shadow">
            <table class="w-full text-left text-sm">
                <thead class="bg-indigo-50 text-indigo-800">
                    <tr>
                        <th class="px-4 py-3 font-bold">Modul</th>
                        @foreach ($cols as $label)
                            <th class="px-4 py-3 text-center font-bold">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach (\App\Models\Permission::MODULES as $module => $moduleLabel)
                        <tr>
                            <td class="px-4 py-2.5">{{ $moduleLabel }}</td>
                            @foreach ($cols as $action => $label)
                                <td class="px-4 py-2.5 text-center">
                                    @if ($user->canAccess($module, $action))
                                        <span class="font-bold text-emerald-600">✓</span>
                                    @else
                                        <span class="text-slate-300">–</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection