<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutgoingTransaction extends Model
{
    protected $fillable = [
        'transaction_no', 'transaction_date', 'destination', 'request_no', 'notes', 'status', 'user_id',
    ];

    protected $casts = ['transaction_date' => 'date'];

    public function user()    { return $this->belongsTo(User::class)->withTrashed(); }
    public function details() { return $this->hasMany(OutgoingDetail::class); }

    // Nama pihak terkait (dipakai tampilan umum)
    public function getPartyNameAttribute(): ?string
    {
        return $this->destination;
    }
}