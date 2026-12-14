<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Membatasi rute berdasarkan peran, contoh: ->middleware('role:admin')
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, $roles, true), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}
