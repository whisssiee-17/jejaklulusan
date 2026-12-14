<?php

namespace App\Http\Controllers;

use App\Exports\LaporanAlumniExport;
use App\Models\Alumni;
use App\Models\PekerjaanAlumni;
use App\Models\PeriodeSurvei;
use App\Models\PertanyaanSurvei;
use App\Support\Statistik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;

// Portal Dosen: rekap dan laporan tracer study (baca saja)
class DosenController extends Controller
{
    protected string $viewPrefix = 'dosen';

    public function overview()
    {
        $ringkasan = Statistik::ringkasan();
        $aktif = PeriodeSurvei::aktif();

        $perPeriode = PeriodeSurvei::orderBy('id')->get()->map(fn ($p) => (object) [
            'nama' => $p->nama_periode,
            'aktif' => $p->is_aktif,
            ...Statistik::partisipasi($p->id),
        ]);

        $perTahun = Alumni::with('pekerjaan')->get()->groupBy('tahun_lulus')->sortKeysDesc()->map(function ($g) {
            $tunggu = $g->flatMap->pekerjaan->pluck('waktu_tunggu_bulan')->filter(fn ($v) => $v !== null);

            return (object) [
                'total' => $g->count(),
                'bekerja' => $g->whereIn('status_saat_ini', ['bekerja', 'wirausaha'])->count(),
                'tunggu' => $tunggu->isNotEmpty() ? round($tunggu->avg(), 1) : null,
            ];
        });

        $skala = PertanyaanSurvei::with('periode')->where('jenis_jawaban', 'skala')->get()->map(function ($p) {
            $p->rata = $p->jawaban()->avg(DB::raw('CAST(isi_jawaban AS DECIMAL(4,2))'));
            $p->responden = $p->jawaban()->count();

            return $p;
        })->filter(fn ($p) => $p->responden > 0)->sortByDesc('periode_id')->values();

        return view("{$this->viewPrefix}.overview", compact('ringkasan', 'aktif', 'perPeriode', 'perTahun', 'skala'));
    }

    protected function dataLaporan(Request $request)
    {
        $aktif = PeriodeSurvei::aktif();
        $cari = trim((string) $request->query('q'));

        return Alumni::query()
            ->with(['pekerjaan' => fn ($q) => $q->latest('id')])
            ->when($aktif, fn ($q) => $q->withExists(['jawaban as sudah_mengisi' => fn ($j) => $j->whereHas('pertanyaan', fn ($p) => $p->where('periode_id', $aktif->id))]))
            ->when($request->filled('tahun'), fn ($q) => $q->where('tahun_lulus', (int) $request->query('tahun')))
            ->when($request->filled('status'), fn ($q) => $q->where('status_saat_ini', $request->query('status')))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama_alumni', 'like', "%$cari%")->orWhere('nim', 'like', "%$cari%")))
            ->orderBy('nama_alumni');
    }

    public function laporan(Request $request)
    {
        return view("{$this->viewPrefix}.laporan", [
            'rows' => $this->dataLaporan($request)->paginate(20)->withQueryString(),
            'aktif' => PeriodeSurvei::aktif(),
            'tahunList' => Alumni::select('tahun_lulus')->distinct()->orderByDesc('tahun_lulus')->pluck('tahun_lulus'),
            'f' => $request->only('q', 'tahun', 'status'),
        ]);
    }

    public function ekspor(Request $request)
    {
        $baris = $this->dataLaporan($request)->get()->map(function ($a) {
            $k = $a->pekerjaan->first();

            return [
                $a->nim,
                $a->nama_alumni,
                $a->tahun_lulus,
                $a->status_label,
                $k?->perusahaan,
                $k?->jabatan,
                $k?->waktu_tunggu_bulan,
                $k ? (PekerjaanAlumni::KESESUAIAN[$k->kesesuaian] ?? $k->kesesuaian) : null,
                ($a->sudah_mengisi ?? false) ? 'Sudah' : 'Belum',
            ];
        });

        $csv = $request->query('format') === 'csv';

        return Excel::download(
            new LaporanAlumniExport($baris),
            $csv ? 'laporan-tracer-study.csv' : 'laporan-tracer-study.xlsx',
            $csv ? ExcelType::CSV : ExcelType::XLSX
        );
    }
}
