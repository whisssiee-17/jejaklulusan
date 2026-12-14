<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Mengalihkan akun Tamu yang mencoba mengakses rute khusus alumni terdaftar atau edit profil
class TolakTamu
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->isTamu()) {
            return redirect()->route('alumni.beranda');
        }

        return $next($request);
    }
}
