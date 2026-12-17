<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(UserSeeder::class);
        $this->call(SettingSeeder::class);
        $this->call(MasterDataSeeder::class);
        $this->call(ItemSeeder::class);
        $this->call(TransactionSeeder::class);
        $this->call(AuditLogSeeder::class);
    }
}