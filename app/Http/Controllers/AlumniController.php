<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\JawabanSurvei;
use App\Models\LowonganKerja;
use App\Models\PekerjaanAlumni;
use App\Models\PeriodeSurvei;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Portal alumni: beranda, kuesioner, dan riwayat pekerjaan milik sendiri
class AlumniController extends Controller
{
    private function alumni(): ?Alumni
    {
        return auth()->user()->alumni;
    }

    public function beranda()
    {
        $alumni = $this->alumni();
        if (!$alumni) return view('alumni.beranda', ['alumni' => null]);

        $periode = PeriodeSurvei::aktif();
        $totalTanya = $periode ? $periode->pertanyaan()->count() : 0;
        $terjawab = $periode ? $alumni->jawaban()->whereHas('pertanyaan', fn ($q) => $q->where('periode_id', $periode->id))->count() : 0;
        $periodeTerisi = $alumni->jawaban()
            ->join('pertanyaan_survei', 'pertanyaan_survei.id', '=', 'jawaban_survei.pertanyaan_id')
            ->distinct()
            ->pluck('pertanyaan_survei.periode_id');

        return view('alumni.beranda', [
            'alumni' => $alumni, 'periode' => $periode, 'totalTanya' => $totalTanya, 'terjawab' => $terjawab,
            'pekerjaan' => $alumni->pekerjaan()->orderByDesc('tanggal_mulai')->get(),
            'pengingat' => $alumni->pengingat()->with('periode')
                ->when($periodeTerisi->isNotEmpty(), fn ($q) => $q->whereNotIn('periode_id', $periodeTerisi))
                ->latest('id')->limit(3)->get(),
            'lowongan' => LowonganKerja::terbuka()->limit(3)->get(),
        ]);
    }

    public function kuesioner()
    {
        $alumni = $this->alumni();
        if (!$alumni) return redirect()->route('alumni.beranda');

        $periode = PeriodeSurvei::aktif();
        $pertanyaan = $periode ? $periode->pertanyaan : collect();

        return view('alumni.kuesioner', [
            'periode' => $periode,
            'pertanyaan' => $pertanyaan,
            'jawab' => $alumni->jawaban()->pluck('isi_jawaban', 'pertanyaan_id'),
            'riwayat' => JawabanSurvei::with('pertanyaan.periode')->where('alumni_id', $alumni->id)
                ->when($periode, fn ($q) => $q->whereHas('pertanyaan', fn ($p) => $p->where('periode_id', '!=', $periode->id)))
                ->get()->sortByDesc(fn ($j) => $j->pertanyaan->periode_id)->values(),
        ]);
    }

    public function simpanKuesioner(Request $request): RedirectResponse
    {
        $alumni = $this->alumni();
        $periode = PeriodeSurvei::aktif();
        if (!$alumni || !$periode) return back()->with('error', 'Belum ada survei yang dibuka.');

        $isian = $request->input('j', []);
        $tersimpan = 0;
        foreach ($periode->pertanyaan as $p) {                       // hanya pertanyaan milik periode aktif yang diterima
            $nilai = trim((string) ($isian[$p->id] ?? ''));
            if ($nilai === '') continue;

            $sah = match ($p->jenis_jawaban) {
                'skala' => in_array($nilai, ['1', '2', '3', '4', '5'], true),
                'pilihan' => in_array($nilai, $p->daftarOpsi(), true),
                default => mb_strlen($nilai) <= 1000,
            };
            if (!$sah) return back()->with('error', "Jawaban untuk \"{$p->teks_pertanyaan}\" tidak valid.");

            JawabanSurvei::updateOrCreate(['alumni_id' => $alumni->id, 'pertanyaan_id' => $p->id], ['isi_jawaban' => $nilai]);
            $tersimpan++;
        }

        if ($tersimpan === 0) return back()->with('error', 'Isi minimal satu pertanyaan sebelum menyimpan.');

        return redirect()->route('alumni.kuesioner')->with('success', "Jawaban tersimpan ({$tersimpan} pertanyaan). Terima kasih sudah mengisi.");
    }

    public function pekerjaan()
    {
        $alumni = $this->alumni();
        if (!$alumni) return redirect()->route('alumni.beranda');

        return view('alumni.pekerjaan', ['rows' => $alumni->pekerjaan()->orderByDesc('tanggal_mulai')->orderByDesc('id')->get()]);
    }

    public function simpanPekerjaan(Request $request, ?int $id = null): RedirectResponse
    {
        $alumni = $this->alumni();
        abort_unless($alumni, 403);

        $data = $request->validate([
            'perusahaan' => ['required', 'string', 'max:120'],
            'jabatan' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'waktu_tunggu_bulan' => ['nullable', 'integer', 'min:0', 'max:120'],
            'kesesuaian' => ['required', Rule::in(array_keys(PekerjaanAlumni::KESESUAIAN))],
        ], ['perusahaan.required' => 'Nama perusahaan wajib diisi.', 'jabatan.required' => 'Jabatan wajib diisi.']);

        if ($id) $alumni->pekerjaan()->findOrFail($id)->update($data);   // findOrFail lewat relasi = hanya milik sendiri
        else $alumni->pekerjaan()->create($data);

        return redirect()->route('alumni.pekerjaan')->with('success', 'Data pekerjaan disimpan.');
    }

    public function hapusPekerjaan(int $id): RedirectResponse
    {
        $alumni = $this->alumni();
        abort_unless($alumni, 403);
        $alumni->pekerjaan()->findOrFail($id)->delete();

        return redirect()->route('alumni.pekerjaan')->with('success', 'Data pekerjaan dihapus.');
    }
}
