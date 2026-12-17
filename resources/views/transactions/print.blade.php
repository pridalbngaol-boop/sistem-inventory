<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $tx->transaction_no }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; margin: 30px; color: #111; }
        h1 { font-size: 20px; margin: 0; }
        .sub { color: #555; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 3px 6px; border: 0; }
        .meta td:first-child { width: 220px; font-weight: bold; }
        .list th, .list td { border: 1px solid #444; padding: 6px 8px; text-align: left; }
        .list th { background: #eee; }
        .sign { display: flex; justify-content: space-around; margin-top: 70px; text-align: center; }
        .sign div { width: 200px; }
        .btn { margin-bottom: 16px; padding: 8px 16px; cursor: pointer; }
        @media print { .no-print { display: none; } body { margin: 10mm; } }
    </style>
</head>
<body>
    <button class="btn no-print" onclick="window.print()">Cetak</button>

    <h1>SISTEM INVENTORY</h1>
    <div class="sub">Bukti {{ $cfg['title'] }}</div>

    <table class="meta">
        @foreach ($summary as $label => $value)
            <tr><td>{{ $label }}</td><td>: {{ $value }}</td></tr>
        @endforeach
    </table>

    <br>
    <table class="list">
        <thead>
            <tr><th>No</th><th>Kode</th><th>Nama Barang</th><th>Lokasi</th><th>Jumlah</th><th>Satuan</th></tr>
        </thead>
        <tbody>
            @foreach ($tx->details as $d)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $d->item?->code }}</td>
                    <td>{{ $d->item?->name }}</td>
                    <td>{{ $d->location?->full_name }}</td>
                    <td>{{ $d->quantity }}</td>
                    <td>{{ $d->item?->unit?->name }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="4" style="text-align:right"><b>Total</b></td>
                <td colspan="2"><b>{{ $tx->details->sum('quantity') }}</b></td>
            </tr>
        </tbody>
    </table>

    <div class="sign">
        <div>Petugas<br><br><br><br>( {{ $tx->user?->name }} )</div>
        <div>Mengetahui<br><br><br><br>( ................... )</div>
    </div>

    <script>window.onload = function () { window.print(); };</script>
</body>
</html>