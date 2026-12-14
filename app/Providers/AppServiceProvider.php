<?php

namespace App\Providers;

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

        // Notifikasi di ikon lonceng: pengingat untuk alumni, ringkasan partisipasi untuk admin dan Kaprodi
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $notif = collect();

            if ($user?->role === 'alumni' && $user->alumni) {
                $notif = PengingatSurvei::where('alumni_id', $user->alumni->id)->latest('id')->limit(4)->get()
                    ->map(fn ($p) => (object) ['judul' => 'Pengingat pengisian tracer study', 'pesan' => $p->pesan, 'waktu' => $p->created_at->diffForHumans()]);
            } elseif ($user && in_array($user->role, ['admin', 'kaprodi'], true) && ($periode = PeriodeSurvei::aktif())) {
                $belum = Statistik::belumMengisi($periode->id)->count();
                if ($belum > 0) {
                    $notif = collect([(object) ['judul' => 'Partisipasi belum penuh', 'pesan' => "{$belum} alumni belum mengisi {$periode->nama_periode}.", 'waktu' => '']]);
                }
            }

            $view->with('topNotifications', $notif);
        });
    }
}
