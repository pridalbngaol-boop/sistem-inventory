<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::putMany([
            'org_name'          => 'PT Maju Bersama',
            'org_address'       => 'Jl. Merdeka No. 10, Jakarta',
            'org_phone'         => '021-5551234',
            'org_email'         => 'info@majubersama.co.id',
            'org_website'       => 'https://majubersama.co.id',
            'default_min_stock' => 10,
            'session_timeout'   => 30,
            'notif_low_stock'   => 1,
            'notif_transaction' => 1,
            'backup_schedule'   => 'daily',
        ]);
    }
}