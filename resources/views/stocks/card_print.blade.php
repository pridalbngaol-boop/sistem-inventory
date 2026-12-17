<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Stok {{ $item?->code }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; margin: 30px; color: #111; }
        h1 { font-size: 20px; margin: 0; }
        .sub { color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #444; padding: 6px 8px; text-align: left; }
        th { background: #eee; }
        .btn { margin-bottom: 16px; padding: 8px 16px; cursor: pointer; }
        @media print { .no-print { display: none; } body { margin: 10mm; } }
    </style>
</head>
<body>
    <button class="btn no-print" onclick="window.print()">Cetak</button>

    <h1>SISTEM INVENTORY</h1>
    <div class="sub">Kartu Stok</div>

    @if ($item)
        <div><b>{{ $item->code }} - {{ $item->name }}</b></div>
        <div>Satuan: {{ $item->unit?->name }} | Lokasi: {{ $item->location?->full_name }} | Stok Min: {{ $item->min_stock }}</div>
        <div>Periode: {{ request('from') ? \Carbon\Carbon::parse(request('from'))->format('d/m/Y') : 'Awal' }}
            s/d {{ request('to') ? \Carbon\Carbon::parse(request('to'))->format('d/m/Y') : 'Sekarang' }}</div>

        <table>
            <thead>
                <tr><th>Tanggal</th><th>Keterangan</th><th>No. Referensi</th><th>Masuk</th><th>Keluar</th><th>Saldo</th></tr>
            </thead>
            <tbody>
                @if (request()->filled('from'))
                    <tr>
                        <td>{{ \Carbon\Carbon::parse(request('from'))->format('d/m/Y') }}</td>
                        <td>Saldo awal</td><td>-</td><td>-</td><td>-</td><td>{{ $opening }}</td>
                    </tr>
                @endif
                @foreach ($rows as $r)
                    @php $m = $r['m']; $isInitial = $m->type === 'initial'; @endphp
                    <tr>
                        <td>{{ $m->movement_date?->format('d/m/Y') }}</td>
                        <td>{{ $m->notes ?? ($isInitial ? 'Saldo awal' : '-') }}</td>
                        <td>{{ $m->reference_no ?? '-' }}</td>
                        <td>{{ !$isInitial && $m->quantity > 0 ? $m->quantity : '-' }}</td>
                        <td>{{ !$isInitial && $m->quantity < 0 ? abs($m->quantity) : '-' }}</td>
                        <td>{{ $r['balance'] }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td></td><td><b>Saldo akhir</b></td><td></td>
                    <td><b>{{ $totalIn }}</b></td><td><b>{{ $totalOut }}</b></td><td><b>{{ $closing }}</b></td>
                </tr>
            </tbody>
        </table>
    @else
        <p>Barang tidak ditemukan.</p>
    @endif

    <script>window.onload = function () { window.print(); };</script>
</body>
</html>