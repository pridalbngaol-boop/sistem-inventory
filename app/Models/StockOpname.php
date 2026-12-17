<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpname extends Model
{
    protected $fillable = [
        'transaction_no', 'opname_date', 'warehouse', 'status',
        'difference_count', 'user_id', 'finalized_at',
    ];

    protected $casts = ['opname_date' => 'date', 'finalized_at' => 'datetime'];

    public function user()    { return $this->belongsTo(User::class)->withTrashed(); }
    public function details() { return $this->hasMany(StockOpnameDetail::class); }
}