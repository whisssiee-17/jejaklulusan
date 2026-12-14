<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

// Membuat (atau mereset password) akun admin tanpa lewat halaman web.
// Contoh: php artisan jejak:buat-admin ADM002 --nama="Staf Prodi"
class BuatAdmin extends Command
{
    protected $signature = 'jejak:buat-admin {nomor_induk : Username admin} {--nama= : Nama lengkap} {--password= : Kosongkan agar ditanya (tidak tampil di layar)}';

    protected $description = 'Buat akun admin baru atau reset password admin yang sudah ada';

    public function handle(): int
    {
        $nomor = trim($this->argument('nomor_induk'));
        $user = User::where('nomor_induk', $nomor)->first();

        if ($user && $user->role !== 'admin') {
            $this->error("Username {$nomor} sudah dipakai akun non-admin. Pilih username lain.");
            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Password admin (min. 8 karakter)');
        if (strlen((string) $password) < 8) {
            $this->error('Password minimal 8 karakter.');
            return self::FAILURE;
        }

        if ($user) {
            $user->update(['password' => $password, 'is_active' => true]);
            $this->info("Password admin {$nomor} direset.");
        } else {
            User::create([
                'nomor_induk' => $nomor,
                'nama_lengkap' => $this->option('nama') ?: 'Staf Program Studi',
                'password' => $password,
                'role' => 'admin',
                'is_active' => true,
            ]);
            $this->info("Admin {$nomor} dibuat.");
        }

        $this->line('Login admin hanya lewat alamat rahasia: /' . config('app.admin_login_path'));
        return self::SUCCESS;
    }
}
