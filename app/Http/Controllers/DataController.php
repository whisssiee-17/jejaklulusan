<?php

namespace App\Http\Controllers;

use App\Models\Alumni;
use App\Models\JawabanSurvei;
use App\Models\PeriodeSurvei;
use App\Services\FonnteService;
use App\Services\PengingatService;
use App\Support\MasterEntities;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Mesin CRUD generik untuk 8 jenis data (lihat App\Support\MasterEntities): tambah, lihat, ubah, hapus
class DataController extends Controller
{
    private function entitas(string $slug): array
    {
        $semua = MasterEntities::all();
        abort_unless(isset($semua[$slug]), 404);
        return $semua[$slug];
    }

    public function index(Request $request, string $entity)
    {
        $e = $this->entitas($entity);
        if ($entity === 'jawaban') {
            return $this->jawabanIndex($request, $e);
        }

        $cari = trim((string) $request->query('q'));

        $rows = $e['model']::query()
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($e, $cari) {
                foreach ($e['cari'] as $kolom) $w->orWhere($kolom, 'like', "%$cari%");
            }))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        // Opsi untuk kolom select/ref, dipakai form dan untuk menerjemahkan nilai di tabel
        $opsi = [];
        foreach ($e['kolom'] as $k => $c) {
            if (in_array($c['type'], ['select', 'ref'], true)) $opsi[$k] = MasterEntities::opsi($c);
        }

        return view('admin.data', ['slug' => $entity, 'e' => $e, 'rows' => $rows, 'opsi' => $opsi, 'cari' => $cari]);
    }

    public function store(Request $request, string $entity): RedirectResponse
    {
        if ($entity === 'jawaban' && ($request->has('periode_id') || $request->boolean('grouped_submit'))) {
            return $this->jawabanStore($request);
        }

        return $this->simpan($request, $entity, null);
    }

    public function update(Request $request, string $entity, int $id): RedirectResponse
    {
        if ($entity === 'jawaban' && ($request->has('j') || $request->boolean('grouped_submit'))) {
            return $this->jawabanUpdate($request, $id);
        }

        return $this->simpan($request, $entity, $id);
    }

    public function destroy(string $entity, int $id): RedirectResponse
    {
        $e = $this->entitas($entity);
        if ($entity === 'jawaban') {
            return $this->jawabanDestroy($id);
        }
        if ($entity === 'akun' && $id === auth()->id()) {
            return back()->with('error', 'Akun yang sedang dipakai tidak bisa dihapus.');
        }

        try {
            $e['model']::findOrFail($id)->delete();
        } catch (QueryException $ex) {
            return back()->with('error', 'Data tidak bisa dihapus karena masih dipakai data lain.');
        }

        return redirect()->route('admin.data', $entity)->with('success', 'Data berhasil dihapus.');
    }

    private function jawabanIndex(Request $request, array $e)
    {
        $cari = trim((string) $request->query('q'));
        $periodeId = $request->filled('periode') ? (int) $request->query('periode') : null;

        $rows = DB::table('jawaban_survei')
            ->join('pertanyaan_survei', 'pertanyaan_survei.id', '=', 'jawaban_survei.pertanyaan_id')
            ->join('alumni', 'alumni.id', '=', 'jawaban_survei.alumni_id')
            ->join('periode_survei', 'periode_survei.id', '=', 'pertanyaan_survei.periode_id')
            ->when($periodeId, fn ($q) => $q->where('periode_survei.id', $periodeId))
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('alumni.nama_alumni', 'like', "%$cari%")
                    ->orWhere('alumni.nim', 'like', "%$cari%")
                    ->orWhere('periode_survei.nama_periode', 'like', "%$cari%")
                    ->orWhere('jawaban_survei.isi_jawaban', 'like', "%$cari%");
            }))
            ->groupBy('jawaban_survei.alumni_id', 'pertanyaan_survei.periode_id')
            ->selectRaw('
                jawaban_survei.alumni_id,
                pertanyaan_survei.periode_id,
                MAX(jawaban_survei.id) as rep_id,
                MAX(jawaban_survei.updated_at) as terakhir_submit,
                COUNT(*) as jumlah_jawaban
            ')
            ->orderByDesc('terakhir_submit')
            ->orderByDesc('rep_id')
            ->paginate(15)
            ->withQueryString();

        $periodeList = PeriodeSurvei::with('pertanyaan')
            ->orderByDesc('is_aktif')
            ->orderByDesc('id')
            ->get();
        $periodeMap = $periodeList->keyBy('id');

        $alumniIds = $rows->getCollection()->pluck('alumni_id')->unique()->values();
        $alumniMap = Alumni::whereIn('id', $alumniIds)->get()->keyBy('id');

        $jawabanByGroup = collect();
        if ($rows->isNotEmpty()) {
            $pairs = $rows->getCollection();
            $semuaJawaban = JawabanSurvei::with('pertanyaan')
                ->whereIn('alumni_id', $alumniIds)
                ->whereHas('pertanyaan', fn ($q) => $q->whereIn('periode_id', $pairs->pluck('periode_id')->unique()))
                ->get()
                ->filter(fn ($j) => $pairs->contains(fn ($p) => (int) $p->alumni_id === (int) $j->alumni_id && (int) $p->periode_id === (int) $j->pertanyaan->periode_id))
                ->sortBy(fn ($j) => sprintf('%06d-%010d', $j->pertanyaan->urutan, $j->pertanyaan_id));

            $jawabanByGroup = $semuaJawaban->groupBy(fn ($j) => "{$j->alumni_id}-{$j->pertanyaan->periode_id}");
        }

        $rows->getCollection()->transform(function ($item) use ($alumniMap, $periodeMap, $jawabanByGroup) {
            $key = "{$item->alumni_id}-{$item->periode_id}";
            $item->alumni = $alumniMap->get($item->alumni_id);
            $item->periode = $periodeMap->get($item->periode_id);
            $item->daftar_jawaban = $jawabanByGroup->get($key, collect())->values();
            $item->terakhir_submit_at = $item->terakhir_submit ? Carbon::parse($item->terakhir_submit) : null;

            return $item;
        });

        return view('admin.jawaban', [
            'slug' => 'jawaban',
            'e' => $e,
            'rows' => $rows,
            'cari' => $cari,
            'periodeFilter' => $periodeId,
            'periodeList' => $periodeList,
            'alumniList' => Alumni::orderBy('nama_alumni')->get(['id', 'nim', 'nama_alumni']),
        ]);
    }

    private function jawabanStore(Request $request): RedirectResponse
    {
        $valid = $request->validate([
            'alumni_id' => ['required', 'integer', Rule::exists('alumni', 'id')],
            'periode_id' => ['required', 'integer', Rule::exists('periode_survei', 'id')],
            'j' => ['nullable', 'array'],
        ], [], [
            'alumni_id' => 'alumni',
            'periode_id' => 'periode survei',
        ]);

        return $this->simpanJawabanPerPeriode(
            (int) $valid['alumni_id'],
            (int) $valid['periode_id'],
            $valid['j'] ?? [],
            false
        );
    }

    private function jawabanUpdate(Request $request, int $id): RedirectResponse
    {
        $ref = JawabanSurvei::with('pertanyaan')->findOrFail($id);
        $valid = $request->validate(['j' => ['nullable', 'array']]);

        return $this->simpanJawabanPerPeriode(
            (int) $ref->alumni_id,
            (int) $ref->pertanyaan->periode_id,
            $valid['j'] ?? [],
            true
        );
    }

    private function simpanJawabanPerPeriode(int $alumniId, int $periodeId, array $isian, bool $hapusYangKosong): RedirectResponse
    {
        $periode = PeriodeSurvei::with('pertanyaan')->findOrFail($periodeId);
        if ($periode->pertanyaan->isEmpty()) {
            return back()->withInput()->with('error', 'Periode yang dipilih belum memiliki pertanyaan.');
        }

        $siapSimpan = [];
        $untukDihapus = [];

        foreach ($periode->pertanyaan as $p) {
            $nilai = trim((string) ($isian[$p->id] ?? ''));
            if ($nilai === '') {
                if ($hapusYangKosong) {
                    $untukDihapus[] = $p->id;
                }
                continue;
            }

            $sah = match ($p->jenis_jawaban) {
                'skala' => in_array($nilai, ['1', '2', '3', '4', '5'], true),
                'pilihan' => in_array($nilai, $p->daftarOpsi(), true),
                default => mb_strlen($nilai) <= 2000,
            };
            if (!$sah) {
                return back()->withInput()->with('error', "Jawaban untuk \"{$p->teks_pertanyaan}\" tidak valid.");
            }

            $siapSimpan[$p->id] = $nilai;
        }

        if ($siapSimpan === []) {
            $pesan = $hapusYangKosong
                ? 'Minimal satu jawaban harus tetap terisi. Gunakan tombol Hapus untuk menghapus seluruh kiriman.'
                : 'Isi minimal satu pertanyaan sebelum menyimpan.';
            return back()->withInput()->with('error', $pesan);
        }

        DB::transaction(function () use ($alumniId, $siapSimpan, $untukDihapus) {
            foreach ($siapSimpan as $pertanyaanId => $nilai) {
                JawabanSurvei::updateOrCreate(
                    ['alumni_id' => $alumniId, 'pertanyaan_id' => $pertanyaanId],
                    ['isi_jawaban' => $nilai]
                );
            }

            if ($untukDihapus !== []) {
                JawabanSurvei::where('alumni_id', $alumniId)
                    ->whereIn('pertanyaan_id', $untukDihapus)
                    ->delete();
            }
        });

        return redirect()->route('admin.data', 'jawaban')->with('success', 'Data jawaban berhasil disimpan.');
    }

    private function jawabanDestroy(int $id): RedirectResponse
    {
        $ref = JawabanSurvei::with('pertanyaan')->findOrFail($id);

        JawabanSurvei::where('alumni_id', $ref->alumni_id)
            ->whereHas('pertanyaan', fn ($q) => $q->where('periode_id', $ref->pertanyaan->periode_id))
            ->delete();

        return redirect()->route('admin.data', 'jawaban')->with('success', 'Data jawaban berhasil dihapus.');
    }

    private function simpan(Request $request, string $entity, ?int $id): RedirectResponse
    {
        $e = $this->entitas($entity);
        $model = new $e['model'];
        $rules = []; $nama = [];

        foreach ($e['kolom'] as $k => $c) {
            if (!empty($c['auto'])) continue;
            $nama[$k] = strtolower($c['label']);
            if ($c['type'] === 'bool') continue;

            $r = [($c['required'] ?? true) ? 'required' : 'nullable'];
            if ($c['type'] === 'password') $r = [$id ? 'nullable' : 'required', 'string', 'min:6'];
            else $r = array_merge($r, match ($c['type']) {
                'email' => ['email', 'max:150'],
                'number' => ['integer', 'min:0', 'max:65535'],
                'date' => ['date'],
                'textarea' => ['string', 'max:2000'],
                'select', 'ref' => [Rule::in(array_keys(MasterEntities::opsi($c)))],
                default => ['string', 'max:255'],
            });
            if ($k === 'tahun_lulus') $r[] = 'between:1990,2100';
            if ($k === 'tautan') $r[] = 'url';
            if ($k === 'tanggal_selesai') $r[] = 'after_or_equal:tanggal_mulai';
            if (!empty($c['unique'])) $r[] = Rule::unique($model->getTable(), $k)->ignore($id);
            $rules[$k] = $r;
        }

        $data = $request->validate($rules, [], $nama);

        foreach ($e['kolom'] as $k => $c) {
            if (!empty($c['auto'])) continue;
            if ($c['type'] === 'bool') $data[$k] = $request->boolean($k);
            if ($c['type'] === 'password' && empty($data[$k])) unset($data[$k]);
        }

        if ($entity === 'pengingat') {
            $alumni = Alumni::findOrFail($data['alumni_id']);
            $periode = PeriodeSurvei::findOrFail($data['periode_id']);
            $data['pesan'] = PengingatService::formatPesan($data['pesan'], $alumni, $periode);
            $data['status'] = FonnteService::kirim($alumni->no_whatsapp, $data['pesan']);
        }

        if ($entity === 'pertanyaan' && ($data['jenis_jawaban'] ?? '') === 'pilihan' && empty($data['opsi'])) {
            return back()->withInput()->withErrors(['opsi' => 'Pertanyaan berjenis pilihan wajib punya opsi.']);
        }
        if ($entity === 'akun' && $id === auth()->id() && (empty($data['is_active']) || $data['role'] !== 'admin')) {
            return back()->withInput()->with('error', 'Akun admin yang sedang dipakai tidak boleh dinonaktifkan atau diganti perannya.');
        }

        try {
            $record = $id ? tap($e['model']::findOrFail($id))->update($data) : $e['model']::create($data);
        } catch (QueryException $ex) {
            return back()->withInput()->with('error', 'Gagal menyimpan: data kembar atau relasi tidak valid.');
        }

        // Hanya satu periode yang boleh aktif
        if ($entity === 'periode' && $record->is_aktif) {
            PeriodeSurvei::where('id', '!=', $record->id)->update(['is_aktif' => false]);
        }

        return redirect()->route('admin.data', $entity)->with('success', 'Data berhasil disimpan.');
    }
}
