<?php

namespace App\Services;
use App\Models\Backup;
use App\Models\Setting;
use App\Models\AppNotification;
use App\Models\Item;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class NotificationService
{
    // Simpan satu notifikasi
    public static function create(string $type, string $module, string $title,
                                  string $message, ?string $url = null): AppNotification
    {
        return AppNotification::create([
            'type'       => $type,
            'module'     => $module,
            'title'      => $title,
            'message'    => $message,
            'url'        => $url,
            'created_at' => now(),
        ]);
    }

    /**
     * Dipanggil setiap stok berubah. Notifikasi dibuat saat total stok barang
     * TURUN melewati batas minimum (dari di atas minimum menjadi sama/di bawahnya),
     * supaya tidak berulang pada setiap transaksi.
     * Saldo awal dan mutasi antar lokasi dilewati (total stok tidak berubah).
     */
    public static function checkLowStock(int $itemId, int $qty, string $type): void
    {
        if (in_array($type, ['initial', 'transfer_in', 'transfer_out'], true)) {
            return;
        }
                // Dimatikan lewat Pengaturan > Konfigurasi Aplikasi
        if (!Setting::bool('notif_low_stock')) {
            return;
        }

        $item = Item::with('unit')->find($itemId);
        if (!$item) {
            return;
        }

        $after  = (int) Stock::where('item_id', $itemId)->sum('quantity');
        $before = $after - $qty;
        $min    = (int) $item->min_stock;

        if ($before > $min && $after <= $min) {
            $unit = $item->unit?->name;

            $message = match (true) {
                $after <= 0    => "Stok habis (0 {$unit}), batas minimum {$min} {$unit}.",
                $after < $min  => "Stok tersisa {$after} {$unit}, di bawah batas minimum {$min} {$unit}.",
                default        => "Stok tersisa {$after} {$unit}, mencapai batas minimum {$min} {$unit}.",
            };

            self::create('low_stock', 'stocks', "Stok minimum: {$item->name}", $message,
                route('stocks.index', ['q' => $item->code], false));
        }
    }

    // Transaksi barang masuk / keluar berhasil disimpan (final)
    public static function transactionSaved(Model $tx, string $module): void
    {
        $isIn = $module === 'incoming';

        self::create(
            $module,
            $module,
            $isIn ? 'Barang masuk disimpan' : 'Barang keluar disimpan',
            "Transaksi {$tx->transaction_no} " . ($isIn ? 'dari ' : 'ke ') . ($tx->party_name ?? '-') . ' berhasil disimpan.',
            route("{$module}.show", $tx->id, false)
        );
    }

    // Stock opname selesai
    public static function opnameFinished(Model $opname, int $changed): void
    {
        self::create('opname', 'opnames', 'Stock opname selesai',
            "{$opname->transaction_no} selesai dengan {$changed} selisih stok.",
            route('opnames.show', $opname->id, false));
    
            if (!Setting::bool('notif_transaction')) {
            return;
        }
    }
        // Hasil backup (hanya terlihat oleh Admin, karena modul "settings")
    public static function backupFinished(Backup $backup): void
    {
        $url = route('settings.index', ['tab' => 'backup'], false);

        if ($backup->status === 'success') {
            $label = match ($backup->type) {
                'auto'        => 'Backup otomatis',
                'pre_restore' => 'Backup pengaman sebelum restore',
                default       => 'Backup manual',
            };

            self::create('backup', 'settings', 'Backup data berhasil',
                "{$label} selesai (" . Backup::humanSize((int) $backup->size) . ').', $url);
        } else {
            self::create('backup', 'settings', 'Backup data gagal',
                'Backup gagal dibuat: ' . ($backup->error ?: 'kesalahan tidak diketahui') . '.', $url);
        }
    }

    // Jumlah notifikasi belum dibaca (untuk badge di header)
    public static function unreadCount(User $user): int
    {
        return AppNotification::visibleTo($user)->unreadFor($user)->count();
    }

    // Beberapa notifikasi terbaru yang belum dibaca (untuk pop-up di header)
    public static function latestUnread(User $user, int $limit = 3)
    {
        return AppNotification::visibleTo($user)->unreadFor($user)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit($limit)->get();
    }
}