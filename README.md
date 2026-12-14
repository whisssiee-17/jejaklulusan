<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

# JejakLulusan

## Tentang Project

JejakLulusan adalah sistem tracer study berbasis web untuk mengumpulkan dan memantau kabar alumni program studi, mulai dari pekerjaan pertama sampai penilaian mereka terhadap kurikulum. Sistem dibangun dengan Laravel 10, MySQL, dan Blade.

## Latar Belakang

Saat ini pendataan alumni dan pengumpulan masukan kurikulum umumnya masih dilakukan secara manual, sehingga data tersebar, sulit direkap, dan banyak alumni yang tidak terjangkau.

Sistem ini membantu dengan memusatkan data alumni dan jawaban kuesioner di satu tempat, mengingatkan alumni yang belum mengisi survei, serta menyajikan rekap dan laporan yang bisa dipakai prodi untuk evaluasi kurikulum.

## Identitas Pembuat

- Nama: Muhammad Hasyim Hibban
- NIM: 2505617
- Jurusan: Pendidikan Ilmu Komputer
- Kelas: Pilkom-3C

## Fitur

| Peran | Fitur |
|---|---|
| Guest | Beranda dengan statistik ringkas lulusan, daftar lowongan kerja, login, dan daftar akun alumni |
| Alumni | Beranda dan progres pengisian, kuesioner (jawaban bisa diubah selama periode berjalan), riwayat pekerjaan, edit profil (tersedia juga Mode Tamu baca-saja) |
| Admin (staf prodi) | Kelola 8 jenis data (akun, alumni, periode, pertanyaan, jawaban, pekerjaan, lowongan, riwayat pengingat), impor alumni dari Excel/CSV, kirim pengingat |
| Dosen | Overview berisi grafik dan rekap lulusan, serta laporan alumni (baca saja) yang bisa difilter dan diekspor ke Excel/CSV |
| Kaprodi | Seluruh fitur Dosen, ditambah hak untuk mengubah dan menghapus data laporan alumni |

Fitur pendukung:

- **Pengingat otomatis** setiap Senin 08.00 untuk alumni yang belum mengisi survei periode aktif. Pesan tampil di notifikasi alumni, dan bisa dikirim lewat WhatsApp (Fonnte) bila `FONNTE_TOKEN` diisi.
- **Login admin khusus** lewat alamat rahasia (`ADMIN_LOGIN_PATH` di `.env`), tidak lewat `/login`.
- **Pembatas percobaan login** untuk mencegah tebakan password.

## How to run

Syarat: PHP 8.1+ (ekstensi `gd`, `zip`, `mbstring`, `xml`, `pdo_mysql` aktif), Composer, Node.js, dan MySQL.

Buat dulu database kosong bernama `jejaklulusan` di phpMyAdmin, lalu di terminal:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Buka http://localhost:8000.

Catatan:

- Sesuaikan setelan `DB_*` di file `.env` sebelum menjalankan `migrate`.
- `npm install` dan `npm run build` diperlukan karena hasil build CSS/JS (`public/build`) tidak ikut di repositori.
- Untuk menjalankan pengingat terjadwal secara lokal: `php artisan schedule:work`.

## Akun demo

Data contoh dibuat oleh `php artisan migrate --seed`.

| Peran | Cara masuk | Username | Password |
|---|---|---|---|
| Admin | `/portal-staf` (alamat rahasia) | `ADM001` | sesuai `ADMIN_PASSWORD` di `.env` |
| Kaprodi | `/login` | `KPR001` | `kaprodi123` |
| Dosen | `/login` | `DSN001` sampai `DSN009` | `dosen123` |
| Alumni | `/login` | `2010101` sampai `2010118` | sama dengan NIM |

Akun demo hanya untuk percobaan. Sebelum dipakai sungguhan, ganti password semua akun, ganti `ADMIN_LOGIN_PATH`, dan set `DEMO_LOGIN=false` di `.env`.

## License

Laravel merupakan perangkat lunak open-source yang menggunakan lisensi MIT. Lisensi project JejakLulusan mengikuti berkas `LICENSE` apabila tersedia di repositori.
