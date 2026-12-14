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

## Akun demo

Data contoh dibuat oleh `php artisan migrate --seed`.

| Peran | Cara masuk | Username | Password |
|---|---|---|---|
| Admin | `/portal-staf` (alamat rahasia) | `ADM001` | sesuai `ADMIN_PASSWORD` di `.env` |
| Kaprodi | `/login` | `KPR001` | `kaprodi123` |
| Alumni | `/login` | `2010101` sampai `2010118` | sama dengan NIM |

Akun demo hanya untuk percobaan. Sebelum dipakai sungguhan, ganti password semua akun, ganti `ADMIN_LOGIN_PATH`, dan set `DEMO_LOGIN=false` di `.env`.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

Simple, fast routing engine.
Powerful dependency injection container.
Multiple back-ends for session and cache storage.
Expressive, intuitive database ORM.
Database agnostic schema migrations.
Robust background job processing.
Real-time event broadcasting.

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough documentation and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the Laravel Bootcamp, where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, Laracasts can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel Partners program.

## Premium Partners
Vehikl
Tighten Co.
WebReinvent
Kirschbaum Development Group
64 Robots
Curotec
Cyber-Duck
DevSquad
Jump24
Redberry
Active Logic
byte5
OP.GG

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the Laravel documentation.

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the Code of Conduct.

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via taylor@laravel.com. All security vulnerabilities will be promptly addressed.

## License

Laravel merupakan perangkat lunak open-source yang menggunakan lisensi MIT. Lisensi project JejakLulusan mengikuti berkas `LICENSE` apabila tersedia di repositori.
