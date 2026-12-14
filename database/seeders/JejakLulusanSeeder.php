<?php

namespace Database\Seeders;

use App\Models\Alumni;
use App\Models\JawabanSurvei;
use App\Models\LowonganKerja;
use App\Models\PekerjaanAlumni;
use App\Models\PengingatSurvei;
use App\Models\PeriodeSurvei;
use App\Models\PertanyaanSurvei;
use App\Models\User;
use Illuminate\Database\Seeder;


class JejakLulusanSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Admin
        User::updateOrCreate(
            ['nomor_induk' => env('ADMIN_USERNAME', 'ADM001')],
            [
                'nama_lengkap' => 'Staf Program Studi',
                'email' => 'admin@example.com',
                'password' => env('ADMIN_PASSWORD', 'admin123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // Akun Dosen Biasa DSN001
        User::updateOrCreate(
            ['nomor_induk' => 'DSN001'],
            [
                'nama_lengkap' => 'Dosen Program Studi',
                'email' => 'dosen@example.com',
                'password' => 'dosen123',
                'role' => 'dosen',
                'jenis_dosen' => 'biasa',
                'is_active' => true,
            ]
        );

        // Delapan akun dummy Dosen tambahan
        // Password seluruh akun: dosen123
        $daftarDosen = [
            ['DSN002', 'Dr. Andi Setiawan, S.Kom., M.Kom.', 'andi.setiawan@example.com'],
            ['DSN003', 'Siti Rahmawati, S.T., M.T.', 'siti.rahmawati@example.com'],
            ['DSN004', 'Budi Santoso, S.Kom., M.T.', 'budi.santoso@example.com'],
            ['DSN005', 'Dewi Anggraini, S.Kom., M.Kom.', 'dewi.anggraini@example.com'],
            ['DSN006', 'Rizal Firmansyah, S.T., M.Kom.', 'rizal.firmansyah@example.com'],
            ['DSN007', 'Maya Puspitasari, S.Kom., M.T.', 'maya.puspitasari@example.com'],
            ['DSN008', 'Fajar Nugroho, S.Kom., M.Kom.', 'fajar.nugroho@example.com'],
            ['DSN009', 'Nina Kurniawati, S.T., M.T.', 'nina.kurniawati@example.com'],
        ];

        foreach ($daftarDosen as [$nomorInduk, $nama, $email]) {
            User::updateOrCreate(
                ['nomor_induk' => $nomorInduk],
                [
                    'nama_lengkap' => $nama,
                    'email' => $email,
                    'password' => 'dosen123',
                    'role' => 'dosen',
                    'jenis_dosen' => 'biasa',
                    'is_active' => true,
                ]
            );
        }

        // Akun Kaprodi KPR001
        User::updateOrCreate(
            ['nomor_induk' => 'KPR001'],
            [
                'nama_lengkap' => 'Ketua Program Studi',
                'email' => 'kaprodi@example.com',
                'password' => 'kaprodi123',
                'role' => 'dosen',
                'jenis_dosen' => 'kaprodi',
                'is_active' => true,
            ]
        );

        // Jika data alumni dummy sudah ada, hentikan pembuatan
        // data alumni, survei, pekerjaan, dan lowongan agar tidak duplikat.
        if (Alumni::whereIn('nim', [
            '2010101', '2010102', '2010103', '2010104', '2010105', '2010106',
            '2010107', '2010108', '2010109', '2010110', '2010111', '2010112',
            '2010113', '2010114', '2010115', '2010116', '2010117', '2010118',
        ])->exists()) {
            return;
        }

        // [nim, nama, tahun lulus, status]
        $daftar = [
            ['2010101', 'Rizky Pratama', 2023, 'bekerja'],
            ['2010102', 'Siti Nurhaliza', 2023, 'bekerja'],
            ['2010103', 'Dimas Anggara', 2024, 'mencari_kerja'],
            ['2010104', 'Putri Maharani', 2022, 'bekerja'],
            ['2010105', 'Fajar Nugraha', 2022, 'wirausaha'],
            ['2010106', 'Anisa Rahma', 2024, 'mencari_kerja'],
            ['2010107', 'Bayu Setiawan', 2024, 'bekerja'],
            ['2010108', 'Dewi Lestari', 2025, 'mencari_kerja'],
            ['2010109', 'Ilham Maulana', 2025, 'bekerja'],
            ['2010110', 'Nabila Azzahra', 2023, 'bekerja'],
            ['2010111', 'Rama Wijaya', 2022, 'bekerja'],
            ['2010112', 'Salsabila Putri', 2025, 'mencari_kerja'],
            ['2010113', 'Galih Prakoso', 2021, 'bekerja'],
            ['2010114', 'Maya Kusuma', 2021, 'wirausaha'],
            ['2010115', 'Yoga Permana', 2021, 'bekerja'],
            ['2010116', 'Intan Permata', 2024, 'bekerja'],
            ['2010117', 'Reza Firmansyah', 2023, 'mencari_kerja'],
            ['2010118', 'Citra Ayu', 2022, 'bekerja'],
        ];

        $alumni = [];

        foreach ($daftar as $i => [$nim, $nama, $tahun, $status]) {
            $user = User::create([
                'nomor_induk' => $nim,
                'nama_lengkap' => $nama,
                'password' => $nim,
                'role' => 'alumni',
            ]);

            $alumni[$nim] = Alumni::create([
                'user_id' => $user->id,
                'nim' => $nim,
                'nama_alumni' => $nama,
                'tahun_lulus' => $tahun,
                'status_saat_ini' => $status,
                'email' => strtolower(explode(' ', $nama)[0]) . '@example.com',
                'no_whatsapp' => '0812000' . str_pad(
                    (string) ($i + 1),
                    5,
                    '0',
                    STR_PAD_LEFT
                ),
            ]);
        }

        // Periode survei
        $lama = PeriodeSurvei::create([
            'nama_periode' => 'Tracer Study 2025',
            'tanggal_mulai' => '2025-09-01',
            'tanggal_selesai' => '2025-12-31',
            'is_aktif' => false,
        ]);

        $baru = PeriodeSurvei::create([
            'nama_periode' => 'Tracer Study 2026',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2027-01-31',
            'is_aktif' => true,
        ]);

        $qLama = [
            PertanyaanSurvei::create([
                'periode_id' => $lama->id,
                'teks_pertanyaan' => 'Seberapa relevan kurikulum prodi dengan pekerjaan Anda?',
                'jenis_jawaban' => 'skala',
                'urutan' => 1,
            ]),
            PertanyaanSurvei::create([
                'periode_id' => $lama->id,
                'teks_pertanyaan' => 'Kompetensi apa yang paling terpakai di pekerjaan Anda?',
                'jenis_jawaban' => 'teks',
                'urutan' => 2,
            ]),
        ];

        $qBaru = [
            PertanyaanSurvei::create([
                'periode_id' => $baru->id,
                'teks_pertanyaan' => 'Bagaimana Anda mendapatkan pekerjaan pertama?',
                'jenis_jawaban' => 'pilihan',
                'opsi' => 'Lowongan kampus,Jejaring alumni,Portal kerja,Lainnya',
                'urutan' => 1,
            ]),
            PertanyaanSurvei::create([
                'periode_id' => $baru->id,
                'teks_pertanyaan' => 'Seberapa relevan kurikulum prodi dengan pekerjaan Anda?',
                'jenis_jawaban' => 'skala',
                'urutan' => 2,
            ]),
            PertanyaanSurvei::create([
                'periode_id' => $baru->id,
                'teks_pertanyaan' => 'Seberapa puas Anda dengan mata kuliah pemrograman?',
                'jenis_jawaban' => 'skala',
                'urutan' => 3,
            ]),
            PertanyaanSurvei::create([
                'periode_id' => $baru->id,
                'teks_pertanyaan' => 'Kompetensi apa yang paling terpakai di pekerjaan Anda?',
                'jenis_jawaban' => 'teks',
                'urutan' => 4,
            ]),
            PertanyaanSurvei::create([
                'periode_id' => $baru->id,
                'teks_pertanyaan' => 'Saran Anda untuk pengembangan kurikulum',
                'jenis_jawaban' => 'teks',
                'urutan' => 5,
            ]),
        ];

        // Data pekerjaan alumni
        foreach ([
            ['2010101', 'PT Teknologi Nusantara', 'Web Developer', '2023-09-01', 2, 'sesuai'],
            ['2010102', 'SMK Negeri 3 Bandung', 'Guru Informatika', '2023-08-01', 1, 'sesuai'],
            ['2010104', 'PT Data Cerdas', 'Data Analyst', '2022-10-01', 3, 'sebagian'],
            ['2010107', 'Startup Edukasi Kita', 'Frontend Engineer', '2024-10-01', 4, 'sesuai'],
            ['2010109', 'Bank Mitra Sejahtera', 'Staf Operasional', '2025-11-01', 5, 'tidak_sesuai'],
            ['2010110', 'SMA Negeri 1 Cimahi', 'Guru Informatika', '2023-09-01', 2, 'sesuai'],
            ['2010111', 'CV Solusi Digital', 'QA Tester', '2022-12-01', 6, 'sebagian'],
            ['2010113', 'PT Kreasi Aplikasi', 'Backend Developer', '2021-11-01', 3, 'sesuai'],
            ['2010115', 'Dinas Pendidikan Kota', 'Staf IT', '2022-02-01', 8, 'sebagian'],
            ['2010116', 'PT Media Belajar', 'Instructional Designer', '2024-09-01', 3, 'sesuai'],
            ['2010118', 'PT Logistik Prima', 'IT Support', '2022-09-01', 4, 'tidak_sesuai'],
        ] as [$nim, $usaha, $jabatan, $mulai, $tunggu, $sesuai]) {
            PekerjaanAlumni::create([
                'alumni_id' => $alumni[$nim]->id,
                'perusahaan' => $usaha,
                'jabatan' => $jabatan,
                'tanggal_mulai' => $mulai,
                'waktu_tunggu_bulan' => $tunggu,
                'kesesuaian' => $sesuai,
            ]);
        }

        // Jawaban periode 2025
        foreach ([
            '2010101' => 4,
            '2010102' => 5,
            '2010104' => 3,
            '2010105' => 4,
            '2010107' => 4,
            '2010110' => 5,
            '2010111' => 3,
            '2010113' => 4,
        ] as $nim => $skor) {
            JawabanSurvei::create([
                'alumni_id' => $alumni[$nim]->id,
                'pertanyaan_id' => $qLama[0]->id,
                'isi_jawaban' => (string) $skor,
            ]);

            JawabanSurvei::create([
                'alumni_id' => $alumni[$nim]->id,
                'pertanyaan_id' => $qLama[1]->id,
                'isi_jawaban' => 'Pemrograman dan analisis kebutuhan',
            ]);
        }

        // Jawaban periode 2026
        foreach ([
            '2010101' => [4, 5, 'Lowongan kampus'],
            '2010102' => [5, 4, 'Jejaring alumni'],
            '2010104' => [3, 4, 'Portal kerja'],
            '2010107' => [4, 4, 'Lowongan kampus'],
            '2010110' => [5, 5, 'Jejaring alumni'],
        ] as $nim => [$rel, $puas, $cara]) {
            $id = $alumni[$nim]->id;

            JawabanSurvei::create([
                'alumni_id' => $id,
                'pertanyaan_id' => $qBaru[0]->id,
                'isi_jawaban' => $cara,
            ]);

            JawabanSurvei::create([
                'alumni_id' => $id,
                'pertanyaan_id' => $qBaru[1]->id,
                'isi_jawaban' => (string) $rel,
            ]);

            JawabanSurvei::create([
                'alumni_id' => $id,
                'pertanyaan_id' => $qBaru[2]->id,
                'isi_jawaban' => (string) $puas,
            ]);
        }

        // Data lowongan kerja
        foreach ([
            ['Junior Web Developer', 'PT Teknologi Nusantara', 'Membangun aplikasi web internal memakai PHP dan JavaScript.', '2027-02-15', 'https://example.com/lowongan/1'],
            ['Guru Informatika SMK', 'Yayasan Pendidikan Mandiri', 'Mengajar pemrograman dasar dan basis data untuk kelas X dan XI.', '2027-01-31', 'https://example.com/lowongan/2'],
            ['Data Analyst Trainee', 'PT Data Cerdas', 'Program pelatihan analis data selama enam bulan.', '2027-03-10', 'https://example.com/lowongan/3'],
            ['Asisten Laboratorium Komputer', 'Universitas Mitra', 'Mendampingi praktikum dan merawat laboratorium.', '2026-11-20', null],
        ] as [$judul, $usaha, $desk, $batas, $link]) {
            LowonganKerja::create([
                'judul' => $judul,
                'perusahaan' => $usaha,
                'deskripsi' => $desk,
                'batas_pendaftaran' => $batas,
                'tautan' => $link,
            ]);
        }

        // Pengingat survei
        PengingatSurvei::create([
            'periode_id' => $baru->id,
            'alumni_id' => $alumni['2010103']->id,
            'pesan' => 'Halo Dimas Anggara, program studi mengajak Anda mengisi Tracer Study 2026.',
            'status' => 'antre',
        ]);
    }
}
