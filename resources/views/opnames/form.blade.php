@extends('layouts.app')
@section('title', 'Pencatatan Stock Opname')
@section('breadcrumb', 'Beranda / Stok / Stock Opname / Form')

@section('content')
@php $input = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500'; @endphp

<script>
    window.opnameData = @json($js);

    document.addEventListener('alpine:init', () => {
        Alpine.data('opnameForm', () => ({
            rows: window.opnameData.rows,
            action: 'draft',
            loading: false,
            confirm: false,
            error: '',

            empty(v) { return v === '' || v === null || v === undefined; },

            // Selisih = stok fisik - stok sistem (kosong jika belum diisi)
            diff(row) { return this.empty(row.physical) ? null : Number(row.physical) - row.system; },

            show(n) { return n === null ? '' : (n > 0 ? '+' + n : String(n)); },

            get blank() { return this.rows.filter(r => this.empty(r.physical)).length; },

            get changed() { return this.rows.filter(r => { const d = this.diff(r); return d !== null && d !== 0; }).length; },

            // Tombol "Selesaikan & Sesuaikan Stok"
            finish() {
                if (this.blank > 0) {
                    this.error = 'Stok fisik ' + this.blank + ' barang belum diisi. Isi semua stok fisik sebelum menyelesaikan opname.';
                    return;
                }
                const noNotes = this.rows.filter(r => {
                    const d = this.diff(r);
                    return d !== 0 && !String(r.notes || '').trim();
                }).length;
                if (noNotes > 0) {
                    this.error = 'Keterangan wajib diisi untuk barang yang selisih (' + noNotes + ' barang).';
                    return;
                }
                this.error = '';
                this.confirm = true;
            },

            submitFinal() {
                this.confirm = false;
                this.action = 'final';
                this.loading = true;
                this.$nextTick(() => this.$refs.form.submit());
            },
        }));
    });
</script>

<form method="POST" action="{{ route('opnames.update', $opname->id) }}" x-ref="form" x-data="opnameForm()" class="space-y-6">
    @csrf
    @method('PUT')
    <input type="hidden" name="action" :value="action">

    {{-- Pesan kesalahan dari server --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Pesan kesalahan dari pemeriksaan di browser --}}
    <div x-show="error" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800" x-text="error"></div>

    {{-- Header --}}
    <div class="rounded-2xl bg-white p-6 shadow">
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-sm font-semibold">No. Opname</label>
                <input type="text" value="{{ $opname->transaction_no }}" readonly
                       class="{{ $input }} bg-indigo-50 font-bold text-indigo-700">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Tanggal</label>
                <input type="date" name="opname_date" max="{{ now()->format('Y-m-d') }}"
                       value="{{ old('opname_date', $opname->opname_date->format('Y-m-d')) }}" class="{{ $input }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Gudang</label>
                <input type="text" value="{{ $opname->warehouse }}" readonly class="{{ $input }} bg-slate-100 text-slate-500">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Penanggung Jawab</label>
                <input type="text" value="{{ $opname->user?->name }}" readonly class="{{ $input }} bg-slate-100 text-slate-500">
            </div>
        </div>
    </div>

    {{-- Daftar barang --}}
    <div class="rounded-2xl bg-white p-6 shadow">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-indigo-50 text-indigo-800">
                    <tr>
                        <th class="px-3 py-2 font-bold">Kode</th>
                        <th class="px-3 py-2 font-bold">Nama Barang</th>
                        <th class="px-3 py-2 font-bold">Lokasi</th>
                        <th class="px-3 py-2 font-bold">Stok Sistem</th>
                        <th class="px-3 py-2 font-bold">Stok Fisik</th>
                        <th class="px-3 py-2 font-bold">Selisih</th>
                        <th class="px-3 py-2 font-bold">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, i) in rows" :key="row.id">
                        <tr :class="diff(row) !== null && diff(row) !== 0 ? 'bg-amber-50/60' : ''">
                            <td class="whitespace-nowrap px-3 py-2" x-text="row.code"></td>
                            <td class="px-3 py-2" x-text="row.name"></td>
                            <td class="whitespace-nowrap px-3 py-2" x-text="row.location"></td>
                            <td class="whitespace-nowrap px-3 py-2"><span x-text="row.system"></span> <span x-text="row.unit"></span></td>
                            <td class="px-3 py-2">
                                <input type="hidden" :name="'lines[' + i + '][id]'" :value="row.id">
                                <input type="number" min="0" :name="'lines[' + i + '][physical]'" x-model="row.physical"
                                       class="w-24 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </td>
                            <td class="px-3 py-2 font-bold"
                                :class="diff(row) > 0 ? 'text-emerald-600' : (diff(row) < 0 ? 'text-rose-600' : '')"
                                x-text="show(diff(row))"></td>
                            <td class="px-3 py-2">
                                <input type="text" maxlength="255" :name="'lines[' + i + '][notes]'" x-model="row.notes"
                                       placeholder="Rusak / hilang / salah catat"
                                       :class="diff(row) !== null && diff(row) !== 0 && !String(row.notes || '').trim() ? 'border-red-400' : 'border-slate-300'"
                                       class="w-56 rounded-lg border px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <p class="mt-3 text-xs text-slate-400">
            Kolom Stok Fisik dan Keterangan diisi petugas. Selisih dihitung otomatis (fisik - sistem). Keterangan wajib diisi jika ada selisih.
        </p>
    </div>

    {{-- Tombol --}}
    <div class="flex flex-wrap justify-end gap-3">
        <a href="{{ route('opnames.index') }}"
           class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Batal</a>
        <button type="submit" @click="action = 'draft'" :disabled="loading"
                class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold disabled:opacity-60">Simpan Draft</button>
        <button type="button" @click="finish()" :disabled="loading"
                class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
            Selesaikan &amp; Sesuaikan Stok
        </button>
    </div>

    {{-- Konfirmasi penyesuaian --}}
    <div x-show="confirm" x-cloak @click.self="confirm = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="bg-indigo-50 px-6 py-3 font-bold text-indigo-800">Konfirmasi Penyesuaian</div>
            <div class="px-6 py-5 text-sm text-slate-700">
                <template x-if="changed > 0">
                    <div>
                        <p>Ditemukan <b x-text="changed"></b> barang dengan selisih stok.</p>
                        <p class="mt-1">Stok sistem akan disesuaikan dengan stok fisik. Lanjutkan?</p>
                    </div>
                </template>
                <template x-if="changed === 0">
                    <p>Tidak ada selisih stok. Opname akan diselesaikan tanpa penyesuaian. Lanjutkan?</p>
                </template>
            </div>
            <div class="flex justify-end gap-3 px-6 pb-5">
                <button type="button" @click="confirm = false"
                        class="rounded-xl border border-slate-300 px-5 py-2 text-sm font-semibold">Batal</button>
                <button type="button" @click="submitFinal()"
                        class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2 text-sm font-semibold text-white">Ya, Sesuaikan</button>
            </div>
        </div>
    </div>
</form>
@endsection