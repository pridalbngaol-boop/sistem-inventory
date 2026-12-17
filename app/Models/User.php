<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    // Kolom yang boleh diisi massal
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
        'role_id',
        'is_active',
    ];

    // Kolom yang disembunyikan saat serialisasi
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // Relasi: satu user punya satu role
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    // Cek apakah user adalah admin
    public function isAdmin(): bool
    {
        return $this->role?->name === 'admin';
    }

    /**
     * Cek hak akses: $user->canAccess('items', 'create')
     * Admin selalu lolos.
     */
    public function canAccess(string $module, string $action = 'view'): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $perm = $this->role?->permissions->firstWhere('module', $module);

        return $perm ? (bool) $perm->{'can_' . $action} : false;
    }
}