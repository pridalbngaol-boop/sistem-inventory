<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// Ekspor Excel: satu sheet berisi judul kolom dan seluruh baris laporan
class ReportExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private array $report)
    {
    }

    public function array(): array
    {
        return $this->report['rows'];
    }

    public function headings(): array
    {
        return $this->report['headings'];
    }

    // Nama sheet maksimal 31 karakter dan tanpa karakter khusus
    public function title(): string
    {
        return substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $this->report['title']), 0, 31);
    }

    // Baris judul dicetak tebal
    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}