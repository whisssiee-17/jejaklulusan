<?php

namespace App\Imports;

use App\Models\Alumni;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

// Impor data alumni dari Excel/CSV. Kolom: nim, nama_lengkap, tahun_lulus, email, no_whatsapp, status
// Setiap alumni baru otomatis dibuatkan akun (username = NIM, password awal = NIM).
class AlumniImport implements ToCollection, WithHeadingRow
{
    public int $ditambah = 0;
    public int $dilewati = 0;

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $nim = trim((string) ($row['nim'] ?? ''));
            $nama = trim((string) ($row['nama_lengkap'] ?? ''));
            $tahun = (int) ($row['tahun_lulus'] ?? 0);

            $tidakValid = $nim === '' || $nama === '' || $tahun < 1990 || $tahun > 2100;
            if ($tidakValid || Alumni::where('nim', $nim)->exists() || User::where('nomor_induk', $nim)->exists()) {
                $this->dilewati++;
                continue;
            }

            $status = trim((string) ($row['status'] ?? ''));
            DB::transaction(function () use ($nim, $nama, $tahun, $row, $status) {
                $user = User::create([
                    'nomor_induk' => $nim, 'nama_lengkap' => $nama, 'password' => $nim, 'role' => 'alumni', 'is_active' => true,
                ]);
                Alumni::create([
                    'user_id' => $user->id, 'nim' => $nim, 'nama_alumni' => $nama, 'tahun_lulus' => $tahun,
                    'email' => trim((string) ($row['email'] ?? '')) ?: null,
                    'no_whatsapp' => trim((string) ($row['no_whatsapp'] ?? '')) ?: null,
                    'status_saat_ini' => array_key_exists($status, Alumni::STATUS) ? $status : 'mencari_kerja',
                ]);
            });
            $this->ditambah++;
        }
    }
}
