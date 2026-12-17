<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    public $timestamps = false;

    protected $fillable = ['filename', 'size', 'type', 'status', 'error', 'user_id', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class)->withTrashed(); }

    // Contoh: 24 MB
    public static function humanSize(int $bytes): string
    {
        return match (true) {
            $bytes >= 1048576 => round($bytes / 1048576, 1) . ' MB',
            $bytes >= 1024    => round($bytes / 1024) . ' KB',
            default           => $bytes . ' B',
        };
    }
}