@extends('layouts.app')
@section('title', 'Dashboard')
@section('breadcrumb', 'Beranda / Dashboard')

@section('content')
@php
    $input = 'rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500';

    // Warna kartu statistik
    $cardColors = [
        'items'    => 'from-indigo-500 to-violet-600',
        'incoming' => 'from-emerald-500 to-cyan-500',
        'outgoing' => 'from-amber-400 to-orange-500',
        'low'      => 'from-rose-500 to-pink-500',
    ];

    // Warna batang stok per kategori
    $barColors = [
        'from-indigo-500 to-violet-600', 'from-emerald-400 to-teal-500', 'from-amber-400 to-orange-500',
        'from-rose-400 to-pink-500', 'from-fuchsia-500 to-purple-500', 'from-sky-400 to-blue-500',
    ];
@endphp

{{-- Filter periode --}}
<form method="GET" class="mb-5 flex flex-wrap items-center gap-3">
    <label class="text-sm font-bold">Periode:</label>
    <select name="period" class="{{ $input }}">
        @foreach ($periods as $key => $label)
            <option value="{{ $key }}" @selected($period === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit"
            class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold hover:bg-slate-50">Terapkan</button>
</form>

@if (empty($cards) && !$chart)
    <div class="rounded-2xl bg-white p-10 text-center text-slate-400 shadow">
        Akun Anda belum memiliki akses ke ringkasan data. Hubungi Admin untuk mengatur hak akses.
    </div>
@endif

{{-- Kartu statistik --}}
@if (!empty($cards))
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $c)
            <a href="{{ $c['url'] }}"
               class="relative overflow-hidden rounded-2xl bg-gradient-to-br {{ $cardColors[$c['key']] }} p-5 text-white shadow-lg transition hover:-translate-y-0.5">
                <span class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/15"></span>
                <span class="absolute -bottom-8 right-10 h-20 w-20 rounded-full bg-white/10"></span>
                <p class="relative text-sm opacity-90">{{ $c['label'] }}</p>
                <p class="relative mt-1 text-4xl font-extrabold">{{ $c['value'] }}</p>
                <p class="relative mt-1 text-xs opacity-80">{{ $c['sub'] }}</p>
            </a>
        @endforeach
    </div>
@endif

{{-- Grafik dan stok per kategori --}}
@if ($chart || $canStocks)
    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        @if ($chart)
            <div class="rounded-2xl bg-white p-5 shadow lg:col-span-2">
                <h2 class="font-bold">Grafik Barang Masuk vs Keluar (6 bulan)</h2>
                <div class="relative mt-3 h-72">
                    <canvas id="flowChart"></canvas>
                </div>
                @if ($chart['empty'])
                    <p class="mt-2 text-center text-xs text-slate-400">Belum ada transaksi dalam 6 bulan terakhir.</p>
                @endif
            </div>
        @endif

        @if ($canStocks)
            @php $max = max(1, (int) $categories->max('total')); @endphp
            <div class="rounded-2xl bg-white p-5 shadow {{ $chart ? '' : 'lg:col-span-3' }}">
                <h2 class="font-bold">Stok per Kategori</h2>
                <p class="mb-3 text-xs text-slate-400">Jumlah stok seluruh satuan</p>

                @forelse ($categories as $i => $cat)
                    <div class="mb-3 flex items-center gap-3">
                        <span class="w-24 shrink-0 truncate text-sm">{{ $cat->name }}</span>
                        <div class="h-5 flex-1 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-gradient-to-r {{ $barColors[$i % count($barColors)] }}"
                                 style="width: {{ max(2, round(((int) $cat->total) / $max * 100)) }}%"></div>
                        </div>
                        <span class="w-14 shrink-0 text-right text-sm font-bold">{{ number_format((int) $cat->total, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-400">Belum ada data kategori.</p>
                @endforelse
            </div>
        @endif
    </div>
@endif

{{-- Tabel barang stok minimum --}}
@if ($canStocks)
    <div class="mb-2 flex items-center justify-between">
        <h2 class="font-bold">Barang Stok Minimum</h2>
        @if ($lowCount > $lowItems->count())
            <a href="{{ route('stocks.index', ['low' => 1]) }}" class="text-sm font-semibold text-indigo-700">
                Lihat semua ({{ $lowCount }})
            </a>
        @endif
    </div>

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
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($lowItems as $item)
                    @php $qty = (int) $item->total_qty; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3">{{ $item->code }}</td>
                        <td class="px-4 py-3">{{ $item->name }}</td>
                        <td class="px-4 py-3">{{ $item->category?->name ?? '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 font-bold text-red-600">{{ $qty }} {{ $item->unit?->name }}</td>
                        <td class="px-4 py-3">{{ $item->min_stock }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $qty <= 0 ? 'bg-red-700 text-white' : 'bg-rose-500 text-white' }}">
                                {{ $qty <= 0 ? 'Habis' : 'Minimum' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-400">Tidak ada barang di bawah stok minimum.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

{{-- Grafik batang (Chart.js dimuat hanya di halaman ini) --}}
@if ($chart)
    <script>
        window.dashboardChart = @json($chart);

        document.addEventListener('DOMContentLoaded', () => {
            if (!window.loadChart) { return; }

            window.loadChart().then((Chart) => {
                new Chart(document.getElementById('flowChart'), {
                    type: 'bar',
                    data: {
                        labels: window.dashboardChart.labels,
                        datasets: window.dashboardChart.datasets.map((d) => ({ ...d, borderRadius: 6, maxBarThickness: 28 })),
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } } },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } },
                            x: { grid: { display: false } },
                        },
                    },
                });
            });
        });
    </script>
@endif
@endsection