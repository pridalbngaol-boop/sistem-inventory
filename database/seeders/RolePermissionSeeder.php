<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Daftar modul sesuai menu
        $modules = ['users','items','categories','units','suppliers','locations',
                    'incoming','outgoing','stocks','opnames','reports','settings','audit'];

        // 4 role
        $roles = [
            'admin'          => 'Admin',
            'kepala_gudang'  => 'Kepala Gudang',
            'petugas_gudang' => 'Petugas Gudang',
            'viewer'         => 'Viewer',
        ];
        foreach ($roles as $name => $label) {
            Role::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        // Pola hak akses: [lihat, tambah, ubah, hapus]
        $full = [1,1,1,1];
        $view = [1,0,0,0];
        $none = [0,0,0,0];
        $crud = [1,1,1,0];

        $matrix = [
            'admin' => array_fill_keys($modules, $full),

            'kepala_gudang' => [
                'users'=>$none, 'settings'=>$none, 'audit'=>$none,
                'items'=>$full, 'categories'=>$crud, 'units'=>$crud,
                'suppliers'=>$crud, 'locations'=>$crud,
                'incoming'=>$crud, 'outgoing'=>$crud, 'stocks'=>$crud,
                'opnames'=>$crud, 'stocks'=>$crud,
            ],

            'petugas_gudang' => [
                'users'=>$none, 'settings'=>$none, 'audit'=>$none,
                'items'=>$view, 'categories'=>$view, 'units'=>$view,
                'suppliers'=>$view, 'locations'=>$view,
                'incoming'=>$crud, 'outgoing'=>$crud, 'stocks'=>$view,
                'opnames'=>$none, 'reports'=>$none,
            ],

            'viewer' => array_merge(
                array_fill_keys($modules, $view),
                ['users'=>$none, 'settings'=>$none, 'audit'=>$none]
            ),
        ];

        foreach ($matrix as $roleName => $perms) {
            $role = Role::where('name', $roleName)->first();
            foreach ($perms as $module => [$v, $c, $u, $d]) {
                Permission::updateOrCreate(
                    ['role_id' => $role->id, 'module' => $module],
                    ['can_view' => $v, 'can_create' => $c, 'can_update' => $u, 'can_delete' => $d]
                );
            }
        }

        // Akun demo (password semua: password123)
        $demo = [
            ['Budi Santoso', 'budi', 'budi@mail.com', 'admin'],
            ['Andi Wijaya',  'andi', 'andi@mail.com', 'kepala_gudang'],
            ['Siti Aminah',  'siti', 'siti@mail.com', 'petugas_gudang'],
            ['Dedi Kurnia',  'dedi', 'dedi@mail.com', 'viewer'],
        ];
        foreach ($demo as [$name, $username, $email, $role]) {
            User::updateOrCreate(['username' => $username], [
                'name'      => $name,
                'email'     => $email,
                'password'  => 'password123',
                'role_id'   => Role::where('name', $role)->value('id'),
                'is_active' => true,
            ]);
        }
    }
}