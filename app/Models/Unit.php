<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'symbol', 'description'];

    public function items() { return $this->hasMany(Item::class); }
}