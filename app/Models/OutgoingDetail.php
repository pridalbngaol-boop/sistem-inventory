<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutgoingDetail extends Model
{
    public $timestamps = false;

    protected $fillable = ['outgoing_transaction_id', 'item_id', 'location_id', 'quantity'];

    public function item()     { return $this->belongsTo(Item::class)->withTrashed(); }
    public function location() { return $this->belongsTo(Location::class)->withTrashed(); }
}