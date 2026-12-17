<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Supplier;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // Kategori
        $categories = [
            ['KT-01', 'ATK', 'Alat tulis kantor'],
            ['KT-02', 'Elektronik', 'Perangkat elektronik kantor'],
            ['KT-03', 'Kebersihan', 'Perlengkapan kebersihan'],
            ['KT-04', 'Furnitur', 'Meja, kursi, lemari'],
            ['KT-05', 'Logistik', 'Bahan pokok & konsumsi'],
            ['KT-06', 'Lainnya', 'Kategori umum'],
        ];
        foreach ($categories as [$code, $name, $desc]) {
            Category::updateOrCreate(['code' => $code], ['name' => $name, 'description' => $desc]);
        }

        // Satuan (Rim ditambahkan karena dipakai barang Kertas A4)
        $units = [
            ['ST-01', 'Pieces', 'pcs', 'Satuan per buah'],
            ['ST-02', 'Box', 'box', 'Satuan per kotak'],
            ['ST-03', 'Unit', 'unit', 'Satuan per unit perangkat'],
            ['ST-04', 'Liter', 'liter', 'Satuan volume cairan'],
            ['ST-05', 'Kilogram', 'kg', 'Satuan berat'],
            ['ST-06', 'Rim', 'rim', 'Satuan per rim kertas'],
        ];
        foreach ($units as [$code, $name, $symbol, $desc]) {
            Unit::updateOrCreate(['code' => $code], ['name' => $name, 'symbol' => $symbol, 'description' => $desc]);
        }

        // Supplier
        $suppliers = [
            ['SP-01', 'PT Sinar Abadi', '021-5551234', 'sales@sinar.co.id', 'Pak Herman'],
            ['SP-02', 'CV Maju Jaya', '061-4567890', 'info@majujaya.com', 'Bu Lestari'],
            ['SP-03', 'UD Berkah', '0812-3456-789', 'berkah@mail.com', 'Pak Anwar'],
            ['SP-04', 'PT Global Tekno', '021-7778899', 'cs@globaltekno.id', 'Bu Dewi'],
            ['SP-05', 'Toko Sumber Rejeki', '061-1112233', 'sr@mail.com', 'Pak Ucok'],
        ];
        foreach ($suppliers as [$code, $name, $phone, $email, $contact]) {
            Supplier::updateOrCreate(['code' => $code], [
                'name' => $name, 'phone' => $phone, 'email' => $email,
                'contact_person' => $contact, 'is_active' => true,
            ]);
        }

        // Lokasi / gudang
        $locations = [
            ['LK-01', 'Gudang A', 'Rak 1', 200, 'ATK bagian depan'],
            ['LK-02', 'Gudang A', 'Rak 2', 200, 'ATK bagian belakang'],
            ['LK-03', 'Gudang B', 'Rak 1', 150, 'Kebersihan'],
            ['LK-04', 'Gudang B', 'Rak 3', 150, 'Elektronik'],
            ['LK-05', 'Gudang C', 'Rak 2', 500, 'Logistik'],
        ];
        foreach ($locations as [$code, $warehouse, $rack, $capacity, $desc]) {
            Location::updateOrCreate(['code' => $code], [
                'warehouse' => $warehouse, 'rack' => $rack, 'capacity' => $capacity, 'description' => $desc,
            ]);
        }
    }
}