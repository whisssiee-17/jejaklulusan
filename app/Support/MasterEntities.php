<?php

namespace App\Support;

use App\Models\{Alumni, JawabanSurvei, LowonganKerja, PekerjaanAlumni, PengingatSurvei, PeriodeSurvei, PertanyaanSurvei, User};

/**
 * Daftar 8 jenis data yang dikelola Admin lewat satu mesin CRUD (DataController + view admin/data).
 * Kolom: nama => ['label', 'type', 'options'?, 'required'?, 'unique'?]
 * Tipe: text, email, number, date, textarea, select, ref, bool, password
 */
class MasterEntities
{
    public static function all(): array
    {
        $refAlumni = fn () => Alumni::orderBy('nama_alumni')->get()->mapWithKeys(fn ($a) => [$a->id => "{$a->nim} - {$a->nama_alumni}"])->all();
        $refPeriode = fn () => PeriodeSurvei::orderByDesc('id')->pluck('nama_periode', 'id')->all();

        return [
            'akun' => [
                'label' => 'Akun Alumni', 'model' => User::class, 'cari' => ['nomor_induk', 'nama_lengkap', 'email'],
                'tampil' => ['nomor_induk', 'nama_lengkap', 'role', 'is_active'],
                'kolom' => [
                    'nomor_induk' => ['label' => 'NIM / NIP', 'type' => 'text', 'unique' => true],
                    'nama_lengkap' => ['label' => 'Nama lengkap', 'type' => 'text'],
                    'email' => ['label' => 'Email', 'type' => 'email', 'required' => false, 'unique' => true],
                    'no_whatsapp' => ['label' => 'WhatsApp', 'type' => 'text', 'required' => false],
                    'password' => ['label' => 'Password', 'type' => 'password'],
                    'role' => ['label' => 'Peran', 'type' => 'select', 'options' => ['admin' => 'Admin', 'alumni' => 'Alumni', 'dosen' => 'Dosen']],
                    'jenis_dosen' => ['label' => 'Jenis dosen', 'type' => 'select', 'required' => false, 'options' => ['biasa' => 'Dosen Biasa', 'kaprodi' => 'Kaprodi']],
                    'is_active' => ['label' => 'Akun aktif', 'type' => 'bool'],
                ],
            ],
            'alumni' => [
                'label' => 'Data Alumni', 'model' => Alumni::class, 'cari' => ['nim', 'nama_alumni', 'email'],
                'tampil' => ['nim', 'nama_alumni', 'tahun_lulus', 'status_saat_ini'],
                'kolom' => [
                    'nim' => ['label' => 'NIM', 'type' => 'text', 'unique' => true],
                    'nama_alumni' => ['label' => 'Nama lengkap', 'type' => 'text'],
                    'tahun_lulus' => ['label' => 'Tahun lulus', 'type' => 'number'],
                    'email' => ['label' => 'Email', 'type' => 'email', 'required' => false],
                    'no_whatsapp' => ['label' => 'WhatsApp', 'type' => 'text', 'required' => false],
                    'status_saat_ini' => ['label' => 'Status saat ini', 'type' => 'select', 'options' => Alumni::STATUS],
                    'user_id' => ['label' => 'Akun login', 'type' => 'ref', 'required' => false, 'unique' => true,
                        'options' => fn () => User::where('role', 'alumni')->orderBy('nama_lengkap')->get()->mapWithKeys(fn ($u) => [$u->id => "{$u->nomor_induk} - {$u->nama_lengkap}"])->all()],
                ],
            ],
            'periode' => [
                'label' => 'Periode Survei', 'model' => PeriodeSurvei::class, 'cari' => ['nama_periode'],
                'tampil' => ['nama_periode', 'tanggal_mulai', 'tanggal_selesai', 'is_aktif'],
                'kolom' => [
                    'nama_periode' => ['label' => 'Nama periode', 'type' => 'text'],
                    'tanggal_mulai' => ['label' => 'Tanggal mulai', 'type' => 'date'],
                    'tanggal_selesai' => ['label' => 'Tanggal selesai', 'type' => 'date'],
                    'is_aktif' => ['label' => 'Periode aktif', 'type' => 'bool'],
                ],
            ],
            'pertanyaan' => [
                'label' => 'Pertanyaan Kuesioner', 'model' => PertanyaanSurvei::class, 'cari' => ['teks_pertanyaan'],
                'tampil' => ['periode_id', 'teks_pertanyaan', 'jenis_jawaban', 'urutan'],
                'kolom' => [
                    'periode_id' => ['label' => 'Periode', 'type' => 'ref', 'options' => $refPeriode],
                    'teks_pertanyaan' => ['label' => 'Teks pertanyaan', 'type' => 'textarea'],
                    'jenis_jawaban' => ['label' => 'Jenis jawaban', 'type' => 'select', 'options' => ['teks' => 'Teks bebas', 'skala' => 'Skala 1-5', 'pilihan' => 'Pilihan']],
                    'opsi' => ['label' => 'Opsi pilihan (pisahkan dengan koma)', 'type' => 'text', 'required' => false],
                    'urutan' => ['label' => 'Urutan', 'type' => 'number'],
                ],
            ],
            'jawaban' => [
                'label' => 'Jawaban Tracer Study', 'model' => JawabanSurvei::class, 'cari' => ['isi_jawaban'],
                'tampil' => ['alumni_id', 'pertanyaan_id', 'isi_jawaban'],
                'kolom' => [
                    'alumni_id' => ['label' => 'Alumni', 'type' => 'ref', 'options' => $refAlumni],
                    'pertanyaan_id' => ['label' => 'Pertanyaan', 'type' => 'ref',
                        'options' => fn () => PertanyaanSurvei::orderByDesc('id')->get()->mapWithKeys(fn ($p) => [$p->id => \Illuminate\Support\Str::limit($p->teks_pertanyaan, 70)])->all()],
                    'isi_jawaban' => ['label' => 'Jawaban', 'type' => 'textarea'],
                ],
            ],
            'pekerjaan' => [
                'label' => 'Pekerjaan Alumni', 'model' => PekerjaanAlumni::class, 'cari' => ['perusahaan', 'jabatan'],
                'tampil' => ['alumni_id', 'perusahaan', 'jabatan', 'kesesuaian'],
                'kolom' => [
                    'alumni_id' => ['label' => 'Alumni', 'type' => 'ref', 'options' => $refAlumni],
                    'perusahaan' => ['label' => 'Perusahaan / instansi', 'type' => 'text'],
                    'jabatan' => ['label' => 'Jabatan', 'type' => 'text'],
                    'tanggal_mulai' => ['label' => 'Tanggal mulai kerja', 'type' => 'date', 'required' => false],
                    'waktu_tunggu_bulan' => ['label' => 'Waktu tunggu kerja (bulan)', 'type' => 'number', 'required' => false],
                    'kesesuaian' => ['label' => 'Kesesuaian dengan prodi', 'type' => 'select', 'options' => PekerjaanAlumni::KESESUAIAN],
                ],
            ],
            'lowongan' => [
                'label' => 'Lowongan Kerja', 'model' => LowonganKerja::class, 'cari' => ['judul', 'perusahaan'],
                'tampil' => ['judul', 'perusahaan', 'batas_pendaftaran'],
                'kolom' => [
                    'judul' => ['label' => 'Judul lowongan', 'type' => 'text'],
                    'perusahaan' => ['label' => 'Perusahaan', 'type' => 'text'],
                    'deskripsi' => ['label' => 'Deskripsi', 'type' => 'textarea', 'required' => false],
                    'batas_pendaftaran' => ['label' => 'Batas pendaftaran', 'type' => 'date'],
                    'tautan' => ['label' => 'Tautan pendaftaran (https://...)', 'type' => 'text', 'required' => false],
                ],
            ],
            'pengingat' => [
                'label' => 'Riwayat Pengingat', 'model' => PengingatSurvei::class, 'cari' => ['pesan'],
                'tampil' => ['periode_id', 'alumni_id', 'status', 'created_at'],
                'kolom' => [
                    'periode_id' => ['label' => 'Periode', 'type' => 'ref', 'options' => $refPeriode],
                    'alumni_id' => ['label' => 'Penerima', 'type' => 'ref', 'options' => $refAlumni],
                    'pesan' => ['label' => 'Isi pesan', 'type' => 'textarea'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'auto' => true, 'options' => ['antre' => 'Antre', 'terkirim' => 'Terkirim', 'gagal' => 'Gagal']],
                ],
            ],
        ];
    }

    /** Opsi select/ref: boleh array biasa atau closure (dihitung saat dibutuhkan) */
    public static function opsi(array $kolom): array
    {
        $o = $kolom['options'] ?? [];
        return $o instanceof \Closure ? $o() : $o;
    }
}
