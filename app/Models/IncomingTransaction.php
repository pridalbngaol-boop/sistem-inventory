<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncomingTransaction extends Model
{
    protected $fillable = [
        'transaction_no', 'transaction_date', 'supplier_id', 'document_no', 'notes', 'status', 'user_id',
    ];

    protected $casts = ['transaction_date' => 'date'];

    public function supplier() { return $this->belongsTo(Supplier::class)->withTrashed(); }
    public function user()     { return $this->belongsTo(User::class)->withTrashed(); }
    public function details()  { return $this->hasMany(IncomingDetail::class); }

    // Nama pihak terkait (dipakai tampilan umum)
    public function getPartyNameAttribute(): ?string
    {
        return $this->supplier?->name;
    }
}