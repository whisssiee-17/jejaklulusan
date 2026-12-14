<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_induk', 30)->unique();          // NIM (alumni) atau NIP/ID staf
            $t->string('nama_lengkap', 150);
            $t->string('email', 150)->nullable()->unique();
            $t->string('no_whatsapp', 25)->nullable();
            $t->string('password');
            $t->enum('role', ['admin', 'alumni', 'dosen']);
            $t->enum('jenis_dosen', ['biasa', 'kaprodi'])->nullable();
            $t->string('foto_profil')->nullable();
            $t->boolean('is_active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('alumni', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $t->string('nim', 20)->unique();
            $t->string('nama_alumni', 150);
            $t->unsignedSmallInteger('tahun_lulus');
            $t->string('email', 150)->nullable();
            $t->string('no_whatsapp', 25)->nullable();
            $t->enum('status_saat_ini', ['bekerja', 'wirausaha','mencari_kerja'])->default('mencari_kerja');
            $t->timestamps();
        });

        Schema::create('periode_survei', function (Blueprint $t) {
            $t->id();
            $t->string('nama_periode', 100);
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai');
            $t->boolean('is_aktif')->default(false);
            $t->timestamps();
        });

        Schema::create('pertanyaan_survei', function (Blueprint $t) {
            $t->id();
            $t->foreignId('periode_id')->constrained('periode_survei')->cascadeOnDelete();
            $t->string('teks_pertanyaan');
            $t->enum('jenis_jawaban', ['teks', 'skala', 'pilihan']);
            $t->string('opsi')->nullable();                    // untuk jenis "pilihan", dipisah koma
            $t->unsignedSmallInteger('urutan')->default(1);
            $t->timestamps();
        });

        Schema::create('jawaban_survei', function (Blueprint $t) {
            $t->id();
            $t->foreignId('alumni_id')->constrained('alumni')->cascadeOnDelete();
            $t->foreignId('pertanyaan_id')->constrained('pertanyaan_survei')->cascadeOnDelete();
            $t->text('isi_jawaban');
            $t->timestamps();
            $t->unique(['alumni_id', 'pertanyaan_id']);        // satu jawaban per pertanyaan
        });

        Schema::create('pekerjaan_alumni', function (Blueprint $t) {
            $t->id();
            $t->foreignId('alumni_id')->constrained('alumni')->cascadeOnDelete();
            $t->string('perusahaan', 120);
            $t->string('jabatan', 100);
            $t->date('tanggal_mulai')->nullable();
            $t->unsignedSmallInteger('waktu_tunggu_bulan')->nullable();
            $t->enum('kesesuaian', ['sesuai', 'sebagian', 'tidak_sesuai'])->default('sesuai');
            $t->timestamps();
        });

        Schema::create('lowongan_kerja', function (Blueprint $t) {
            $t->id();
            $t->string('judul', 150);
            $t->string('perusahaan', 120);
            $t->text('deskripsi')->nullable();
            $t->date('batas_pendaftaran');
            $t->string('tautan')->nullable();
            $t->timestamps();
        });

        Schema::create('pengingat_survei', function (Blueprint $t) {
            $t->id();
            $t->foreignId('periode_id')->constrained('periode_survei')->cascadeOnDelete();
            $t->foreignId('alumni_id')->constrained('alumni')->cascadeOnDelete();
            $t->text('pesan');
            $t->enum('status', ['antre', 'terkirim', 'gagal'])->default('antre');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pengingat_survei', 'lowongan_kerja', 'pekerjaan_alumni', 'jawaban_survei', 'pertanyaan_survei', 'periode_survei', 'alumni', 'users'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
