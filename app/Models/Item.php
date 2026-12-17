<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'category_id', 'unit_id', 'supplier_id', 'location_id',
        'min_stock', 'photo', 'description', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'min_stock' => 'integer'];

    public function category() { return $this->belongsTo(Category::class); }
    public function unit()     { return $this->belongsTo(Unit::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function stocks()   { return $this->hasMany(Stock::class); }
    public function movements(){ return $this->hasMany(StockMovement::class); }

    // URL foto (null jika belum ada)
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? asset('storage/' . $this->photo) : null;
    }
}