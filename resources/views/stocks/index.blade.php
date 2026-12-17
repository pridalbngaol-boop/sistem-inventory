@extends('layouts.app')
@section('title', 'Manajemen Stok')
@section('breadcrumb', 'Beranda / Stok / Stok Tersedia')

@section('content')
@php
    $me    = auth()->user();
    $input = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<div x-data="{ minModal: false, minItem: { id: null, name: '', min: 0 } }">
    @include('stocks._tabs')

    {{-- Pencarian dan filter --}}
    <form method="GET" class="mb-4 flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama barang..."
               class="{{ $input }} w-64">

        <select name="category_id" onchange="this.form.submit()" class="{{ $input }}">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>

        <select name="location_id" onchange="this.form.submit()" class="{{ $input }}">
            <option value="">Semua Lokasi</option>
            @foreach ($locations as $id => $name)
                <option value="{{ $id }}" @selected((string) request('location_id') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="low" value="1" @checked(request()->boolean('low')) onchange="this.form.submit()"
                   class="h-5 w-5 rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
            Hanya stok minimum
        </label>

        <button type="submit"
                class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Cari</button>

        @if ($me->canAccess('stocks', 'create'))
            <a href="{{ route('stocks.transfer') }}"
               class="ml-auto rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg">
                + Mutasi Antar Lokasi
            </a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-indigo-50 text-indigo-800">
                <tr>
                    <th class="px-4 py-3 font-bold">Kode</th>
                    <th class="px-4 py-3 font-bold">Nama Barang</th>
                    <th class="px-4 py-3 font-bold">Kategori</th>
                    <th class="px-4 py-3 font-bold">Stok</th>
                    <th class="px-4 py-3 font-bold">Stok Min</th>
                    <th class="px-4 py-3 font-bold">Status</th>
                    <th class="px-4 py-3 font-bold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    @php
                        $qty = (int) ($item->total_qty ?? 0);
                        [$statusLabel, $statusClass] = match (true) {
                            $qty <= 0                => ['Habis', 'bg-red-700 text-white'],
                            $qty <= $item->min_stock => ['Minimum', 'bg-rose-500 text-white'],
                            default                  => ['Aman', 'bg-emerald-100 text-emerald-700'],
                        };
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3">{{ $item->code }}</td>
                        <td class="px-4 py-3">
                            {{ $item->name }}
                            @unless ($item->is_active)
                                <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-500">Nonaktif</span>
                            @endunless
                        </td>
                        <td class="px-4 py-3">{{ $item->category?->name ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 {{ $qty <= $item->min_stock ? 'font-bold text-red-600' : '' }}">
                            {{ $qty }} {{ $item->unit?->name }}
                        </td>
                        <td class="px-4 py-3">{{ $item->min_stock }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('stocks.card', ['item_id' => $item->id]) }}"
                               class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Kartu</a>

                            @if ($me->canAccess('stocks', 'update'))
                                <button type="button"
                                        @click='minItem = @json(['id' => $item->id, 'name' => $item->name, 'min' => $item->min_stock], JSON_HEX_APOS); minModal = true'
                                        class="rounded-full bg-indigo-50 px-4 py-1.5 text-xs font-bold text-indigo-700">Atur Min</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-400">Tidak ada data stok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
        <span>Menampilkan {{ $items->firstItem() ?? 0 }}-{{ $items->lastItem() ?? 0 }} dari {{ number_format($items->total(), 0, ',', '.') }} barang</span>
        <div>{{ $items->onEachSide(1)->links() }}</div>
    </div>

    {{-- Modal Atur Stok Minimum --}}
    <div x-show="minModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="minModal = false" class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="bg-indigo-50 px-6 py-3 font-bold text-indigo-800">Atur Stok Minimum</div>

            <form method="POST" :action="'{{ url('/stocks/min') }}/' + minItem.id" class="px-6 py-5">
                @csrf
                @method('PUT')
                <p class="mb-3 text-sm text-slate-700" x-text="minItem.name"></p>
                <label class="mb-1 block text-sm font-semibold">Stok Minimum</label>
                <input type="number" name="min_stock" min="0" x-model="minItem.min" class="{{ $input }} w-full">
                <p class="mt-1 text-xs text-slate-400">Notifikasi muncul jika stok sama dengan atau di bawah angka ini.</p>

                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" @click="minModal = false"
                            class="rounded-xl border border-slate-300 px-5 py-2 text-sm font-semibold">Batal</button>
                    <button type="submit"
                            class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection