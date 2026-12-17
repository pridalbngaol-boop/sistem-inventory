<?php

namespace App\Http\Controllers;

use App\Models\OutgoingTransaction;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OutgoingController extends TransactionController
{
    // Daftar tujuan / unit peminta
    private const DESTINATIONS = ['Bagian Umum', 'Bagian Keuangan', 'Bagian IT', 'Bagian HRD', 'Bagian Produksi'];

    protected string $model = OutgoingTransaction::class;
    protected string $module = 'outgoing';
    protected string $table = 'outgoing_transactions';
    protected string $prefix = 'BK';
    protected string $title = 'Barang Keluar';
    protected string $formTitle = 'Barang Keluar';
    protected string $indexTitle = 'Riwayat Barang Keluar';
    protected string $moveType = 'out';
    protected string $moveLabel = 'Barang keluar';
    protected int $direction = -1;
    protected bool $allowDraft = false;   // sesuai desain: langsung simpan transaksi

    protected string $partyColumn = 'destination';
    protected string $partyLabel = 'Tujuan / Unit Peminta';
    protected string $partyShort = 'Tujuan';
    protected string $partyPlaceholder = 'Pilih tujuan';
    protected string $refField = 'request_no';
    protected string $refLabel = 'No. Permintaan';
    protected string $refPlaceholder = 'PRM-xxxx';
    protected bool $refRequired = false;
    protected string $notesLabel = 'Keperluan';
    protected string $notesPlaceholder = 'Keperluan pengeluaran barang';

    protected array $headerFields = ['destination', 'request_no', 'notes'];

    protected function headerRules(bool $final): array
    {
        return [
            'destination' => ['required', Rule::in(self::DESTINATIONS)],
            'request_no'  => ['nullable', 'string', 'max:50'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function partyOptions(bool $activeOnly = false): array
    {
        return array_combine(self::DESTINATIONS, self::DESTINATIONS);
    }

    // Aturan bisnis: barang keluar ditolak jika stok tidak cukup
    protected function checkStock(Model $tx): void
    {
        foreach ($tx->details as $d) {
            // Baca stok dengan kunci, supaya tidak berubah saat diperiksa
            $available = (int) Stock::where('item_id', $d->item_id)
                ->where('location_id', $d->location_id)
                ->lockForUpdate()
                ->value('quantity');

            if ($d->quantity > $available) {
                throw ValidationException::withMessages([
                    'rows' => ["Stok {$d->item->name} ({$d->item->code}) di {$d->location->full_name} tidak cukup. "
                             . "Tersedia {$available}, diminta {$d->quantity}."],
                ]);
            }
        }
    }
}