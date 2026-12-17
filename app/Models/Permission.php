<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    // Modul yang bisa diatur di halaman Hak Akses: kode => label
    public const MODULES = [
        'items'      => 'Master Data Barang',
        'categories' => 'Kategori Barang',
        'units'      => 'Satuan Barang',
        'suppliers'  => 'Data Supplier',
        'locations'  => 'Lokasi / Gudang',
        'incoming'   => 'Barang Masuk',
        'outgoing'   => 'Barang Keluar',
        'stocks'     => 'Manajemen Stok',
        'opnames'    => 'Stock Opname',
        'reports'    => 'Laporan',
    ];

    protected $fillable = ['role_id', 'module', 'can_view', 'can_create', 'can_update', 'can_delete'];

    protected $casts = [
        'can_view'   => 'boolean',
        'can_create' => 'boolean',
        'can_update' => 'boolean',
        'can_delete' => 'boolean',
    ];

    public function role() { return $this->belongsTo(Role::class); }
}