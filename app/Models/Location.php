<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'warehouse', 'rack', 'capacity', 'description'];

    public function items() { return $this->hasMany(Item::class); }

    // Contoh: "Gudang A / Rak 1"
    public function getFullNameAttribute(): string
    {
        return "{$this->warehouse} / {$this->rack}";
    }
}