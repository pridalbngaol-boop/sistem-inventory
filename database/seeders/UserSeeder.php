<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::pluck('id', 'name');

        // [nama, username, role, aktif]
        $users = [
            ['Budi Santoso',   'budi',   'admin',          true],
            ['Siti Aminah',    'siti',   'petugas_gudang', true],
            ['Andi Wijaya',    'andi',   'kepala_gudang',  true],
            ['Rina Putri',     'rina',   'petugas_gudang', false],
            ['Dedi Kurnia',    'dedi',   'viewer',         true],
            ['Maya Sari',      'maya',   'viewer',         true],
            ['Joko Susilo',    'joko',   'petugas_gudang', true],
            ['Lina Marlina',   'lina',   'viewer',         true],
            ['Agus Pratama',   'agus',   'kepala_gudang',  true],
            ['Dewi Lestari',   'dewi',   'petugas_gudang', true],
            ['Rudi Hartono',   'rudi',   'viewer',         true],
            ['Sari Wulandari', 'sari',   'petugas_gudang', true],
            ['Bayu Nugroho',   'bayu',   'viewer',         true],
            ['Nina Kartika',   'nina',   'petugas_gudang', true],
            ['Fajar Ramadhan', 'fajar',  'viewer',         true],
            ['Putri Ayu',      'putri',  'petugas_gudang', true],
            ['Hendra Gunawan', 'hendra', 'viewer',         true],
            ['Tika Rahma',     'tika',   'petugas_gudang', true],
        ];

        foreach ($users as $i => [$name, $username, $role, $active]) {
            User::updateOrCreate(['username' => $username], [
                'name'      => $name,
                'email'     => $username . '@mail.com',
                'phone'     => sprintf('0812345%04d', $i + 1),
                'password'  => 'password123',   // di-hash otomatis oleh model
                'role_id'   => $roles[$role],
                'is_active' => $active,
            ]);
        }
    }
}