<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KaprodiController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lowongan', [HomeController::class, 'lowongan'])->middleware('portal:guest')->name('lowongan');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:login')->name('login.submit');

Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:daftar')->name('register.submit');

Route::get('/'.config('app.admin_login_path'), [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/'.config('app.admin_login_path'), [AuthController::class, 'adminAuthenticate'])->middleware('throttle:admin-login')->name('admin.login.submit');
Route::get('/demo-login/{portal}', [AuthController::class, 'quickLogin'])->name('login.demo');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['portal:auto', 'auth', 'tolak.tamu'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
});

Route::prefix('admin')->name('admin.')->middleware(['portal:admin', 'auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/data/{entity}', [DataController::class, 'index'])->name('data');
    Route::post('/data/{entity}', [DataController::class, 'store'])->name('data.store');
    Route::put('/data/{entity}/{id}', [DataController::class, 'update'])->name('data.update');
    Route::delete('/data/{entity}/{id}', [DataController::class, 'destroy'])->name('data.destroy');

    Route::get('/pengingat', [AdminController::class, 'pengingat'])->name('pengingat');
    Route::post('/pengingat', [AdminController::class, 'kirimPengingat'])->name('pengingat.kirim');
    Route::post('/pengingat/ulang-gagal', [AdminController::class, 'kirimUlangGagal'])->name('pengingat.ulang-gagal');
    Route::post('/pengingat/{id}/ulang', [AdminController::class, 'kirimUlangPengingat'])->name('pengingat.ulang');

    Route::post('/import/alumni', [AdminController::class, 'import'])->name('import');
    Route::get('/template/alumni', [AdminController::class, 'template'])->name('template');
});

Route::prefix('alumni')->name('alumni.')->middleware(['portal:alumni', 'auth', 'role:alumni'])->group(function () {
    Route::get('/beranda', [AlumniController::class, 'beranda'])->name('beranda');

    Route::middleware('tolak.tamu')->group(function () {
        Route::get('/pekerjaan', [AlumniController::class, 'pekerjaan'])->name('pekerjaan');
        Route::get('/kuesioner', [AlumniController::class, 'kuesioner'])->name('kuesioner');
        Route::post('/kuesioner', [AlumniController::class, 'simpanKuesioner'])->name('kuesioner.store');

        Route::post('/pekerjaan', [AlumniController::class, 'simpanPekerjaan'])->name('pekerjaan.store');
        Route::put('/pekerjaan/{id}', [AlumniController::class, 'simpanPekerjaan'])->name('pekerjaan.update');
        Route::delete('/pekerjaan/{id}', [AlumniController::class, 'hapusPekerjaan'])->name('pekerjaan.destroy');
    });
});

Route::prefix('dosen')->name('dosen.')->middleware(['portal:dosen', 'auth', 'role:dosen'])->group(function () {
    Route::get('/overview', [DosenController::class, 'overview'])->name('overview');
    Route::get('/laporan', [DosenController::class, 'laporan'])->name('laporan');
    Route::get('/laporan/ekspor', [DosenController::class, 'ekspor'])->name('ekspor');
});

Route::prefix('kaprodi')->name('kaprodi.')->middleware(['portal:kaprodi', 'auth', 'role:dosen', 'kaprodi'])->group(function () {
    Route::get('/overview', [KaprodiController::class, 'overview'])->name('overview');
    Route::get('/laporan', [KaprodiController::class, 'laporan'])->name('laporan');
    Route::put('/laporan/{id}', [KaprodiController::class, 'updateLaporan'])->name('laporan.update');
    Route::delete('/laporan/{id}', [KaprodiController::class, 'destroyLaporan'])->name('laporan.destroy');
    Route::get('/laporan/ekspor', [KaprodiController::class, 'ekspor'])->name('ekspor');
});
