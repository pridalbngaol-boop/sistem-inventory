<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    // Pemakaian di route: ->middleware('permission:items,create')
    public function handle(Request $request, Closure $next, string $module, string $action = 'view')
    {
        $user = $request->user();

        if (!$user || !$user->canAccess($module, $action)) {
            abort(403, 'Anda tidak memiliki hak akses untuk fitur ini.');
        }

        return $next($request);
    }
}