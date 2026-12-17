<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'item_id', 'location_id', 'type', 'movement_date', 'quantity', 'balance_after',
        'reference_no', 'notes', 'user_id',
    ];

    protected $casts = ['created_at' => 'datetime', 'movement_date' => 'date'];

    public function item()     { return $this->belongsTo(Item::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function user()     { return $this->belongsTo(User::class); }
}