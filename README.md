# JejakLulusan

Sistem informasi tracer study berbasis web untuk Tugas Besar Pemrograman Internet (PILKOM, UPI).
Dibangun dengan Laravel 10, MySQL, dan Blade. Struktur dan desain antarmukanya mengikuti proyek referensi
"Sistem Monitoring Bimbingan Skripsi" (sidebar per peran, design system yang sama), dengan domain yang sesuai proposal.

## Peran dan halaman

| Peran | Halaman |
|---|---|
| Guest | Beranda (statistik ringkas lulusan), daftar lowongan, login, **daftar (sign up alumni)** |
| Admin (staf prodi) | **Login khusus lewat alamat rahasia** (lihat bagian Akses admin). Ringkasan, kelola 8 jenis data, impor alumni dari Excel, kirim pengingat |
| Alumni | Beranda + progres, kuesioner, riwayat pekerjaan, edit profil |
| Kaprodi | Overview (grafik dan rekap), laporan alumni + unduh Excel/CSV |

Fungsi CRUD: admin mengelola 8 jenis data x 4 operasi = 32 fungsi (akun, alumni, periode, pertanyaan, jawaban,
pekerjaan, lowongan, riwayat pengingat) lewat satu mesin generik (`DataController` + `App\Support\MasterEntities`).
Alumni punya CRUD pekerjaan milik sendiri (4 fungsi lagi).

## Cara menjalankan (XAMPP / Windows)

Syarat: PHP 8.1+ (ekstensi gd, zip, mbstring, xml, pdo_mysql aktif), Composer, MySQL.

1. Ekstrak proyek, buka terminal di folder proyek.
2. `composer install`
3. Salin `.env.example` menjadi `.env`, lalu `php artisan key:generate`. Cek `DB_*` di `.env`.
4. Buat database kosong `jejaklulusan` di phpMyAdmin, lalu pilih salah satu:
   - `php artisan migrate --seed`, atau
   - impor `database/sql/jejaklulusan.sql` lewat phpMyAdmin (sudah berisi data contoh).
5. `php artisan storage:link` (agar foto profil tampil).
6. `php artisan serve`, buka http://localhost:8000

Aset (CSS/JS) sudah dibangun di `public/build`. Kalau ingin mengubah tampilan: `npm install`, lalu `npm run dev` atau `npm run build`.

## Sign up alumni

- Alumni mendaftar sendiri di `/daftar` (NIM, nama, tahun lulus, email, password min. 8 karakter). Peran akun **selalu alumni**.
- Jika NIM sudah didata admin (input manual atau impor Excel), akun otomatis **dihubungkan** ke data tersebut. Tahun lulus harus cocok
  dengan data prodi sebagai verifikasi sederhana, dan data induk dari prodi tidak ditimpa.
- Jika NIM belum ada, data alumni dibuat baru. Untuk membatasi pendaftaran hanya bagi NIM yang sudah didata admin,
  set `SIGNUP_ONLY_REGISTERED=true` di `.env`.
- Kaprodi dan admin tidak bisa mendaftar sendiri. Akunnya dibuat admin (menu Akun) atau lewat perintah artisan.

## Akses admin (login khusus)

Admin **tidak bisa** masuk lewat `/login` dan tidak ada tombol admin di halaman publik.

| Cara | Keterangan |
|---|---|
| Alamat rahasia | Halaman login admin hanya di `http://localhost:8000/<ADMIN_LOGIN_PATH>` (bawaan `portal-staf`). Ubah `ADMIN_LOGIN_PATH` di `.env` dengan teks yang sulit ditebak. Alamat lain seperti `/admin/login` menghasilkan 404. |
| Kunci akses (opsional) | Isi `ADMIN_ACCESS_KEY` di `.env`; form admin lalu meminta kunci ini selain username dan password. |
| Pembatas percobaan | Maksimal 5 percobaan login admin per menit per IP (login biasa 8, daftar 6). |
| Buat / reset admin | `php artisan jejak:buat-admin ADM002 --nama="Nama Staf"` (password ditanya tanpa tampil di layar). Memakai username admin yang sudah ada = reset password. |

Setelah mengganti `ADMIN_LOGIN_PATH`, jalankan `php artisan route:clear` bila rute pernah di-cache.

## Akun demo

| Peran | Cara masuk | NIM / NIP | Password |
|---|---|---|---|
| Admin | `/portal-staf` (alamat rahasia) | ADM001 | admin123 |
| Kaprodi | `/login` | KPR001 | kaprodi123 |
| Alumni | `/login` | 2010101 sampai 2010118 | sama dengan NIM |

Tombol "Masuk cepat" di `/login` (alumni dan kaprodi saja, tanpa admin) hanya muncul selama `DEMO_LOGIN=true` di `.env`.
Sebelum dipakai sungguhan: matikan `DEMO_LOGIN`, ganti `ADMIN_LOGIN_PATH`, buat admin baru dengan `jejak:buat-admin`,
lalu hapus atau ganti password akun demo (ADM001, KPR001, dan alumni demo).
Catatan: `database/sql/jejaklulusan.sql` berisi akun admin ADM001/admin123, jadi ganti password-nya setelah impor.

## Tampilan

Tema gelap adalah bawaan, dengan palet mengikuti referensi dashboard "Fundcy": latar hampir hitam `#0A0A0D`, kartu `#101014`,
garis `#25262E`, aksen biru `#3D6BFF`, hijau `#22C55E`, dan item menu aktif bergradasi biru-abu. Tombol bulan/matahari di pojok
atas mengganti ke tema terang. Variabel warna ada di bagian `[data-theme="dark"]` pada `resources/css/app.css`.
Setelah mengubah CSS/JS jalankan `npm run build` (atau `npm run dev`).

## Fitur pendukung

- **Impor alumni dari Excel/CSV** (admin, halaman Data Alumni). Template bisa diunduh di halaman itu;
  contoh file ada di `database/dummy/alumni_dummy.csv`. Tiap alumni baru otomatis dibuatkan akun (username dan password awal = NIM).
- **Pengingat otomatis**: berjalan terjadwal setiap Senin 08.00 lewat `php artisan jejak:kirim-pengingat --jeda=7` (alumni yang sudah diingatkan dalam 7 hari terakhir dan periode yang sudah lewat tanggal selesai dilewati). Jalankan scheduler dengan `php artisan schedule:work` (lokal) atau cron `* * * * * php artisan schedule:run` (server). Admin juga bisa mengirim manual lewat menu Kirim Pengingat, ke alumni yang belum mengisi periode aktif. Pesan tampil di lonceng
  notifikasi alumni dan dicatat di riwayat pengingat.
- **API eksternal (opsional)**: isi `FONNTE_TOKEN` di `.env` agar pengingat dikirim lewat WhatsApp (layanan Fonnte).
  Tanpa token, pengingat hanya dicatat dengan status "antre". Integrasi ini belum diuji ke server Fonnte sungguhan;
  cek dokumentasi Fonnte terbaru sebelum demo.
- **Laporan Kaprodi** bisa difilter (tahun lulus, status, pencarian) dan diunduh sebagai Excel atau CSV.

## Pengujian

`php artisan test` menjalankan 27 test fitur (login per peran, akses admin khusus, sign up, pembatas laju, pembatasan akses, CRUD,
validasi, impor, pengingat, kuesioner, kepemilikan data pekerjaan, laporan). Test memakai database `jejaklulusan_test`
(buat dulu database kosongnya; isinya di-reset otomatis).

## ERD

```mermaid
erDiagram
  users ||--o| alumni : "punya akun"
  alumni ||--o{ pekerjaan_alumni : "memiliki"
  alumni ||--o{ jawaban_survei : "mengisi"
  alumni ||--o{ pengingat_survei : "menerima"
  periode_survei ||--o{ pertanyaan_survei : "berisi"
  periode_survei ||--o{ pengingat_survei : "untuk"
  pertanyaan_survei ||--o{ jawaban_survei : "dijawab"
  users { bigint id PK
    string nomor_induk UK
    string nama_lengkap
    string email UK
    string password
    enum role "admin|alumni|kaprodi"
    bool is_active }
  alumni { bigint id PK
    bigint user_id FK
    string nim UK
    string nama_alumni
    int tahun_lulus
    string email
    string no_whatsapp
    enum status_saat_ini }
  periode_survei { bigint id PK
    string nama_periode
    date tanggal_mulai
    date tanggal_selesai
    bool is_aktif }
  pertanyaan_survei { bigint id PK
    bigint periode_id FK
    string teks_pertanyaan
    enum jenis_jawaban "teks|skala|pilihan"
    string opsi
    int urutan }
  jawaban_survei { bigint id PK
    bigint alumni_id FK
    bigint pertanyaan_id FK
    text isi_jawaban }
  pekerjaan_alumni { bigint id PK
    bigint alumni_id FK
    string perusahaan
    string jabatan
    date tanggal_mulai
    int waktu_tunggu_bulan
    enum kesesuaian }
  lowongan_kerja { bigint id PK
    string judul
    string perusahaan
    date batas_pendaftaran
    string tautan }
  pengingat_survei { bigint id PK
    bigint periode_id FK
    bigint alumni_id FK
    text pesan
    enum status "antre|terkirim|gagal" }
```

Catatan: `jawaban_survei` punya batas unik (alumni_id, pertanyaan_id), jadi satu alumni hanya punya satu jawaban per pertanyaan.
`lowongan_kerja` berdiri sendiri, dikelola admin dan dibaca semua peran.

## Struktur kode

- `app/Http/Controllers`: Auth, Home (guest), Profile, Admin, Data (CRUD generik), Alumni, Kaprodi
- `app/Support`: `MasterEntities` (definisi 8 jenis data), `Statistik` (rekap)
- `app/Services/FonnteService.php`: integrasi WhatsApp; `app/Imports`, `app/Exports`: Excel
- `resources/views`: `layouts` (app dan guest), `admin`, `alumni`, `kaprodi`, `auth`, `profile`, `lowongan`
- `database/migrations`, `database/seeders`, `database/sql`, `database/dummy`
