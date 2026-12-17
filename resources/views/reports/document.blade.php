<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        @page { margin: 16mm 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #111; }
        h1 { font-size: 16px; margin: 0; }
        h2 { font-size: 13px; margin: 10px 0 2px; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; }
        .list { margin-top: 10px; }
        .list th, .list td { border: 1px solid #555; padding: 4px 6px; text-align: left; vertical-align: top; }
        .list th { background: #e8e8f5; }
        .r { text-align: right !important; }
        .sum td { padding: 1px 8px 1px 0; }
        .sign { margin-top: 40px; }
        .sign td { width: 50%; text-align: center; }
        .btn { margin-bottom: 14px; padding: 8px 16px; cursor: pointer; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    @if ($mode === 'print')
        <button class="btn no-print" onclick="window.print()">Cetak</button>
    @endif

    {{-- Kop --}}
    <h1>{{ $org['name'] }}</h1>
    @if ($org['address'])
        <div class="muted">{{ $org['address'] }}</div>
    @endif

    <h2>{{ $report['title'] }}</h2>
    <div class="muted">Periode: {{ $report['period'] }}</div>
    @if ($report['filters'])
        <div class="muted">{{ implode(' · ', $report['filters']) }}</div>
    @endif
    @if ($report['note'])
        <div class="muted"><i>{{ $report['note'] }}</i></div>
    @endif

    {{-- Ringkasan --}}
    <table class="sum" style="width:auto; margin-top:8px;">
        @foreach ($report['summary'] as $label => $value)
            <tr><td>{{ $label }}</td><td>: <b>{{ number_format($value, 0, ',', '.') }}</b></td></tr>
        @endforeach
    </table>

    {{-- Tabel --}}
    <table class="list">
        <thead>
            <tr>
                <th>No</th>
                @foreach ($report['headings'] as $i => $heading)
                    <th class="{{ in_array($i, $report['numeric']) ? 'r' : '' }}">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $n => $row)
                <tr>
                    <td>{{ $n + 1 }}</td>
                    @foreach ($row as $i => $value)
                        <td class="{{ in_array($i, $report['numeric']) ? 'r' : '' }}">{{ \App\Services\ReportService::cell($report, $i, $value) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report['headings']) + 1 }}" style="text-align:center">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted" style="margin-top:10px;">
        Dicetak oleh {{ auth()->user()->name }} pada {{ now()->format('d/m/Y H:i') }}
    </p>

    <table class="sign">
        <tr>
            <td>Dibuat oleh<br><br><br><br>( {{ auth()->user()->name }} )</td>
            <td>Mengetahui<br><br><br><br>( ................... )</td>
        </tr>
    </table>
</body>
</html>