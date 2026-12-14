<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\PekerjaanAlumni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Portal Kaprodi: mewarisi rekap & laporan dari DosenController, ditambah ubah/hapus data laporan
class KaprodiController extends DosenController
{
    protected string $viewPrefix = 'kaprodi';

    public function destroyLaporan(Request $request, int $id)
    {
        $alumni = Alumni::findOrFail($id);

        DB::transaction(function () use ($alumni) {
            $alumni->pekerjaan()->delete();
            $alumni->jawaban()->delete();
            $alumni->delete();
        });

        return back()->with('success', 'Data laporan alumni berhasil dihapus.');
    }

    public function updateLaporan(Request $request, int $id)
    {
        $alumni = Alumni::with(['pekerjaan' => fn ($q) => $q->latest('id')])->findOrFail($id);

        $data = $request->validate([
            'nama_alumni' => ['required', 'string', 'max:120'],
            'tahun_lulus' => ['required', 'integer', 'min:1990', 'max:2100'],
            'status_saat_ini' => ['required', Rule::in(array_keys(Alumni::STATUS))],
            'perusahaan' => ['nullable', 'string', 'max:120'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'waktu_tunggu_bulan' => ['nullable', 'integer', 'min:0', 'max:120'],
            'kesesuaian' => ['nullable', Rule::in(array_keys(PekerjaanAlumni::KESESUAIAN))],
        ]);

        DB::transaction(function () use ($alumni, $data) {
            $alumni->update([
                'nama_alumni' => $data['nama_alumni'],
                'tahun_lulus' => (int) $data['tahun_lulus'],
                'status_saat_ini' => $data['status_saat_ini'],
            ]);

            $pekerjaan = $alumni->pekerjaan->first();
            $adaDataKerja = filled($data['perusahaan']) || filled($data['jabatan']) || $data['waktu_tunggu_bulan'] !== null || filled($data['kesesuaian']);

            if ($pekerjaan) {
                $pekerjaan->update([
                    'perusahaan' => filled($data['perusahaan']) ? $data['perusahaan'] : $pekerjaan->perusahaan,
                    'jabatan' => filled($data['jabatan']) ? $data['jabatan'] : $pekerjaan->jabatan,
                    'waktu_tunggu_bulan' => $data['waktu_tunggu_bulan'],
                    'kesesuaian' => $data['kesesuaian'] ?? $pekerjaan->kesesuaian,
                ]);
            } elseif ($adaDataKerja) {
                PekerjaanAlumni::create([
                    'alumni_id' => $alumni->id,
                    'perusahaan' => $data['perusahaan'] ?: '-',
                    'jabatan' => $data['jabatan'] ?: '-',
                    'waktu_tunggu_bulan' => $data['waktu_tunggu_bulan'],
                    'kesesuaian' => $data['kesesuaian'] ?? 'sesuai',
                ]);
            }
        });

        return back()->with('success', 'Data laporan alumni berhasil diperbarui.');
    }
}
