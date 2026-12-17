<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransfer extends Model
{
    protected $fillable = [
        'transaction_no', 'transaction_date', 'item_id', 'from_location_id',
        'to_location_id', 'quantity', 'notes', 'user_id',
    ];

    protected $casts = ['transaction_date' => 'date'];

    public function item()         { return $this->belongsTo(Item::class); }
    public function fromLocation() { return $this->belongsTo(Location::class, 'from_location_id'); }
    public function toLocation()   { return $this->belongsTo(Location::class, 'to_location_id'); }
    public function user()         { return $this->belongsTo(User::class); }
}