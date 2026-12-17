<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpnameDetail extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stock_opname_id', 'item_id', 'location_id', 'system_qty', 'physical_qty', 'difference', 'notes',
    ];

    protected $casts = ['system_qty' => 'integer', 'physical_qty' => 'integer', 'difference' => 'integer'];

    public function item()     { return $this->belongsTo(Item::class)->withTrashed(); }
    public function location() { return $this->belongsTo(Location::class)->withTrashed(); }
}