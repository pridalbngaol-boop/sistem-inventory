<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'notifications';
    public $timestamps = false;

    protected $fillable = ['type', 'module', 'title', 'message', 'url', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public function reads() { return $this->hasMany(NotificationRead::class, 'notification_id'); }

    // Hanya notifikasi dari modul yang boleh dilihat pengguna (Admin melihat semua)
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $modules = $user->role
            ? $user->role->permissions->where('can_view', true)->pluck('module')->all()
            : [];

        return $query->whereIn('module', $modules);
    }

    // Notifikasi yang belum dibaca oleh pengguna ini
    public function scopeUnreadFor($query, User $user)
    {
        return $query->whereDoesntHave('reads', fn ($r) => $r->where('user_id', $user->id));
    }
}