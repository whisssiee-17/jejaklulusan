<?php

namespace App\Providers;

use App\Models\JawabanSurvei;
use App\Models\PengingatSurvei;
use App\Models\PeriodeSurvei;
use App\Support\Statistik;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.verdana');
        \Carbon\Carbon::setLocale('id');

        // Notifikasi di ikon lonceng: pengingat untuk alumni, ringkasan partisipasi untuk admin dan Dosen
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $notif = collect();

            $hasIsTamu = $user && method_exists($user, 'isTamu');

            if ($user?->role === 'alumni' && (!$hasIsTamu || !call_user_func([$user, 'isTamu'])) && $user->alumni) {
                $periodeTerisi = JawabanSurvei::where('alumni_id', $user->alumni->id)
                    ->join('pertanyaan_survei', 'pertanyaan_survei.id', '=', 'jawaban_survei.pertanyaan_id')
                    ->distinct()
                    ->pluck('pertanyaan_survei.periode_id');

                $notif = PengingatSurvei::with('periode')
                    ->where('alumni_id', $user->alumni->id)
                    ->when($periodeTerisi->isNotEmpty(), fn ($q) => $q->whereNotIn('periode_id', $periodeTerisi))
                    ->latest('id')
                    ->limit(4)
                    ->get()
                    ->map(fn ($p) => (object) [
                        'judul' => 'Pengingat ' . ($p->periode?->nama_periode ?? 'tracer study'),
                        'pesan' => $p->pesan,
                        'waktu' => $p->created_at->diffForHumans(),
                        'url' => ($hasIsTamu && call_user_func([$user, 'isTamu'])) ? null : route('alumni.kuesioner'),
                    ]);
            } elseif ($user && in_array($user->role, ['admin', 'dosen'], true) && ($periode = PeriodeSurvei::aktif())) {
                $belum = Statistik::belumMengisi($periode->id)->count();
                if ($belum > 0) {
                    $notif = collect([(object) [
                        'judul' => 'Partisipasi belum penuh',
                        'pesan' => "{$belum} alumni belum mengisi {$periode->nama_periode}.",
                        'waktu' => '',
                        'url' => $user->role === 'admin' ? route('admin.pengingat') : null,
                    ]]);
                }
            }

            $view->with('topNotifications', $notif);
        });
    }
}
