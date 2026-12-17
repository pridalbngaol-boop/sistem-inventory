@extends('layouts.app')
@section('title', 'Mutasi Antar Lokasi')
@section('breadcrumb', 'Beranda / Stok / Mutasi Antar Lokasi')

@section('content')
@php $input = 'w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500'; @endphp

<script>
    window.trData = @json($js);

    document.addEventListener('alpine:init', () => {
        Alpine.data('trForm', () => ({
            items: window.trData.items,
            stocks: window.trData.stocks,
            item_id: window.trData.old.item_id,
            from: window.trData.old.from,
            to: window.trData.old.to,
            loading: false,

            get item() {
                return this.items.find(i => String(i.id) === String(this.item_id));
            },

            // Saat barang dipilih, lokasi asal diisi lokasi utamanya
            pick() {
                if (this.item) { this.from = this.item.location_id; }
            },

            // Stok barang di lokasi asal
            get available() {
                if (!this.item_id || !this.from) { return null; }
                return this.stocks[this.item_id + '-' + this.from] ?? 0;
            },
        }));
    });
</script>

<form method="POST" action="{{ route('stocks.transfer.store') }}" x-data="trForm()" @submit="loading = true"
      class="max-w-3xl rounded-2xl bg-white p-6 shadow">
    @csrf

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-semibold">No. Transaksi</label>
            <input type="text" value="{{ $number }}" readonly class="{{ $input }} bg-indigo-50 font-bold text-indigo-700">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Tanggal <span class="text-red-500">*</span></label>
            <input type="date" name="transaction_date" max="{{ now()->format('Y-m-d') }}"
                   value="{{ old('transaction_date', now()->format('Y-m-d')) }}" class="{{ $input }}">
        </div>

        <div class="md:col-span-2">
            <label class="mb-1 block text-sm font-semibold">Barang <span class="text-red-500">*</span></label>
            <select name="item_id" x-model="item_id" @change="pick()" class="{{ $input }}">
                <option value="">Pilih barang</option>
                @foreach ($items as $it)
                    <option value="{{ $it->id }}">{{ $it->code }} - {{ $it->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Lokasi Asal <span class="text-red-500">*</span></label>
            <select name="from_location_id" x-model="from" class="{{ $input }}">
                <option value="">Pilih lokasi asal</option>
                @foreach ($locations as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500" x-show="available !== null" x-cloak>
                Stok tersedia: <b x-text="available"></b> <span x-text="item?.unit"></span>
            </p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Lokasi Tujuan <span class="text-red-500">*</span></label>
            <select name="to_location_id" x-model="to" class="{{ $input }}">
                <option value="">Pilih lokasi tujuan</option>
                @foreach ($locations as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Jumlah <span class="text-red-500">*</span></label>
            <input type="number" name="quantity" min="1" value="{{ old('quantity') }}" placeholder="0" class="{{ $input }}">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">Catatan</label>
            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Catatan (opsional)" class="{{ $input }}">
        </div>
    </div>

    <div class="mt-6 flex justify-end gap-3 border-t border-slate-200 pt-5">
        <a href="{{ route('stocks.movements') }}" class="rounded-xl border border-slate-300 px-6 py-2.5 text-sm font-semibold">Batal</a>
        <button type="submit" :disabled="loading"
                class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-6 py-2.5 text-sm font-bold text-white shadow-lg disabled:opacity-60">
            <span x-show="!loading">Simpan Mutasi</span>
            <span x-show="loading" x-cloak>Menyimpan...</span>
        </button>
    </div>
</form>
@endsection