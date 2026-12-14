<?php

namespace App\Http\Controllers;

use App\Models\LowonganKerja;
use App\Support\Statistik;

// Halaman guest: informasi umum, statistik ringkas lulusan, lowongan terbaru
class HomeController extends Controller
{
    public function index()
    {
        return view('welcome', [
            'ringkasan' => Statistik::ringkasan(),
            'lowongan' => LowonganKerja::terbuka()->limit(3)->get(),
        ]);
    }

    public function lowongan(\Illuminate\Http\Request $request)
    {
        $cari = trim((string) $request->query('q'));
        $rows = LowonganKerja::terbuka()
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', "%$cari%")->orWhere('perusahaan', 'like', "%$cari%")))
            ->get();

        return view('lowongan.index', compact('rows', 'cari'));
    }
}
