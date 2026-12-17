<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        // Peta kode => id supaya data ditulis dengan kode yang mudah dibaca
        $cat = Category::pluck('id', 'code');
        $unit = Unit::pluck('id', 'code');
        $sup = Supplier::pluck('id', 'code');
        $loc = Location::pluck('id', 'code');

        // [kode, nama, kategori, satuan, supplier, lokasi, stok, stok minimum]
        $items = [
            ['BRG-001', 'Kertas A4 80gsm',       'KT-01', 'ST-06', 'SP-01', 'LK-01', 8,   20],
            ['BRG-002', 'Pulpen Hitam',          'KT-01', 'ST-02', 'SP-02', 'LK-01', 45,  15],
            ['BRG-003', 'Buku Tulis A5',         'KT-01', 'ST-01', 'SP-01', 'LK-01', 60,  20],
            ['BRG-004', 'Spidol Whiteboard',     'KT-01', 'ST-02', 'SP-02', 'LK-02', 30,  10],
            ['BRG-005', 'Map Folder',            'KT-01', 'ST-01', 'SP-05', 'LK-02', 120, 40],
            ['BRG-006', 'Stapler',               'KT-01', 'ST-01', 'SP-01', 'LK-02', 15,  5],
            ['BRG-014', 'Tinta Printer Hitam',   'KT-01', 'ST-01', 'SP-04', 'LK-02', 3,   10],
            ['BRG-015', 'Tinta Printer Warna',   'KT-01', 'ST-01', 'SP-04', 'LK-02', 12,  8],
            ['BRG-021', 'Mouse Wireless',        'KT-02', 'ST-03', 'SP-04', 'LK-04', 27,  10],
            ['BRG-022', 'Keyboard USB',          'KT-02', 'ST-03', 'SP-04', 'LK-04', 20,  8],
            ['BRG-023', 'Flashdisk 32GB',        'KT-02', 'ST-01', 'SP-04', 'LK-04', 40,  15],
            ['BRG-032', 'Cairan Pembersih 1L',   'KT-03', 'ST-04', 'SP-03', 'LK-03', 5,   12],
            ['BRG-033', 'Tisu Gulung',           'KT-03', 'ST-02', 'SP-05', 'LK-03', 25,  10],
            ['BRG-034', 'Sabun Cuci Tangan',     'KT-03', 'ST-04', 'SP-03', 'LK-03', 14,  6],
            ['BRG-040', 'Beras Premium',         'KT-05', 'ST-05', 'SP-05', 'LK-05', 300, 100],
            ['BRG-041', 'Gula Pasir',            'KT-05', 'ST-05', 'SP-05', 'LK-05', 120, 40],
            ['BRG-042', 'Minyak Goreng',         'KT-05', 'ST-04', 'SP-05', 'LK-05', 80,  30],
            ['BRG-043', 'Air Mineral Galon',     'KT-05', 'ST-01', 'SP-03', 'LK-05', 50,  20],
            ['BRG-051', 'Kabel HDMI 2m',         'KT-02', 'ST-01', 'SP-04', 'LK-04', 18,  5],
            ['BRG-052', 'Stop Kontak 4 Lubang',  'KT-02', 'ST-01', 'SP-04', 'LK-04', 22,  8],
            ['BRG-060', 'Sapu Lantai',           'KT-03', 'ST-01', 'SP-03', 'LK-03', 22,  8],
            ['BRG-061', 'Kursi Kantor',          'KT-04', 'ST-03', 'SP-02', 'LK-05', 10,  3],
            ['BRG-062', 'Meja Lipat',            'KT-04', 'ST-03', 'SP-02', 'LK-05', 6,   2],
        ];

        foreach ($items as [$code, $name, $c, $u, $s, $l, $stock, $min]) {
            $item = Item::updateOrCreate(['code' => $code], [
                'name'        => $name,
                'category_id' => $cat[$c],
                'unit_id'     => $unit[$u],
                'supplier_id' => $sup[$s],
                'location_id' => $loc[$l],
                'min_stock'   => $min,
                'is_active'   => true,
            ]);

            // Saldo awal hanya dibuat sekali (aman jika seeder dijalankan ulang)
            if (!$item->movements()->where('type', 'initial')->exists()) {
                StockService::apply($item->id, $item->location_id, $stock, 'initial', null, 'Saldo awal');
            }
        }
    }
}