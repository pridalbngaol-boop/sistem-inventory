@extends('layouts.app')

@php
    $tabs  = ['profile' => 'Profil Organisasi', 'config' => 'Konfigurasi Aplikasi', 'backup' => 'Backup Data'];
    $input = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
    $off   = 'w-full rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm text-slate-500';
    $btn   = 'rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60';
    $logo  = \App\Models\Setting::get('org_logo');
    $s     = fn ($k, $d = null) => \App\Models\Setting::get($k, $d);
@endphp

@section('title', 'Pengaturan Sistem')
@section('breadcrumb', 'Beranda / Pengaturan / ' . $tabs[$tab])

@section('content')
<div class="mb-4 flex flex-wrap gap-2">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('settings.index', ['tab' => $key]) }}"
           class="rounded-xl px-5 py-2.5 text-sm font-bold {{ $tab === $key ? 'bg-gradient-to-r from-indigo-500 to-violet-600 text-white shadow-lg' : 'bg-white text-indigo-800' }}">{{ $label }}</a>
    @endforeach
</div>

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
        <ul class="list-inside list-disc">@foreach ($errors->all() as $m) <li>{{ $m }}</li> @endforeach</ul>
    </div>
@endif

{{-- ===================== TAB 1: PROFIL ORGANISASI ===================== --}}
@if ($tab === 'profile')
<form method="POST" action="{{ route('settings.profile') }}" enctype="multipart/form-data"
      x-data="{ loading: false, preview: '{{ $logo ? asset('storage/' . $logo) : '' }}' }" @submit="loading = true"
      class="rounded-2xl bg-white p-6 shadow">
    @csrf @method('PUT')

    <div class="flex flex-col gap-6 lg:flex-row">
        <div class="w-full lg:w-64">
            <div class="flex h-48 items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-indigo-200 bg-indigo-50">
                <img x-show="preview" x-cloak :src="preview" alt="Logo" class="max-h-full max-w-full object-contain">
                <span x-show="!preview" class="text-sm text-slate-400">Logo Organisasi</span>
            </div>
            <label class="mt-3 block cursor-pointer rounded-xl border border-slate-300 py-2.5 text-center text-sm font-semibold hover:bg-slate-50">
                Unggah Logo
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="hidden"
                       @change="preview = URL.createObjectURL($event.target.files[0])">
            </label>
            <p class="mt-1 text-xs text-slate-400">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
            @if ($logo)
                <label class="mt-2 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-indigo-300 text-indigo-600"> Hapus logo
                </label>
            @endif
        </div>

        <div class="grid flex-1 gap-5 md:grid-cols-2">
            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-semibold">Nama Organisasi <span class="text-red-500">*</span></label>
                <input type="text" name="org_name" value="{{ old('org_name', $s('org_name')) }}" placeholder="Nama Organisasi" class="{{ $input }}">
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-semibold">Alamat</label>
                <textarea name="org_address" rows="3" placeholder="Alamat lengkap organisasi" class="{{ $input }}">{{ old('org_address', $s('org_address')) }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Telepon</label>
                <input type="text" name="org_phone" value="{{ old('org_phone', $s('org_phone')) }}" placeholder="021-xxxxxxx" class="{{ $input }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Email</label>
                <input type="email" name="org_email" value="{{ old('org_email', $s('org_email')) }}" placeholder="info@organisasi.com" class="{{ $input }}">
            </div>
            <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-semibold">Website</label>
                <input type="text" name="org_website" value="{{ old('org_website', $s('org_website')) }}" placeholder="https://" class="{{ $input }}">
            </div>
        </div>
    </div>

    <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
        <a href="{{ route('settings.index', ['tab' => 'profile']) }}" class="rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold">Batal</a>
        <button type="submit" :disabled="loading" class="{{ $btn }}">
            <span x-show="!loading">Simpan</span><span x-show="loading" x-cloak>Menyimpan...</span>
        </button>
    </div>
</form>
@endif

{{-- ===================== TAB 2: KONFIGURASI ===================== --}}
@if ($tab === 'config')
<form method="POST" action="{{ route('settings.config') }}" x-data="{ loading: false }" @submit="loading = true"
      class="rounded-2xl bg-white p-6 shadow">
    @csrf @method('PUT')

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-semibold">Format Kode Barang</label>
            <input type="text" value="BRG-{000}" disabled class="{{ $off }}">
            <p class="mt-1 text-xs text-slate-400">Ditetapkan sistem (otomatis berurutan).</p>
        </div>
        <div>
            <label class="mb-1 block text-sm font-semibold">Format No. Transaksi</label>
            <input type="text" value="BM-{YYYY}-{0000}" disabled class="{{ $off }}">
            <p class="mt-1 text-xs text-slate-400">Ditetapkan sistem (BM, BK, SO, TR per tahun).</p>
        </div>
        <div>
            <label class="mb-1 block text-sm font-semibold">Stok Minimum Default <span class="text-red-500">*</span></label>
            <input type="number" name="default_min_stock" min="0" value="{{ old('default_min_stock', $s('default_min_stock', 10)) }}" class="{{ $input }}">
            <p class="mt-1 text-xs text-slate-400">Nilai awal pada form Tambah Barang.</p>
        </div>
        <div>
            <label class="mb-1 block text-sm font-semibold">Timeout Sesi (menit) <span class="text-red-500">*</span></label>
            <input type="number" name="session_timeout" min="5" max="480" value="{{ old('session_timeout', $s('session_timeout', 30)) }}" class="{{ $input }}">
            <p class="mt-1 text-xs text-slate-400">Pengguna otomatis keluar jika tidak aktif selama waktu ini.</p>
        </div>
        <div>
            <label class="mb-1 block text-sm font-semibold">Zona Waktu</label>
            <input type="text" value="{{ config('app.timezone') }} (WIB)" disabled class="{{ $off }}">
        </div>
        <div>
            <label class="mb-1 block text-sm font-semibold">Bahasa</label>
            <input type="text" value="Bahasa Indonesia" disabled class="{{ $off }}">
        </div>
    </div>

    <div class="mt-5">
        <p class="mb-2 text-sm font-semibold">Notifikasi</p>
        <div class="space-y-2 text-sm">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="notif_low_stock" value="1" @checked(old('notif_low_stock', \App\Models\Setting::bool('notif_low_stock'))) class="h-5 w-5 rounded border-indigo-300 text-indigo-600"> Aktifkan notifikasi stok minimum
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="notif_transaction" value="1" @checked(old('notif_transaction', \App\Models\Setting::bool('notif_transaction'))) class="h-5 w-5 rounded border-indigo-300 text-indigo-600"> Aktifkan notifikasi transaksi
            </label>
            <label class="flex items-center gap-2 text-slate-400">
                <input type="checkbox" disabled class="h-5 w-5 rounded border-slate-300"> Kirim notifikasi ke email (belum tersedia)
            </label>
        </div>
    </div>

    <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
        <a href="{{ route('settings.index', ['tab' => 'config']) }}" class="rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold">Batal</a>
        <button type="submit" :disabled="loading" class="{{ $btn }}">
            <span x-show="!loading">Simpan</span><span x-show="loading" x-cloak>Menyimpan...</span>
        </button>
    </div>
</form>
@endif

{{-- ===================== TAB 3: BACKUP ===================== --}}
@if ($tab === 'backup')
@php
    $typeLabel = ['manual' => 'Manual', 'auto' => 'Otomatis', 'pre_restore' => 'Pra-Restore'];
    $schedule  = $s('backup_schedule', 'daily');
@endphp

<div x-data="{ restore: null }">
    <div class="mb-5 grid gap-4 rounded-2xl bg-white p-5 shadow md:grid-cols-2">
        <div>
            <h2 class="font-bold">Backup Manual</h2>
            <p class="mb-3 text-sm text-slate-500">Buat salinan seluruh data sistem saat ini.</p>
            <form method="POST" action="{{ route('settings.backup.run') }}" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <button type="submit" :disabled="loading" class="{{ $btn }}">
                    <span x-show="!loading">Backup Sekarang</span><span x-show="loading" x-cloak>Membuat backup...</span>
                </button>
            </form>
        </div>

        <div>
            <h2 class="font-bold">Backup Otomatis</h2>
            <form method="POST" action="{{ route('settings.backup.schedule') }}" class="mt-3 flex flex-wrap items-center gap-3">
                @csrf @method('PUT')
                <select name="backup_schedule" class="{{ $input }} max-w-xs">
                    <option value="daily" @selected($schedule === 'daily')>Setiap hari 00:00</option>
                    <option value="weekly" @selected($schedule === 'weekly')>Setiap Senin 00:00</option>
                    <option value="off" @selected($schedule === 'off')>Nonaktif</option>
                </select>
                <button type="submit" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Simpan</button>
            </form>
            <p class="mt-2 text-xs text-slate-400">Butuh scheduler Laravel berjalan (lihat README: <code>php artisan schedule:work</code>).</p>
        </div>
    </div>

    <h2 class="mb-2 font-bold">Riwayat Backup</h2>
    <div class="overflow-x-auto rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-indigo-50 text-indigo-800">
                <tr>
                    <th class="px-4 py-3 font-bold">Tanggal &amp; Waktu</th><th class="px-4 py-3 font-bold">Nama File</th>
                    <th class="px-4 py-3 font-bold">Ukuran</th><th class="px-4 py-3 font-bold">Jenis</th>
                    <th class="px-4 py-3 font-bold">Status</th><th class="px-4 py-3 font-bold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($backups as $b)
                    @php $ok = $b->status === 'success'; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3">{{ $b->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $b->filename }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $ok ? \App\Models\Backup::humanSize((int) $b->size) : '-' }}</td>
                        <td class="px-4 py-3">{{ $typeLabel[$b->type] ?? $b->type }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $ok ? 'bg-emerald-100 text-emerald-700' : 'bg-red-600 text-white' }}"
                                  @if (!$ok) title="{{ $b->error }}" @endif>{{ $ok ? 'Berhasil' : 'Gagal' }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($ok)
                                <a href="{{ route('settings.backup.download', $b->id) }}"
                                   class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Unduh</a>
                                <button type="button"
                                        @click='restore = @json(['action' => route('settings.backup.restore', $b->id), 'file' => $b->filename], JSON_HEX_APOS)'
                                        class="rounded-full bg-amber-50 px-4 py-1.5 text-xs font-bold text-amber-700">Restore</button>
                            @endif
                            @php
                                $payload = [
                                    'title' => 'Konfirmasi Hapus', 'message' => 'Hapus backup ' . $b->filename . '? Data yang dihapus tidak dapat dikembalikan.',
                                    'confirmText' => 'Ya, Hapus', 'action' => route('settings.backup.destroy', $b->id),
                                    'method' => 'DELETE', 'danger' => true,
                                ];
                            @endphp
                            <button type="button" @click='$dispatch("confirm-open", @json($payload, JSON_HEX_APOS))'
                                    class="rounded-full border border-red-200 bg-red-50 px-4 py-1.5 text-xs font-bold text-red-600">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada backup.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal restore: wajib kata sandi --}}
    <div x-show="restore" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="restore = null" class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="bg-amber-50 px-6 py-3 font-bold text-amber-800">Konfirmasi Restore</div>
            <form method="POST" :action="restore?.action" class="px-6 py-5">
                @csrf
                <p class="text-sm text-slate-700">Seluruh data saat ini akan <b>diganti</b> dengan isi <b x-text="restore?.file"></b>. Sistem membuat backup pengaman lebih dulu, lalu Anda diminta masuk kembali.</p>
                <label class="mb-1 mt-4 block text-sm font-semibold">Kata sandi Anda</label>
                <input type="password" name="password" required autocomplete="current-password" class="{{ $input }}">
                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" @click="restore = null" class="rounded-xl border border-slate-300 px-5 py-2 text-sm font-semibold">Batal</button>
                    <button type="submit" class="rounded-xl bg-red-600 px-5 py-2 text-sm font-semibold text-white">Ya, Restore</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection