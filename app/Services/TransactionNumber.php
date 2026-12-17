<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class TransactionNumber
{
    /**
     * Nomor transaksi berikutnya, mis. BM-2026-0046 atau SO-2026-001.
     * $lock = true dipakai saat menyimpan (di dalam DB::transaction).
     * $pad  = jumlah digit nomor urut.
     */
    public static function next(string $prefix, string $table, bool $lock = false, int $pad = 4): string
    {
        $year = now()->year;

        $query = DB::table($table)
            ->where('transaction_no', 'like', "{$prefix}-{$year}-%")
            ->orderByRaw('LENGTH(transaction_no) DESC')
            ->orderByDesc('transaction_no');

        if ($lock) {
            $query->lockForUpdate();
        }

        $last   = $query->value('transaction_no');
        $number = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

        return sprintf('%s-%d-%0' . $pad . 'd', $prefix, $year, $number);
    }
}