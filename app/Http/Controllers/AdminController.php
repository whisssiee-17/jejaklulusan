<?php

namespace App\Http\Controllers;

use App\Imports\AlumniImport;
use App\Models\LowonganKerja;
use App\Models\PengingatSurvei;
use App\Models\PeriodeSurvei;
use App\Services\PengingatService;
use App\Support\MasterEntities;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class AdminController extends Controller
{
    public function dashboard()
    {
        $periode = PeriodeSurvei::aktif();
        $partisipasi = Statistik::partisipasi($periode?->id);

        $jumlah = [];
        foreach (MasterEntities::all() as $slug => $e) {
            $jumlah[$slug] = $slug === 'jawaban'
                ? DB::table('jawaban_survei')
                    ->join('pertanyaan_survei', 'pertanyaan_survei.id', '=', 'jawaban_survei.pertanyaan_id')
                    ->select('jawaban_survei.alumni_id', 'pertanyaan_survei.periode_id')
                    ->distinct()
                    ->get()
                    ->count()
                : $e['model']::count();
        }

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

        $riwayatAlumni = collect();
        $riwayatStats = ['total' => 0, 'terkirim' => 0, 'antre' => 0, 'gagal' => 0];
        $riwayatTerbaru = collect();

        if ($periode) {
            $semuaPeriodeIni = PengingatSurvei::where('periode_id', $periode->id)
                ->orderByDesc('id')
                ->get();

            $riwayatAlumni = $semuaPeriodeIni->groupBy('alumni_id')->map(fn ($items) => (object) [
                'jumlah' => $items->count(),
                'terakhir' => $items->first(),
            ]);

            $riwayatStats = [
                'total' => $semuaPeriodeIni->count(),
                'terkirim' => $semuaPeriodeIni->where('status', 'terkirim')->count(),
                'antre' => $semuaPeriodeIni->where('status', 'antre')->count(),
                'gagal' => $semuaPeriodeIni->where('status', 'gagal')->count(),
            ];

            $riwayatTerbaru = PengingatSurvei::with('alumni')
                ->where('periode_id', $periode->id)
                ->latest('id')
                ->limit(8)
                ->get();
        }

        $belum->transform(function ($a) use ($riwayatAlumni) {
            $info = $riwayatAlumni->get($a->id);
            $a->jumlah_pengingat = $info?->jumlah ?? 0;
            $a->pengingat_terakhir = $info?->terakhir;

            return $a;
        });

        $punyaWa = $belum->filter(fn ($a) => filled($a->no_whatsapp))->count();
        $tahunList = $belum->pluck('tahun_lulus')->unique()->sortDesc()->values();

        return view('admin.pengingat', [
            'periode' => $periode,
            'belum' => $belum,
            'punyaWa' => $punyaWa,
            'tanpaWa' => $belum->count() - $punyaWa,
            'belumPernah' => $belum->where('jumlah_pengingat', 0)->count(),
            'riwayatStats' => $riwayatStats,
            'riwayatTerbaru' => $riwayatTerbaru,
            'tahunList' => $tahunList,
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

        $data = $request->validate([
            'pesan' => ['nullable', 'string', 'max:500'],
            'jeda_hari' => ['nullable', 'integer', 'min:0', 'max:365'],
            'alumni_ids' => ['nullable', 'array'],
            'alumni_ids.*' => ['integer'],
        ]);

        $alumniIds = null;
        if ($request->boolean('pilih_target') || $request->has('alumni_ids')) {
            $alumniIds = array_values(array_unique(array_map('intval', $data['alumni_ids'] ?? [])));
            if ($alumniIds === []) {
                return back()->withInput()->with('error', 'Pilih minimal satu alumni untuk dikirimi pengingat.');
            }
        }

        $jedaHari = (int) ($data['jeda_hari'] ?? 0);
        $hitung = PengingatService::kirimKePeriodeAktif($data['pesan'] ?? '', $jedaHari, $alumniIds);

        $terproses = $hitung['terkirim'] + $hitung['antre'] + $hitung['gagal'];
        if ($terproses === 0 && $hitung['dilewati'] === 0) {
            return back()->with('success', 'Semua alumni yang dipilih sudah mengisi atau tidak ada pengingat yang perlu dikirim.');
        }

        if ($terproses === 0 && $hitung['dilewati'] > 0) {
            return redirect()->route('admin.pengingat')->with('success',
                "Tidak ada pengingat baru dikirim: {$hitung['dilewati']} alumni dilewati karena sudah diingatkan dalam {$jedaHari} hari terakhir.");
        }

        $infoJeda = $hitung['dilewati'] > 0 ? ", {$hitung['dilewati']} dilewati (jeda {$jedaHari} hari)" : '';

        return redirect()->route('admin.pengingat')->with('success',
            "Pengingat diproses untuk {$terproses} alumni: {$hitung['terkirim']} terkirim, {$hitung['antre']} dicatat (antre), {$hitung['gagal']} gagal{$infoJeda}.");
    }

    public function kirimUlangPengingat(int $id): RedirectResponse
    {
        $pengingat = PengingatSurvei::with('alumni')->findOrFail($id);
        $status = PengingatService::kirimUlang($pengingat);

        $label = ['terkirim' => 'berhasil terkirim', 'antre' => 'masih berstatus antre', 'gagal' => 'masih gagal dikirim'][$status];

        return redirect()->route('admin.pengingat')->with(
            $status === 'gagal' ? 'error' : 'success',
            "Pengingat untuk {$pengingat->alumni?->nama_alumni} {$label}."
        );
    }

    public function kirimUlangGagal(): RedirectResponse
    {
        $periode = PeriodeSurvei::aktif();
        if (!$periode) {
            return back()->with('error', 'Belum ada periode aktif.');
        }

        $daftar = PengingatSurvei::with('alumni')
            ->where('periode_id', $periode->id)
            ->where('status', 'gagal')
            ->get();

        if ($daftar->isEmpty()) {
            return back()->with('success', 'Tidak ada pengingat gagal pada periode aktif.');
        }

        $hitung = ['terkirim' => 0, 'antre' => 0, 'gagal' => 0];
        foreach ($daftar as $item) {
            $hitung[PengingatService::kirimUlang($item)]++;
        }

        return redirect()->route('admin.pengingat')->with('success',
            "Kirim ulang {$daftar->count()} pengingat gagal: {$hitung['terkirim']} terkirim, {$hitung['antre']} antre, {$hitung['gagal']} masih gagal.");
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
