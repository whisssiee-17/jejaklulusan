<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Menetapkan guard aktif berdasarkan portal rute atau query ?portal= agar beberapa peran bisa login bersamaan
class SetPortalGuard
{
    public const PORTAL_GUARDS = ['admin', 'kaprodi', 'dosen', 'alumni'];

    public function handle(Request $request, Closure $next, string $mode = 'auto')
    {
        $guard = $this->resolveGuard($request, $mode);
        $previous = Auth::getDefaultDriver();
        Auth::shouldUse($guard);

        try {
            return $next($request);
        } finally {
            Auth::shouldUse($previous);
        }
    }

    private function resolveGuard(Request $request, string $mode): string
    {
        if (in_array($mode, self::PORTAL_GUARDS, true)) {
            if (Auth::guard($mode)->check()) {
                return $mode;
            }

            if (Auth::guard('web')->check()) {
                return 'web';
            }

            return $mode;
        }

        $requested = $request->query('portal') ?: $request->input('portal');
        if (is_string($requested) && in_array($requested, self::PORTAL_GUARDS, true)) {
            return $requested;
        }

        if (Auth::guard('web')->check()) {
            return 'web';
        }

        if ($mode === 'guest') {
            return 'web';
        }

        foreach (self::PORTAL_GUARDS as $candidate) {
            if (Auth::guard($candidate)->check()) {
                return $candidate;
            }
        }

        return 'web';
    }
}
