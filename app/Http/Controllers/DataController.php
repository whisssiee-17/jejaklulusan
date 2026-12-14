<?php

namespace App\Http\Controllers;

use App\Models\PeriodeSurvei;
use App\Support\MasterEntities;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        return $this->simpan($request, $entity, null);
    }

    public function update(Request $request, string $entity, int $id): RedirectResponse
    {
        return $this->simpan($request, $entity, $id);
    }

    public function destroy(string $entity, int $id): RedirectResponse
    {
        $e = $this->entitas($entity);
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

    private function simpan(Request $request, string $entity, ?int $id): RedirectResponse
    {
        $e = $this->entitas($entity);
        $model = new $e['model'];
        $rules = []; $nama = [];

        foreach ($e['kolom'] as $k => $c) {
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
            if ($c['type'] === 'bool') $data[$k] = $request->boolean($k);
            if ($c['type'] === 'password' && empty($data[$k])) unset($data[$k]);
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
