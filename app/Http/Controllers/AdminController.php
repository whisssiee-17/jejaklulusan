<?php

namespace App\Http\Controllers;

use App\Imports\AlumniImport;
use App\Models\LowonganKerja;
use App\Models\PeriodeSurvei;
use App\Services\PengingatService;
use App\Support\MasterEntities;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AdminController extends Controller
{
    public function dashboard()
    {
        $periode = PeriodeSurvei::aktif();
        $partisipasi = Statistik::partisipasi($periode?->id);

        $jumlah = [];
        foreach (MasterEntities::all() as $slug => $e) $jumlah[$slug] = $e['model']::count();

        return view('admin.dashboard', [
            'periode' => $periode,
            'partisipasi' => $partisipasi,
            'jumlah' => $jumlah,
            'entitas' => MasterEntities::all(),
            'lowonganAktif' => LowonganKerja::terbuka()->count(),
        ]);
    }

    public function pengingat()
    {
        $periode = PeriodeSurvei::aktif();
        $belum = $periode ? Statistik::belumMengisi($periode->id) : collect();

        return view('admin.pengingat', [
            'periode' => $periode,
            'belum' => $belum,
            'pesan' => PengingatService::PESAN_DEFAULT,
            'tokenAda' => (bool) config('services.fonnte.token'),
        ]);
    }

    public function kirimPengingat(Request $request): RedirectResponse
    {
        $periode = PeriodeSurvei::aktif();
        if (!$periode) {
            return back()->with('error', 'Belum ada periode aktif. Aktifkan satu periode survei terlebih dulu.');
        }

        $templat = $request->validate(['pesan' => ['nullable', 'string', 'max:500']])['pesan'] ?? '';
        $hitung = PengingatService::kirimKePeriodeAktif($templat);

        $total = array_sum($hitung);
        if ($total === 0) {
            return back()->with('success', 'Semua alumni sudah mengisi. Tidak ada pengingat yang perlu dikirim.');
        }

        return redirect()->route('admin.pengingat')->with('success',
            "Pengingat diproses untuk {$total} alumni: {$hitung['terkirim']} terkirim, {$hitung['antre']} dicatat (antre), {$hitung['gagal']} gagal.");
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['excel_file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120']], [
            'excel_file.required' => 'Pilih file Excel atau CSV terlebih dulu.',
            'excel_file.mimes' => 'Format file harus XLSX, XLS, atau CSV.',
        ]);

        $import = new AlumniImport;
        Excel::import($import, $request->file('excel_file'));

        return redirect()->route('admin.data', 'alumni')->with('success',
            "Impor selesai: {$import->ditambah} alumni ditambahkan, {$import->dilewati} dilewati (NIM kembar atau data tidak lengkap). Password awal akun = NIM.");
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['nim', 'nama_lengkap', 'tahun_lulus', 'email', 'no_whatsapp', 'status']);
            fputcsv($out, ['2110001', 'Contoh Nama Alumni', '2025', 'contoh@example.com', '081234567890', 'bekerja']);
        }, 'template-alumni.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
