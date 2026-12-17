@extends('layouts.app')
@section('title', 'Pengaturan Hak Akses')
@section('breadcrumb', 'Beranda / Pengaturan / Pengguna / Hak Akses')

@php
    $locked = $role->name === 'admin';  // hak akses Admin tidak dapat diubah
    $cols   = ['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus'];
@endphp

@section('content')
{{-- Pilih role --}}
<form method="GET" action="{{ route('users.access') }}" class="mb-4 flex items-center gap-3">
    <label class="text-sm font-bold">Role:</label>
    <select name="role_id" onchange="this.form.submit()"
            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
        @foreach ($roles as $r)
            <option value="{{ $r->id }}" @selected($r->id === $role->id)>{{ $r->label }}</option>
        @endforeach
    </select>
</form>

@if ($locked)
    <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Admin memiliki seluruh hak akses dan tidak dapat diubah.
    </div>
@endif

<form method="POST" action="{{ route('users.access.update') }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="role_id" value="{{ $role->id }}">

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
                    @php $p = $perms[$module] ?? null; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">{{ $moduleLabel }}</td>
                        @foreach ($cols as $action => $label)
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" name="perm[{{ $module }}][{{ $action }}]" value="1"
                                       @checked($locked || ($p && $p->{'can_' . $action}))
                                       @disabled($locked)
                                       class="h-5 w-5 rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p class="mt-3 text-xs text-slate-400">
        Tambah, Ubah, dan Hapus otomatis ikut mengaktifkan Lihat. Modul Pengguna, Pengaturan, dan Audit Log khusus Admin.
    </p>

    <div class="mt-4 flex justify-end gap-3">
        <a href="{{ route('users.index') }}" class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Batal</a>
        @unless ($locked)
            <button type="submit"
                    class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg">
                Simpan Hak Akses
            </button>
        @endunless
    </div>
</form>
@endsection