<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditLogger
{
    // Catat satu aktivitas ke tabel audit_logs
    public static function log(string $module, string $action, ?string $desc = null,
                               ?array $old = null, ?array $new = null): void
    {
        AuditLog::create([
            'user_id'     => auth()->id(),
            'module'      => $module,
            'action'      => $action,
            'description' => $desc,
            'old_data'    => $old,
            'new_data'    => $new,
            'ip_address'  => request()->ip(),
        ]);
    }
}