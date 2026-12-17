@extends('layouts.app')
@section('title', 'Manajemen Pengguna')
@section('breadcrumb', 'Beranda / Pengaturan / Pengguna')

@section('content')
@php
    $me    = auth()->user();
    $input = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

{{-- Pencarian, filter, tombol tambah --}}
<form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / username..."
           class="{{ $input }} w-64">

    <select name="role_id" onchange="this.form.submit()" class="{{ $input }}">
        <option value="">Semua Role</option>
        @foreach ($roles as $id => $label)
            <option value="{{ $id }}" @selected((string) request('role_id') === (string) $id)>{{ $label }}</option>
        @endforeach
    </select>

    <select name="status" onchange="this.form.submit()" class="{{ $input }}">
        <option value="">Semua Status</option>
        <option value="1" @selected(request('status') === '1')>Aktif</option>
        <option value="0" @selected(request('status') === '0')>Tidak Aktif</option>
    </select>

    <button type="submit"
            class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Cari</button>

    @if ($me->canAccess('users', 'create'))
        <a href="{{ route('users.create') }}"
           class="ml-auto rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg">
            + Tambah Pengguna
        </a>
    @endif
</form>

<div class="overflow-x-auto rounded-2xl bg-white shadow">
    <table class="w-full text-left text-sm">
        <thead class="bg-indigo-50 text-indigo-800">
            <tr>
                <th class="px-4 py-3 font-bold">Nama</th>
                <th class="px-4 py-3 font-bold">Username</th>
                <th class="px-4 py-3 font-bold">Email</th>
                <th class="px-4 py-3 font-bold">Role</th>
                <th class="px-4 py-3 font-bold">Status</th>
                <th class="px-4 py-3 font-bold">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($users as $u)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">{{ $u->name }}</td>
                    <td class="px-4 py-3">{{ $u->username }}</td>
                    <td class="px-4 py-3">{{ $u->email }}</td>
                    <td class="whitespace-nowrap px-4 py-3">{{ $u->role?->label ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                            {{ $u->is_active ? 'Aktif' : 'Tidak Aktif' }}
                        </span>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3">
                        @if ($me->canAccess('users', 'update'))
                            <a href="{{ route('users.edit', $u->id) }}"
                               class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Ubah</a>
                        @endif

                        {{-- Tidak bisa menghapus akun sendiri --}}
                        @if ($me->canAccess('users', 'delete') && $u->id !== $me->id)
                            @php
                                $payload = [
                                    'title'       => 'Konfirmasi Hapus',
                                    'message'     => 'Hapus pengguna ' . $u->name . '? Data yang dihapus tidak dapat dikembalikan.',
                                    'confirmText' => 'Ya, Hapus',
                                    'action'      => route('users.destroy', $u->id),
                                    'method'      => 'DELETE',
                                    'danger'      => true,
                                ];
                            @endphp
                            <button type="button" @click='$dispatch("confirm-open", @json($payload, JSON_HEX_APOS))'
                                    class="rounded-full border border-red-200 bg-red-50 px-4 py-1.5 text-xs font-bold text-red-600">Hapus</button>
                        @endif

                        @if ($me->isAdmin())
                            <a href="{{ route('users.access', ['role_id' => $u->role_id]) }}"
                               class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Akses</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada data pengguna.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
    <span>Menampilkan {{ $users->firstItem() ?? 0 }}-{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} pengguna</span>
    <div>{{ $users->onEachSide(1)->links() }}</div>
</div>
@endsection