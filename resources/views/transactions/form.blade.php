@extends('layouts.app')

@php
    $isEdit = $tx->exists;
    $mode   = $cfg['mode'];   // in | out
    $input  = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
    $cell   = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500';
    $date   = old('transaction_date', $tx->transaction_date?->format('Y-m-d') ?? now()->format('Y-m-d'));
@endphp

@section('title', $cfg['formTitle'])
@section('breadcrumb', 'Beranda / Transaksi / ' . $cfg['title'])

@section('content')
{{-- Data dan logika baris barang (Alpine.js) --}}
<script>
    window.txConfig = @json($js);

    document.addEventListener('alpine:init', () => {
        Alpine.data('txForm', () => ({
            mode: window.txConfig.mode,
            items: window.txConfig.items,
            stocks: window.txConfig.stocks,
            rows: window.txConfig.rows.length
                ? window.txConfig.rows
                : [{ item_id: '', location_id: '', quantity: '' }],
            action: 'final',
            loading: false,

            // Data barang yang dipilih pada satu baris
            item(row) {
                return this.items.find(i => String(i.id) === String(row.item_id));
            },

            // Saat barang dipilih, lokasi otomatis diisi lokasi utama barang
            pick(row) {
                const it = this.item(row);
                if (it) { row.location_id = it.location_id; }
            },

            // Stok tersedia pada barang + lokasi di baris itu
            available(row) {
                return this.stocks[row.item_id + '-' + row.location_id] ?? 0;
            },

            // Jumlah keluar melebihi stok tersedia?
            isOver(row) {
                return this.mode === 'out' && row.item_id !== '' && Number(row.quantity) > this.available(row);
            },

            get warnings() {
                return this.rows.filter(r => this.isOver(r)).map(r => this.item(r)?.code);
            },

            add() {
                this.rows.push({ item_id: '', location_id: '', quantity: '' });
            },

            remove(i) {
                this.rows.splice(i, 1);
                if (this.rows.length === 0) { this.add(); }
            },
        }));
    });
</script>

<form method="POST"
      action="{{ $isEdit ? route($cfg['module'] . '.update', $tx->id) : route($cfg['module'] . '.store') }}"
      x-data="txForm()" @submit="loading = true" class="space-y-6">
    @csrf
    @if ($isEdit) @method('PUT') @endif
    <input type="hidden" name="action" :value="action">

    {{-- Ringkasan semua pesan kesalahan --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Header transaksi --}}
    <div class="rounded-2xl bg-white p-6 shadow">
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-sm font-semibold">No. Transaksi</label>
                <input type="text" value="{{ $number }}" readonly
                       class="{{ $input }} bg-indigo-50 font-bold text-indigo-700">
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold">Tanggal <span class="text-red-500">*</span></label>
                <input type="date" name="transaction_date" value="{{ $date }}" max="{{ now()->format('Y-m-d') }}"
                       class="{{ $input }}">
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold">{{ $cfg['partyLabel'] }} <span class="text-red-500">*</span></label>
                <select name="{{ $cfg['partyColumn'] }}" class="{{ $input }}">
                    <option value="">{{ $cfg['partyPlaceholder'] }}</option>
                    @foreach ($parties as $val => $label)
                        <option value="{{ $val }}"
                            @selected((string) old($cfg['partyColumn'], $tx->{$cfg['partyColumn']}) === (string) $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold">
                    {{ $cfg['refLabel'] }} @if ($cfg['refRequired']) <span class="text-red-500">*</span> @endif
                </label>
                <input type="text" name="{{ $cfg['refField'] }}"
                       value="{{ old($cfg['refField'], $tx->{$cfg['refField']}) }}"
                       placeholder="{{ $cfg['refPlaceholder'] }}" class="{{ $input }}">
            </div>
        </div>
    </div>

    {{-- Detail barang --}}
    <div class="rounded-2xl bg-white p-6 shadow">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-bold">Detail Barang</h2>
            <button type="button" @click="add()"
                    class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold hover:bg-slate-50">+ Tambah Baris</button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-indigo-50 text-indigo-800">
                    <tr>
                        <th class="px-3 py-2 font-bold">No</th>
                        <th class="px-3 py-2 font-bold">Kode</th>
                        <th class="px-3 py-2 font-bold">Nama Barang</th>
                        <th class="px-3 py-2 font-bold">Lokasi</th>
                        @if ($mode === 'out')
                            <th class="px-3 py-2 font-bold">Stok Tersedia</th>
                        @endif
                        <th class="px-3 py-2 font-bold">{{ $mode === 'out' ? 'Jumlah Keluar' : 'Jumlah' }}</th>
                        <th class="px-3 py-2 font-bold">Satuan</th>
                        <th class="px-3 py-2 font-bold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, i) in rows" :key="i">
                        <tr class="align-top">
                            <td class="px-3 py-3" x-text="i + 1"></td>
                            <td class="whitespace-nowrap px-3 py-3" x-text="item(row)?.code ?? '-'"></td>
                            <td class="px-3 py-2">
                                <select :name="'rows[' + i + '][item_id]'" x-model="row.item_id" @change="pick(row)"
                                        class="{{ $cell }} min-w-[14rem]">
                                    <option value="">Pilih barang</option>
                                    @foreach ($items as $it)
                                        <option value="{{ $it->id }}">{{ $it->code }} - {{ $it->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-3 py-2">
                                <select :name="'rows[' + i + '][location_id]'" x-model="row.location_id"
                                        class="{{ $cell }} min-w-[10rem]">
                                    <option value="">Pilih lokasi</option>
                                    @foreach ($locations as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            @if ($mode === 'out')
                                <td class="px-3 py-3" :class="isOver(row) ? 'font-bold text-red-600' : ''"
                                    x-text="row.item_id ? available(row) : '-'"></td>
                            @endif
                            <td class="px-3 py-2">
                                <input type="number" min="1" :name="'rows[' + i + '][quantity]'" x-model="row.quantity"
                                       :class="isOver(row) ? 'border-red-400' : ''" class="{{ $cell }} w-28">
                            </td>
                            <td class="whitespace-nowrap px-3 py-3" x-text="item(row)?.unit ?? '-'"></td>
                            <td class="px-3 py-2">
                                <button type="button" @click="remove(i)"
                                        class="rounded-full border border-red-200 bg-red-50 px-4 py-1.5 text-xs font-bold text-red-600">Hapus</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Peringatan stok tidak cukup (barang keluar) --}}
        @if ($mode === 'out')
            <div x-show="warnings.length" x-cloak
                 class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Peringatan: jumlah keluar melebihi stok tersedia (<span x-text="warnings.join(', ')"></span>)
            </div>
        @endif
    </div>

    {{-- Catatan / keperluan --}}
    <div class="rounded-2xl bg-white p-6 shadow">
        <label class="mb-1 block text-sm font-semibold">{{ $cfg['notesLabel'] }}</label>
        <textarea name="notes" rows="3" placeholder="{{ $cfg['notesPlaceholder'] }}"
                  class="{{ $input }}">{{ old('notes', $tx->notes) }}</textarea>
    </div>

    {{-- Tombol --}}
    <div class="flex flex-wrap justify-end gap-3">
        <a href="{{ route($cfg['module'] . '.index') }}"
           class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold">Batal</a>

        @if ($cfg['allowDraft'])
            <button type="submit" @click="action = 'draft'" :disabled="loading"
                    class="rounded-xl border border-slate-300 bg-white px-6 py-2.5 text-sm font-semibold disabled:opacity-60">Simpan Draft</button>
        @endif

        <button type="submit" @click="action = 'final'" :disabled="loading"
                class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
            <span x-show="!loading">Simpan Transaksi</span>
            <span x-show="loading" x-cloak>Menyimpan...</span>
        </button>
    </div>
</form>
@endsection