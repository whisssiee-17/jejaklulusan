<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Models\JawabanSurvei;
use App\Models\LowonganKerja;
use App\Models\PekerjaanAlumni;
use App\Models\PengingatSurvei;
use App\Models\PeriodeSurvei;
use App\Models\User;
use Database\Seeders\JejakLulusanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JejakLulusanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(JejakLulusanSeeder::class);
    }

    private function sebagai(string $nomorInduk): self
    {
        return $this->actingAs(User::where('nomor_induk', $nomorInduk)->firstOrFail());
    }

    public function test_halaman_guest_terbuka_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Ke mana lulusan kita melangkah')->assertSee('Junior Web Developer');
        $this->get('/lowongan')->assertOk()->assertSee('Data Analyst Trainee')->assertDontSee('Asisten Laboratorium Komputer'); // sudah kedaluwarsa
        $this->get('/lowongan?q=guru')->assertOk()->assertSee('Guru Informatika SMK')->assertDontSee('Data Analyst Trainee');
        $this->get('/login')->assertOk();
    }

    public function test_halaman_terproteksi_mengarah_ke_login(): void
    {
        foreach (['/admin/dashboard', '/alumni/beranda', '/dosen/overview', '/profil'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_login_per_peran_dan_logout(): void
    {
        $this->post('/portal-staf', ['nomor_induk' => 'ADM001', 'password' => 'admin123'])->assertRedirect(route('admin.dashboard'));
        $this->post('/logout')->assertRedirect(route('login'));
        $this->post('/login', ['nomor_induk' => 'DSN001', 'password' => 'dosen123'])->assertRedirect(route('dosen.overview'));
        $this->post('/logout');
        $this->post('/login', ['nomor_induk' => 'KPR001', 'password' => 'kaprodi123'])->assertRedirect(route('kaprodi.overview'));
        $this->post('/logout');
        $this->post('/login', ['nomor_induk' => '2010101', 'password' => '2010101'])->assertRedirect(route('alumni.beranda'));
    }

    public function test_login_gagal_dan_akun_nonaktif(): void
    {
        $this->post('/login', ['nomor_induk' => 'DSN001', 'password' => 'salah'])->assertRedirect(route('login'))->assertSessionHas('login_error');
        User::where('nomor_induk', '2010102')->update(['is_active' => false]);
        $this->post('/login', ['nomor_induk' => '2010102', 'password' => '2010102'])->assertSessionHas('login_error');
        $this->assertGuest();
    }

    public function test_pembatasan_akses_antar_peran(): void
    {
        $this->sebagai('2010101')->get('/admin/dashboard')->assertForbidden();
        $this->sebagai('2010101')->get('/dosen/overview')->assertForbidden();
        $this->sebagai('2010101')->get('/kaprodi/overview')->assertForbidden();
        $this->sebagai('DSN001')->get('/admin/data/alumni')->assertForbidden();
        $this->sebagai('DSN001')->get('/alumni/beranda')->assertForbidden();
        $this->sebagai('DSN001')->get('/kaprodi/overview')->assertForbidden();
        $this->sebagai('DSN001')->get('/kaprodi/laporan')->assertForbidden();
        $this->sebagai('DSN001')->put('/kaprodi/laporan/1', [])->assertForbidden();
        $this->sebagai('DSN001')->delete('/kaprodi/laporan/1')->assertForbidden();
        $this->sebagai('ADM001')->get('/alumni/kuesioner')->assertForbidden();
    }

    public function test_semua_halaman_admin_terbuka(): void
    {
        $a = $this->sebagai('ADM001');
        $a->get('/admin/dashboard')->assertOk()->assertSee('Partisipasi');
        foreach (['akun', 'alumni', 'periode', 'pertanyaan', 'jawaban', 'pekerjaan', 'lowongan', 'pengingat'] as $slug) {
            $a->get("/admin/data/$slug")->assertOk();
        }
        $a->get('/admin/data/tidak-ada')->assertNotFound();
        $a->get('/admin/pengingat')->assertOk()->assertSee('Dimas');
        $a->get('/admin/data/alumni?q=Rizky')->assertOk()->assertViewHas('rows', fn ($r) => $r->total() === 1 && $r->first()->nama_alumni === 'Rizky Pratama');
    }

    public function test_admin_jawaban_digabung_per_submit_dan_crud(): void
    {
        $a = $this->sebagai('ADM001');
        $periodeAktif = PeriodeSurvei::aktif();
        $periodeLama = PeriodeSurvei::where('is_aktif', false)->firstOrFail();

        // Seeder: 8 alumni mengisi periode 2025 + 5 alumni mengisi periode 2026 = 13 pengisian (bukan 31 baris terpisah)
        $a->get('/admin/data/jawaban')
            ->assertOk()
            ->assertViewHas('rows', fn ($r) => $r->total() === 13);

        // Filter periode dan pencarian nama alumni
        $a->get("/admin/data/jawaban?periode={$periodeAktif->id}&q=Rizky")
            ->assertOk()
            ->assertViewHas('rows', fn ($r) => $r->total() === 1 && $r->first()->daftar_jawaban->count() === 3);

        // Tambah jawaban gabungan untuk alumni yang belum mengisi periode aktif
        $alumni = Alumni::where('nim', '2010103')->firstOrFail();
        $q = $periodeAktif->pertanyaan;

        $a->post('/admin/data/jawaban', [
            'alumni_id' => $alumni->id,
            'periode_id' => $periodeAktif->id,
            'j' => [
                $q[0]->id => 'Portal kerja',
                $q[1]->id => '4',
                $q[3]->id => 'Pengembangan Web',
            ],
        ])->assertRedirect(route('admin.data', 'jawaban'))->assertSessionHas('success');

        $this->assertSame(3, $alumni->jawaban()->count());

        // Ubah beberapa jawaban sekaligus dalam satu submit (termasuk mengosongkan satu jawaban dan menambah jawaban lain)
        $repId = JawabanSurvei::where('alumni_id', $alumni->id)->value('id');
        $a->put("/admin/data/jawaban/{$repId}", [
            'grouped_submit' => 1,
            'j' => [
                $q[0]->id => 'Jejaring alumni',
                $q[1]->id => '',
                $q[2]->id => '5',
                $q[3]->id => 'Basis Data',
            ],
        ])->assertRedirect(route('admin.data', 'jawaban'))->assertSessionHas('success');

        $this->assertSame('Jejaring alumni', $alumni->jawaban()->where('pertanyaan_id', $q[0]->id)->value('isi_jawaban'));
        $this->assertNull($alumni->jawaban()->where('pertanyaan_id', $q[1]->id)->first());
        $this->assertSame('5', $alumni->jawaban()->where('pertanyaan_id', $q[2]->id)->value('isi_jawaban'));
        $this->assertSame('Basis Data', $alumni->jawaban()->where('pertanyaan_id', $q[3]->id)->value('isi_jawaban'));

        // Pastikan hapus pengisian pada satu periode tidak menghapus periode lainnya
        $rizky = Alumni::where('nim', '2010101')->firstOrFail();
        $rizky2026RepId = JawabanSurvei::where('alumni_id', $rizky->id)
            ->whereHas('pertanyaan', fn ($p) => $p->where('periode_id', $periodeAktif->id))
            ->value('id');

        $a->delete("/admin/data/jawaban/{$rizky2026RepId}")
            ->assertRedirect(route('admin.data', 'jawaban'))
            ->assertSessionHas('success');

        $this->assertSame(0, $rizky->jawaban()->whereHas('pertanyaan', fn ($p) => $p->where('periode_id', $periodeAktif->id))->count());
        $this->assertSame(2, $rizky->jawaban()->whereHas('pertanyaan', fn ($p) => $p->where('periode_id', $periodeLama->id))->count());
    }

    public function test_crud_lowongan_oleh_admin(): void
    {
        $a = $this->sebagai('ADM001');
        $a->post('/admin/data/lowongan', ['judul' => 'Uji', 'perusahaan' => 'PT Uji', 'batas_pendaftaran' => '2027-05-01', 'tautan' => 'bukan-url'])->assertSessionHasErrors('tautan');
        $a->post('/admin/data/lowongan', ['judul' => 'Uji', 'perusahaan' => 'PT Uji', 'batas_pendaftaran' => '2027-05-01', 'tautan' => 'https://example.com'])->assertSessionHas('success');
        $id = LowonganKerja::where('judul', 'Uji')->value('id');
        $this->assertNotNull($id);
        $a->put("/admin/data/lowongan/$id", ['judul' => 'Uji Ubah', 'perusahaan' => 'PT Uji', 'batas_pendaftaran' => '2027-06-01'])->assertSessionHas('success');
        $this->assertSame('Uji Ubah', LowonganKerja::find($id)->judul);
        $a->delete("/admin/data/lowongan/$id")->assertSessionHas('success');
        $this->assertNull(LowonganKerja::find($id));
    }

    public function test_crud_akun_hash_password_dan_validasi(): void
    {
        $a = $this->sebagai('ADM001');
        $a->post('/admin/data/akun', ['nomor_induk' => 'X1', 'nama_lengkap' => 'Uji', 'role' => 'alumni', 'is_active' => 1])->assertSessionHasErrors('password');
        $a->post('/admin/data/akun', ['nomor_induk' => 'X1', 'nama_lengkap' => 'Uji', 'password' => 'rahasia1', 'role' => 'alumni', 'is_active' => 1])->assertSessionHas('success');
        $u = User::where('nomor_induk', 'X1')->first();
        $this->assertNotSame('rahasia1', $u->password);
        $this->assertTrue(\Hash::check('rahasia1', $u->password));
        $a->post('/admin/data/akun', ['nomor_induk' => 'X1', 'nama_lengkap' => 'Kembar', 'password' => 'rahasia1', 'role' => 'alumni'])->assertSessionHasErrors('nomor_induk');
        // ubah tanpa mengisi password: password lama tetap
        $a->put("/admin/data/akun/{$u->id}", ['nomor_induk' => 'X1', 'nama_lengkap' => 'Uji Baru', 'role' => 'alumni', 'is_active' => 1]);
        $this->assertTrue(\Hash::check('rahasia1', $u->fresh()->password));
        // admin tidak bisa menghapus atau menonaktifkan akunnya sendiri
        $admin = User::where('nomor_induk', 'ADM001')->first();
        $a->delete("/admin/data/akun/{$admin->id}")->assertSessionHas('error');
        $a->put("/admin/data/akun/{$admin->id}", ['nomor_induk' => 'ADM001', 'nama_lengkap' => 'X', 'role' => 'admin', 'is_active' => 0])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_pertanyaan_pilihan_wajib_opsi_dan_periode_aktif_tunggal(): void
    {
        $a = $this->sebagai('ADM001');
        $p = PeriodeSurvei::aktif();
        $a->post('/admin/data/pertanyaan', ['periode_id' => $p->id, 'teks_pertanyaan' => 'Uji?', 'jenis_jawaban' => 'pilihan', 'urutan' => 9])->assertSessionHasErrors('opsi');
        $a->post('/admin/data/periode', ['nama_periode' => 'Periode Baru', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-01-01', 'is_aktif' => 1])->assertSessionHasErrors('tanggal_selesai');
        $a->post('/admin/data/periode', ['nama_periode' => 'Periode Baru', 'tanggal_mulai' => '2027-02-01', 'tanggal_selesai' => '2027-05-01', 'is_aktif' => 1])->assertSessionHas('success');
        $this->assertSame(1, PeriodeSurvei::where('is_aktif', true)->count());
        $this->assertSame('Periode Baru', PeriodeSurvei::aktif()->nama_periode);
    }

    public function test_impor_alumni_dari_csv_dan_template(): void
    {
        $a = $this->sebagai('ADM001');
        $a->get('/admin/template/alumni')->assertOk()->assertHeader('content-disposition');
        $file = new UploadedFile(base_path('database/dummy/alumni_dummy.csv'), 'alumni.csv', 'text/csv', null, true);
        $a->post('/admin/import/alumni', ['excel_file' => $file])->assertSessionHas('success');
        $this->assertSame(5, Alumni::whereIn('nim', ['2010201', '2010202', '2010203', '2010204', '2010205'])->count());
        $this->assertNotNull(User::where('nomor_induk', '2010201')->first());
        $this->assertSame(1, Alumni::where('nim', '2010101')->count());   // NIM kembar dilewati
        $a->post('/admin/import/alumni', [])->assertSessionHasErrors('excel_file');
    }

    public function test_kirim_pengingat_mencatat_alumni_yang_belum_mengisi(): void
    {
        $periode = PeriodeSurvei::aktif();
        $belum = \App\Support\Statistik::belumMengisi($periode->id)->count();
        $sebelum = PengingatSurvei::count();
        $this->sebagai('ADM001')->post('/admin/pengingat', ['pesan' => 'Halo {nama}, isi {periode}'])->assertSessionHas('success');
        $this->assertSame($sebelum + $belum, PengingatSurvei::count());
        $p = PengingatSurvei::latest('id')->first();
        $this->assertSame('antre', $p->status);                                   // tanpa token Fonnte
        $this->assertStringContainsString('Tracer Study 2026', $p->pesan);
        $this->assertStringNotContainsString('{nama}', $p->pesan);
    }

    public function test_pengingat_target_terpilih_jeda_kirim_ulang_dan_notifikasi_alumni(): void
    {
        $a = $this->sebagai('ADM001');
        $periode = PeriodeSurvei::aktif();
        $dimas = Alumni::where('nim', '2010103')->firstOrFail(); // sudah punya 1 pengingat di seeder
        $anisa = Alumni::where('nim', '2010106')->firstOrFail(); // belum pernah diingatkan

        // Pilih target kosong ditolak
        $a->post('/admin/pengingat', ['pilih_target' => 1, 'pesan' => 'Halo {nama}'])
            ->assertSessionHas('error');

        // Kirim ke alumni terpilih dengan placeholder lengkap + jeda 7 hari
        // Dimas baru diingatkan (seeder), jadi dilewati; Anisa menerima pengingat
        $sebelum = PengingatSurvei::count();
        $a->post('/admin/pengingat', [
            'pilih_target' => 1,
            'jeda_hari' => 7,
            'alumni_ids' => [$dimas->id, $anisa->id],
            'pesan' => 'Halo {nama} ({nim}, {tahun_lulus}), isi {periode} sebelum {batas}',
        ])->assertSessionHas('success');

        $this->assertSame($sebelum + 1, PengingatSurvei::count());
        $baru = PengingatSurvei::latest('id')->first();
        $this->assertSame($anisa->id, $baru->alumni_id);
        $this->assertStringContainsString('2010106', $baru->pesan);
        $this->assertStringContainsString('2024', $baru->pesan);
        $this->assertStringNotContainsString('{batas}', $baru->pesan);

        // Simulasi Fonnte aktif + kirim ulang pengingat gagal & satuan
        config(['services.fonnte.token' => 'token-uji']);
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true], 200)]);

        $gagal = PengingatSurvei::create([
            'periode_id' => $periode->id,
            'alumni_id' => $anisa->id,
            'pesan' => 'Coba ulang',
            'status' => 'gagal',
        ]);

        $a->post('/admin/pengingat/ulang-gagal')->assertSessionHas('success');
        $this->assertSame('terkirim', $gagal->fresh()->status);

        $a->post("/admin/pengingat/{$baru->id}/ulang")->assertSessionHas('success');
        $this->assertSame('terkirim', $baru->fresh()->status);

        // Notifikasi pengingat muncul di beranda alumni sebelum mengisi, lalu hilang setelah mengisi
        $this->sebagai('2010106')->get('/alumni/beranda')->assertOk()->assertSee('Pengingat terbaru');
        $q = $periode->pertanyaan;
        $this->sebagai('2010106')->post('/alumni/kuesioner', ['j' => [$q[1]->id => '5']])->assertSessionHas('success');
        $this->sebagai('2010106')->get('/alumni/beranda')->assertOk()->assertDontSee('Pengingat terbaru');

        // CRUD Riwayat Pengingat (/admin/data/pengingat) menentukan status otomatis tanpa input status manual
        config(['services.fonnte.token' => '']);
        $this->sebagai('ADM001')->post('/admin/data/pengingat', [
            'periode_id' => $periode->id,
            'alumni_id' => $dimas->id,
            'pesan' => 'Halo {nama}, pengingat otomatis',
        ])->assertRedirect(route('admin.data', 'pengingat'))->assertSessionHas('success');

        $dibuat = PengingatSurvei::latest('id')->first();
        $this->assertSame('antre', $dibuat->status);
        $this->assertStringContainsString($dimas->nama_alumni, $dibuat->pesan);

        config(['services.fonnte.token' => 'token-uji']);
        $this->sebagai('ADM001')->put("/admin/data/pengingat/{$dibuat->id}", [
            'periode_id' => $periode->id,
            'alumni_id' => $dimas->id,
            'pesan' => 'Halo {nama}, update otomatis',
        ])->assertRedirect(route('admin.data', 'pengingat'))->assertSessionHas('success');

        $this->assertSame('terkirim', $dibuat->fresh()->status);
    }

    public function test_alumni_mengisi_kuesioner(): void
    {
        $periode = PeriodeSurvei::aktif();
        $q = $periode->pertanyaan;
        $alumni = Alumni::where('nim', '2010106')->first();
        $this->sebagai('2010106')->get('/alumni/kuesioner')->assertOk()->assertSee($q[1]->teks_pertanyaan);

        $this->sebagai('2010106')->post('/alumni/kuesioner', ['j' => [$q[1]->id => '9']])->assertSessionHas('error');  // skala tidak valid
        $this->sebagai('2010106')->post('/alumni/kuesioner', ['j' => [$q[0]->id => 'Bukan opsi']])->assertSessionHas('error');
        $this->sebagai('2010106')->post('/alumni/kuesioner', ['j' => []])->assertSessionHas('error');
        $this->sebagai('2010106')->post('/alumni/kuesioner', ['j' => [$q[0]->id => 'Portal kerja', $q[1]->id => '4', $q[3]->id => 'Algoritma']])->assertSessionHas('success');
        $this->assertSame(3, $alumni->jawaban()->count());
        // kirim ulang = memperbarui, bukan menggandakan
        $this->sebagai('2010106')->post('/alumni/kuesioner', ['j' => [$q[1]->id => '5']]);
        $this->assertSame(3, $alumni->jawaban()->count());
        $this->assertSame('5', $alumni->jawaban()->where('pertanyaan_id', $q[1]->id)->value('isi_jawaban'));
        // pertanyaan dari periode lama diabaikan
        $lama = PeriodeSurvei::where('is_aktif', false)->first()->pertanyaan->first();
        $this->sebagai('2010106')->post('/alumni/kuesioner', ['j' => [$lama->id => '3']])->assertSessionHas('error');
        $this->assertSame(0, $alumni->jawaban()->where('pertanyaan_id', $lama->id)->count());
    }

    public function test_alumni_crud_pekerjaan_hanya_milik_sendiri(): void
    {
        $saya = Alumni::where('nim', '2010103')->first();
        $punyaLain = PekerjaanAlumni::first();
        $data = ['perusahaan' => 'PT Baru', 'jabatan' => 'Dev', 'tanggal_mulai' => '2026-01-01', 'waktu_tunggu_bulan' => 2, 'kesesuaian' => 'sesuai'];

        $this->sebagai('2010103')->post('/alumni/pekerjaan', ['perusahaan' => '', 'jabatan' => ''])->assertSessionHasErrors(['perusahaan', 'jabatan']);
        $this->sebagai('2010103')->post('/alumni/pekerjaan', $data)->assertSessionHas('success');
        $id = $saya->pekerjaan()->first()->id;
        $this->sebagai('2010103')->put("/alumni/pekerjaan/$id", ['jabatan' => 'Senior Dev'] + $data)->assertSessionHas('success');
        $this->assertSame('Senior Dev', PekerjaanAlumni::find($id)->jabatan);

        $this->sebagai('2010103')->put("/alumni/pekerjaan/{$punyaLain->id}", $data)->assertNotFound();
        $this->sebagai('2010103')->delete("/alumni/pekerjaan/{$punyaLain->id}")->assertNotFound();
        $this->assertNotNull(PekerjaanAlumni::find($punyaLain->id));

        $this->sebagai('2010103')->delete("/alumni/pekerjaan/$id")->assertSessionHas('success');
        $this->assertNull(PekerjaanAlumni::find($id));
    }

    public function test_halaman_alumni_dan_akun_belum_terhubung(): void
    {
        $a = $this->sebagai('2010101');
        $a->get('/alumni/beranda')->assertOk()->assertSee('Rizky Pratama');
        $a->get('/alumni/pekerjaan')->assertOk()->assertSee('PT Teknologi Nusantara');
        $a->get('/lowongan')->assertOk();

        $yatim = User::create(['nomor_induk' => 'Z9', 'nama_lengkap' => 'Tanpa Alumni', 'password' => 'abcdef', 'role' => 'alumni']);
        $this->actingAs($yatim)->get('/alumni/beranda')->assertOk()->assertSee('belum terhubung');
        $this->actingAs($yatim)->get('/alumni/kuesioner')->assertRedirect(route('alumni.beranda'));
    }

    public function test_dashboard_dan_laporan_dosen(): void
    {
        $k = $this->sebagai('DSN001');
        $k->get('/dosen/overview')->assertOk()->assertSee('Partisipasi per periode')->assertSee('Tracer Study 2026');
        $k->get('/dosen/laporan')->assertOk()->assertSee('Rizky Pratama');
        $k->get('/dosen/laporan?tahun=2025')->assertOk()->assertSee('Dewi Lestari')->assertDontSee('Rizky Pratama');
        $k->get('/dosen/laporan?status=wirausaha')->assertOk()->assertSee('Fajar Nugraha')->assertDontSee('Rizky Pratama');
        $this->sebagai('DSN001')->get('/dosen/laporan/ekspor')->assertOk()->assertHeader('content-disposition');
        $csv = $this->sebagai('DSN001')->get('/dosen/laporan/ekspor?format=csv&tahun=2025');
        $csv->assertOk();
        $this->assertStringContainsString('Dewi Lestari', $csv->baseResponse->getFile()->getContent() ?? '');
    }

    public function test_dashboard_laporan_dan_kelola_kaprodi(): void
    {
        $k = $this->sebagai('KPR001');
        $k->get('/kaprodi/overview')->assertOk()->assertSee('Partisipasi per periode')->assertSee('Tracer Study 2026');
        $k->get('/kaprodi/laporan')->assertOk()->assertSee('Rizky Pratama');
        $k->get('/kaprodi/laporan/ekspor')->assertOk()->assertHeader('content-disposition');

        $alumni = Alumni::where('nim', '2010108')->firstOrFail();
        $k->put("/kaprodi/laporan/{$alumni->id}", [
            'nama_alumni' => 'Dewi Lestari Updated',
            'tahun_lulus' => 2025,
            'status_saat_ini' => 'bekerja',
            'perusahaan' => 'PT Maju',
            'jabatan' => 'Engineer',
            'waktu_tunggu_bulan' => 2,
            'kesesuaian' => 'sesuai',
        ])->assertSessionHas('success');
        $this->assertSame('Dewi Lestari Updated', $alumni->fresh()->nama_alumni);

        $k->delete("/kaprodi/laporan/{$alumni->id}")->assertSessionHas('success');
        $this->assertNull(Alumni::find($alumni->id));
    }

    public function test_edit_profil_dan_ganti_password(): void
    {
        $this->sebagai('2010101')->get('/profil')->assertOk();
        $this->sebagai('2010101')->put('/profil', ['nama_lengkap' => 'Rizky P', 'email' => 'baru@example.com', 'no_whatsapp' => '0811', 'status_saat_ini' => 'wirausaha'])->assertSessionHas('success');
        $a = Alumni::where('nim', '2010101')->first();
        $this->assertSame('wirausaha', $a->status_saat_ini);
        $this->assertSame('baru@example.com', $a->email);

        $this->sebagai('2010101')->put('/profil', ['nama_lengkap' => 'Rizky P', 'password_lama' => 'salah', 'password' => 'baru123', 'password_confirmation' => 'baru123'])->assertSessionHasErrors('password_lama');
        $this->sebagai('2010101')->put('/profil', ['nama_lengkap' => 'Rizky P', 'password_lama' => '2010101', 'password' => 'baru123', 'password_confirmation' => 'baru123'])->assertSessionHas('success');
        $this->assertTrue(\Hash::check('baru123', User::where('nomor_induk', '2010101')->first()->password));
    }

    public function test_masuk_cepat_hanya_saat_demo_aktif(): void
    {
        config(['app.demo_login' => false]);
        $this->get('/demo-login/alumni')->assertNotFound();
        config(['app.demo_login' => true]);
        $this->get('/demo-login/admin')->assertNotFound(); // admin tidak ada di masuk cepat

        $this->get('/demo-login/alumni')->assertRedirect(route('alumni.beranda'));
        $this->assertSame('alumni', auth()->user()->role);
        $this->assertTrue(auth()->user()->isTamu());
        $this->get('/profil')->assertRedirect(route('alumni.beranda'));
        $this->get('/alumni/kuesioner')->assertRedirect(route('alumni.beranda'));

        $this->get('/demo-login/dosen')->assertRedirect(route('dosen.overview'));
        $this->assertTrue(auth()->user()->isDosenBiasa());

        $this->get('/demo-login/kaprodi')->assertRedirect(route('kaprodi.overview'));
        $this->assertTrue(auth()->user()->isKaprodi());
    }

    // ---------- Akses admin khusus ----------

    public function test_admin_tidak_bisa_masuk_lewat_halaman_login_biasa(): void
    {
        $this->post('/login', ['nomor_induk' => 'ADM001', 'password' => 'admin123'])
            ->assertRedirect(route('login'))->assertSessionHas('login_error');
        $this->assertGuest();
        $this->get('/login')->assertOk()->assertDontSee('portal-staf')->assertDontSee('Admin');
        $this->get('/')->assertOk()->assertDontSee('portal-staf');
    }

    public function test_login_admin_lewat_alamat_khusus(): void
    {
        $this->get('/portal-staf')->assertOk()->assertSee('Akses Khusus Staf Prodi')->assertDontSee('Kunci akses');
        $this->get('/admin/login')->assertNotFound();

        $this->post('/portal-staf', ['nomor_induk' => 'ADM001', 'password' => 'salah'])
            ->assertRedirect(route('admin.login'))->assertSessionHas('login_error');
        $this->assertGuest();

        // akun non-admin tidak bisa masuk lewat pintu admin
        $this->post('/portal-staf', ['nomor_induk' => 'DSN001', 'password' => 'dosen123'])->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->post('/portal-staf', ['nomor_induk' => 'ADM001', 'password' => 'admin123'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_kunci_akses_admin_opsional(): void
    {
        config(['app.admin_access_key' => 'kunci-rahasia']);
        $this->get('/portal-staf')->assertOk()->assertSee('Kunci akses');

        $this->post('/portal-staf', ['nomor_induk' => 'ADM001', 'password' => 'admin123'])->assertSessionHas('login_error');
        $this->post('/portal-staf', ['nomor_induk' => 'ADM001', 'password' => 'admin123', 'kunci_akses' => 'salah'])->assertSessionHas('login_error');
        $this->assertGuest();
        $this->post('/portal-staf', ['nomor_induk' => 'ADM001', 'password' => 'admin123', 'kunci_akses' => 'kunci-rahasia'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_perintah_buat_admin(): void
    {
        $this->artisan('jejak:buat-admin', ['nomor_induk' => 'ADM777', '--nama' => 'Admin Baru', '--password' => 'rahasia123'])->assertExitCode(0);
        $admin = User::where('nomor_induk', 'ADM777')->first();
        $this->assertSame('admin', $admin->role);
        $this->post('/portal-staf', ['nomor_induk' => 'ADM777', 'password' => 'rahasia123'])->assertRedirect(route('admin.dashboard'));

        $this->artisan('jejak:buat-admin', ['nomor_induk' => 'ADM777', '--password' => 'barulagi99'])->assertExitCode(0); // reset password
        $this->assertTrue(\Hash::check('barulagi99', $admin->fresh()->password));

        $this->artisan('jejak:buat-admin', ['nomor_induk' => '2010101', '--password' => 'rahasia123'])->assertExitCode(1); // bukan admin
        $this->artisan('jejak:buat-admin', ['nomor_induk' => 'ADM778', '--password' => 'pendek'])->assertExitCode(1);
        $this->assertNull(User::where('nomor_induk', 'ADM778')->first());
    }

    // ---------- Sign up alumni ----------

    private function dataDaftar(array $ubah = []): array
    {
        return array_merge([
            'nim' => '2099001', 'nama_lengkap' => 'Alumni Baru', 'tahun_lulus' => 2024, 'email' => 'baru@example.com',
            'no_whatsapp' => '0812000111', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ], $ubah);
    }

    public function test_sign_up_alumni_baru(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('Buat akun alumni');
        $this->get('/')->assertSee('Daftar sebagai alumni');

        // peran tidak bisa dipaksa lewat form
        $this->post('/daftar', $this->dataDaftar(['role' => 'admin']))->assertRedirect(route('alumni.beranda'));
        $this->assertAuthenticated();

        $user = User::where('nomor_induk', '2099001')->first();
        $this->assertSame('alumni', $user->role);
        $this->assertTrue(\Hash::check('rahasia123', $user->password));
        $alumni = Alumni::where('nim', '2099001')->first();
        $this->assertSame($user->id, $alumni->user_id);
        $this->assertSame(2024, (int) $alumni->tahun_lulus);
        $this->get('/alumni/beranda')->assertOk();
        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_sign_up_menghubungkan_alumni_yang_sudah_didata(): void
    {
        $data = Alumni::create(['nim' => '2099002', 'nama_alumni' => 'Nama Resmi Prodi', 'tahun_lulus' => 2024]);

        // tahun lulus tidak cocok dengan data prodi
        $this->post('/daftar', $this->dataDaftar(['nim' => '2099002', 'tahun_lulus' => 2020]))->assertSessionHasErrors('tahun_lulus');
        $this->assertNull(User::where('nomor_induk', '2099002')->first());

        $this->post('/daftar', $this->dataDaftar(['nim' => '2099002', 'nama_lengkap' => 'Nama Ketikan Sendiri']))->assertRedirect(route('alumni.beranda'));
        $data->refresh();
        $this->assertNotNull($data->user_id);
        $this->assertSame('Nama Resmi Prodi', $data->nama_alumni); // data induk dari prodi tidak ditimpa
        $this->assertSame(1, Alumni::where('nim', '2099002')->count());
    }

    public function test_sign_up_validasi(): void
    {
        $this->post('/daftar', $this->dataDaftar(['nim' => '2010101']))->assertSessionHasErrors('nim');           // NIM sudah punya akun
        $this->post('/daftar', $this->dataDaftar(['email' => 'admin@example.com']))->assertSessionHasErrors('email'); // email dipakai
        $this->post('/daftar', $this->dataDaftar(['password' => 'pendek', 'password_confirmation' => 'pendek']))->assertSessionHasErrors('password');
        $this->post('/daftar', $this->dataDaftar(['password_confirmation' => 'beda']))->assertSessionHasErrors('password');
        $this->post('/daftar', $this->dataDaftar(['nim' => '20 99;']))->assertSessionHasErrors('nim');
        $this->post('/daftar', $this->dataDaftar(['tahun_lulus' => 1800]))->assertSessionHasErrors('tahun_lulus');
        $this->assertGuest();
        $this->assertNull(User::where('nomor_induk', '2099001')->first());
    }

    public function test_sign_up_kosong_ditolak(): void
    {
        $this->post('/daftar', [])->assertSessionHasErrors(['nim', 'nama_lengkap', 'tahun_lulus', 'email', 'password']);
    }

    public function test_login_dan_sign_up_dibatasi_lajunya(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/portal-staf', ['nomor_induk' => 'ADM001', 'password' => 'salah'])->assertRedirect(route('admin.login'));
        }
        // percobaan ke-6 pada login admin diblokir, walau password benar
        $this->post('/portal-staf', ['nomor_induk' => 'ADM001', 'password' => 'admin123'])->assertStatus(429);
        $this->assertGuest();

        foreach (range(1, 6) as $i) {
            $this->post('/daftar', [])->assertSessionHasErrors('nim');
        }
        $this->post('/daftar', $this->dataDaftar())->assertStatus(429);
        $this->assertNull(User::where('nomor_induk', '2099001')->first());
    }

    public function test_sign_up_hanya_untuk_nim_terdata_jika_diaktifkan(): void
    {
        config(['app.signup_only_registered' => true]);
        $this->get('/daftar')->assertSee('Hanya NIM yang sudah didata');
        $this->post('/daftar', $this->dataDaftar())->assertSessionHasErrors('nim');
        $this->assertNull(User::where('nomor_induk', '2099001')->first());

        Alumni::create(['nim' => '2099001', 'nama_alumni' => 'Terdata', 'tahun_lulus' => 2024]);
        $this->post('/daftar', $this->dataDaftar())->assertRedirect(route('alumni.beranda'));
    }
}
