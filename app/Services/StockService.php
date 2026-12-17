<?php

namespace App\Services;

use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Ubah stok satu barang di satu lokasi lalu catat mutasinya.
     * $qty positif = bertambah, negatif = berkurang.
     * Melempar RuntimeException jika stok akan menjadi minus.
     */
    public static function apply(int $itemId, int $locationId, int $qty, string $type,
                                 ?string $ref = null, ?string $notes = null, $date = null): StockMovement
    {
        return DB::transaction(function () use ($itemId, $locationId, $qty, $type, $ref, $notes, $date) {
            // Kunci baris stok agar aman dari perubahan bersamaan
            $stock = Stock::where('item_id', $itemId)
                ->where('location_id', $locationId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $stock = Stock::create(['item_id' => $itemId, 'location_id' => $locationId, 'quantity' => 0]);
            }

            $balance = $stock->quantity + $qty;

            if ($balance < 0) {
                throw new \RuntimeException('Stok tidak mencukupi.');
            }

            $stock->update(['quantity' => $balance]);

            $movement = StockMovement::create([
                'item_id'       => $itemId,
                'location_id'   => $locationId,
                'type'          => $type,
                'movement_date' => $date ? Carbon::parse($date)->toDateString() : now()->toDateString(),
                'quantity'      => $qty,
                'balance_after' => $balance,
                'reference_no'  => $ref,
                'notes'         => $notes,
                'user_id'       => auth()->id(),
            ]);

            // Aturan bisnis: buat notifikasi jika stok menyentuh batas minimum
            NotificationService::checkLowStock($itemId, $qty, $type);

            return $movement;
        });
    }
}