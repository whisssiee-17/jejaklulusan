<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Membatasi rute khusus Ketua Program Studi (role dosen dengan jenis_dosen = kaprodi)
class EnsureKaprodi
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->isKaprodi(), 403, 'Akses khusus Kaprodi.');

        return $next($request);
    }
}
