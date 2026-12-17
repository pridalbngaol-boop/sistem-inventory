<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        // Aman dijalankan ulang: lewati jika data contoh sudah ada
        if (DB::table('audit_logs')->where('description', 'Menambah BM-2026-0046')->exists()) {
            return;
        }

        $users = User::whereIn('username', ['budi', 'andi', 'siti'])->pluck('id', 'username');
        $ips   = ['budi' => '192.168.1.5', 'andi' => '192.168.1.20', 'siti' => '192.168.1.12'];

        // [pengguna, modul, aksi, keterangan, data lama, data baru, berapa jam lalu]
        $samples = [
            ['siti', 'Barang Masuk', 'Tambah', 'Menambah BM-2026-0046', null, null, 2],
            ['budi', 'Manajemen Pengguna', 'Ubah', 'Mengubah role user rina',
                ['Nama' => 'Rina Putri', 'Email' => 'rina@mail.com', 'Role' => 'Viewer', 'Status' => 'Aktif'],
                ['Nama' => 'Rina Putri', 'Email' => 'rina@mail.com', 'Role' => 'Petugas Gudang', 'Status' => 'Tidak Aktif'], 3],
            ['andi', 'Barang Keluar', 'Tambah', 'Menambah BK-2026-0031', null, null, 5],
            ['siti', 'Master Barang', 'Hapus', 'Menghapus BRG-099', ['code' => 'BRG-099', 'name' => 'Barang Uji', 'min_stock' => 5], null, 7],
            ['budi', 'Autentikasi', 'login', 'Login berhasil', null, null, 8],
            ['siti', 'Stock Opname', 'Ubah', 'Penyesuaian SO-2026-011', ['Status' => 'Draft'], ['Status' => 'Selesai', 'Barang dengan selisih' => 3], 20],
            ['budi', 'Pengaturan', 'Ubah', 'Mengubah profil organisasi', ['Nama Organisasi' => 'Nama Organisasi'], ['Nama Organisasi' => 'PT Maju Bersama'], 30],
        ];

        // Tambahan acak (angka tetap supaya hasilnya selalu sama)
        mt_srand(77);
        $pool = [
            ['Barang Masuk', 'Tambah', 'Menambah BM-2026-%04d'], ['Barang Keluar', 'Tambah', 'Menambah BK-2026-%04d'],
            ['Master Barang', 'Ubah', 'Mengubah BRG-%03d'], ['Data Supplier', 'Ubah', 'Mengubah SP-%02d'],
            ['Kategori Barang', 'Tambah', 'Menambah KT-%02d'], ['Autentikasi', 'login', 'Login berhasil'],
            ['Autentikasi', 'logout', 'Logout'], ['Manajemen Stok', 'Tambah', 'Mutasi lokasi TR-2026-%04d'],
        ];
        $names = array_keys($ips);

        for ($i = 0; $i < 32; $i++) {
            [$module, $action, $text] = $pool[mt_rand(0, count($pool) - 1)];
            $samples[] = [$names[mt_rand(0, 2)], $module, $action, str_contains($text, '%') ? sprintf($text, mt_rand(1, 45)) : $text,
                null, null, mt_rand(36, 24 * 20)];
        }

        foreach ($samples as [$u, $module, $action, $desc, $old, $new, $hoursAgo]) {
            DB::table('audit_logs')->insert([
                'user_id'     => $users[$u] ?? null, 'module' => $module, 'action' => $action, 'description' => $desc,
                'old_data'    => $old ? json_encode($old) : null, 'new_data' => $new ? json_encode($new) : null,
                'ip_address'  => $ips[$u], 'created_at' => now()->subHours($hoursAgo)->subMinutes(mt_rand(0, 59)),
            ]);
        }
    }
}