<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SessionTimeout
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $minutes = (int) Setting::get('session_timeout', 30);
            $last    = $request->session()->get('last_activity');

            if ($minutes > 0 && $last && now()->timestamp - $last > $minutes * 60) {
                AuditLogger::log('Autentikasi', 'logout', 'Logout otomatis (sesi habis)');

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['username' => 'Sesi Anda berakhir karena tidak aktif. Silakan masuk kembali.']);
            }

            $request->session()->put('last_activity', now()->timestamp);
        }

        return $next($request);
    }
}