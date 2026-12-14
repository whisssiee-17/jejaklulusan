/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `jejaklulusan` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `jejaklulusan`;
DROP TABLE IF EXISTS `alumni`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `nim` varchar(20) NOT NULL,
  `nama_alumni` varchar(150) NOT NULL,
  `tahun_lulus` smallint(5) unsigned NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `no_whatsapp` varchar(25) DEFAULT NULL,
  `status_saat_ini` enum('bekerja','wirausaha','mencari_kerja') NOT NULL DEFAULT 'mencari_kerja',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `alumni_nim_unique` (`nim`),
  UNIQUE KEY `alumni_user_id_unique` (`user_id`),
  CONSTRAINT `alumni_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `alumni` WRITE;
/*!40000 ALTER TABLE `alumni` DISABLE KEYS */;
INSERT INTO `alumni` VALUES
(1,3,'2010101','Rizky Pratama',2023,'rizky@example.com','081200000001','bekerja','2026-12-13 22:43:22','2026-12-13 22:43:22'),
(2,4,'2010102','Siti Nurhaliza',2023,'siti@example.com','081200000002','bekerja','2026-12-13 22:43:22','2026-12-13 22:43:22'),
(3,5,'2010103','Dimas Anggara',2024,'dimas@example.com','081200000003','mencari_kerja','2026-12-13 22:43:22','2026-12-13 22:43:22'),
(4,6,'2010104','Putri Maharani',2022,'putri@example.com','081200000004','bekerja','2026-12-13 22:43:22','2026-12-13 22:43:22'),
(5,7,'2010105','Fajar Nugraha',2022,'fajar@example.com','081200000005','wirausaha','2026-12-13 22:43:23','2026-12-13 22:43:23'),
(6,8,'2010106','Anisa Rahma',2024,'anisa@example.com','081200000006','mencari_kerja','2026-12-13 22:43:23','2026-12-13 22:43:23'),
(7,9,'2010107','Bayu Setiawan',2024,'bayu@example.com','081200000007','bekerja','2026-12-13 22:43:23','2026-12-13 22:43:23'),
(8,10,'2010108','Dewi Lestari',2025,'dewi@example.com','081200000008','mencari_kerja','2026-12-13 22:43:24','2026-12-13 22:43:24'),
(9,11,'2010109','Ilham Maulana',2025,'ilham@example.com','081200000009','bekerja','2026-12-13 22:43:24','2026-12-13 22:43:24'),
(10,12,'2010110','Nabila Azzahra',2023,'nabila@example.com','081200000010','bekerja','2026-12-13 22:43:24','2026-12-13 22:43:24'),
(11,13,'2010111','Rama Wijaya',2022,'rama@example.com','081200000011','bekerja','2026-12-13 22:43:24','2026-12-13 22:43:24'),
(12,14,'2010112','Salsabila Putri',2025,'salsabila@example.com','081200000012','mencari_kerja','2026-12-13 22:43:25','2026-12-13 22:43:25'),
(13,15,'2010113','Galih Prakoso',2021,'galih@example.com','081200000013','bekerja','2026-12-13 22:43:25','2026-12-13 22:43:25'),
(14,16,'2010114','Maya Kusuma',2021,'maya@example.com','081200000014','wirausaha','2026-12-13 22:43:25','2026-12-13 22:43:25'),
(15,17,'2010115','Yoga Permana',2021,'yoga@example.com','081200000015','bekerja','2026-12-13 22:43:25','2026-12-13 22:43:25'),
(16,18,'2010116','Intan Permata',2024,'intan@example.com','081200000016','bekerja','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(17,19,'2010117','Reza Firmansyah',2023,'reza@example.com','081200000017','mencari_kerja','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(18,20,'2010118','Citra Ayu',2022,'citra@example.com','081200000018','bekerja','2026-12-13 22:43:26','2026-12-13 22:43:26');
/*!40000 ALTER TABLE `alumni` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jawaban_survei`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jawaban_survei` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `alumni_id` bigint(20) unsigned NOT NULL,
  `pertanyaan_id` bigint(20) unsigned NOT NULL,
  `isi_jawaban` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jawaban_survei_alumni_id_pertanyaan_id_unique` (`alumni_id`,`pertanyaan_id`),
  KEY `jawaban_survei_pertanyaan_id_foreign` (`pertanyaan_id`),
  CONSTRAINT `jawaban_survei_alumni_id_foreign` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE,
  CONSTRAINT `jawaban_survei_pertanyaan_id_foreign` FOREIGN KEY (`pertanyaan_id`) REFERENCES `pertanyaan_survei` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jawaban_survei` WRITE;
/*!40000 ALTER TABLE `jawaban_survei` DISABLE KEYS */;
INSERT INTO `jawaban_survei` VALUES
(1,1,1,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(2,1,2,'Pemrograman dan analisis kebutuhan','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(3,2,1,'5','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(4,2,2,'Pemrograman dan analisis kebutuhan','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(5,4,1,'3','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(6,4,2,'Pemrograman dan analisis kebutuhan','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(7,5,1,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(8,5,2,'Pemrograman dan analisis kebutuhan','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(9,7,1,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(10,7,2,'Pemrograman dan analisis kebutuhan','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(11,10,1,'5','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(12,10,2,'Pemrograman dan analisis kebutuhan','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(13,11,1,'3','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(14,11,2,'Pemrograman dan analisis kebutuhan','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(15,13,1,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(16,13,2,'Pemrograman dan analisis kebutuhan','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(17,1,3,'Lowongan kampus','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(18,1,4,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(19,1,5,'5','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(20,2,3,'Jejaring alumni','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(21,2,4,'5','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(22,2,5,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(23,4,3,'Portal kerja','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(24,4,4,'3','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(25,4,5,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(26,7,3,'Lowongan kampus','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(27,7,4,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(28,7,5,'4','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(29,10,3,'Jejaring alumni','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(30,10,4,'5','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(31,10,5,'5','2026-12-13 22:43:26','2026-12-13 22:43:26');
/*!40000 ALTER TABLE `jawaban_survei` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `lowongan_kerja`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `lowongan_kerja` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(150) NOT NULL,
  `perusahaan` varchar(120) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `batas_pendaftaran` date NOT NULL,
  `tautan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `lowongan_kerja` WRITE;
/*!40000 ALTER TABLE `lowongan_kerja` DISABLE KEYS */;
INSERT INTO `lowongan_kerja` VALUES
(1,'Junior Web Developer','PT Teknologi Nusantara','Membangun aplikasi web internal memakai PHP dan JavaScript.','2027-02-15','https://example.com/lowongan/1','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(2,'Guru Informatika SMK','Yayasan Pendidikan Mandiri','Mengajar pemrograman dasar dan basis data untuk kelas X dan XI.','2027-01-31','https://example.com/lowongan/2','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(3,'Data Analyst Trainee','PT Data Cerdas','Program pelatihan analis data selama enam bulan.','2027-03-10','https://example.com/lowongan/3','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(4,'Asisten Laboratorium Komputer','Universitas Mitra','Mendampingi praktikum dan merawat laboratorium.','2026-11-20',NULL,'2026-12-13 22:43:26','2026-12-13 22:43:26');
/*!40000 ALTER TABLE `lowongan_kerja` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pekerjaan_alumni`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pekerjaan_alumni` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `alumni_id` bigint(20) unsigned NOT NULL,
  `perusahaan` varchar(120) NOT NULL,
  `jabatan` varchar(100) NOT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `waktu_tunggu_bulan` smallint(5) unsigned DEFAULT NULL,
  `kesesuaian` enum('sesuai','sebagian','tidak_sesuai') NOT NULL DEFAULT 'sesuai',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pekerjaan_alumni_alumni_id_foreign` (`alumni_id`),
  CONSTRAINT `pekerjaan_alumni_alumni_id_foreign` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pekerjaan_alumni` WRITE;
/*!40000 ALTER TABLE `pekerjaan_alumni` DISABLE KEYS */;
INSERT INTO `pekerjaan_alumni` VALUES
(1,1,'PT Teknologi Nusantara','Web Developer','2023-09-01',2,'sesuai','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(2,2,'SMK Negeri 3 Bandung','Guru Informatika','2023-08-01',1,'sesuai','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(3,4,'PT Data Cerdas','Data Analyst','2022-10-01',3,'sebagian','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(4,7,'Startup Edukasi Kita','Frontend Engineer','2024-10-01',4,'sesuai','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(5,9,'Bank Mitra Sejahtera','Staf Operasional','2025-11-01',5,'tidak_sesuai','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(6,10,'SMA Negeri 1 Cimahi','Guru Informatika','2023-09-01',2,'sesuai','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(7,11,'CV Solusi Digital','QA Tester','2022-12-01',6,'sebagian','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(8,13,'PT Kreasi Aplikasi','Backend Developer','2021-11-01',3,'sesuai','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(9,15,'Dinas Pendidikan Kota','Staf IT','2022-02-01',8,'sebagian','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(10,16,'PT Media Belajar','Instructional Designer','2024-09-01',3,'sesuai','2026-12-13 22:43:26','2026-12-13 22:43:26'),
(11,18,'PT Logistik Prima','IT Support','2022-09-01',4,'tidak_sesuai','2026-12-13 22:43:26','2026-12-13 22:43:26');
/*!40000 ALTER TABLE `pekerjaan_alumni` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pengingat_survei`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengingat_survei` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `periode_id` bigint(20) unsigned NOT NULL,
  `alumni_id` bigint(20) unsigned NOT NULL,
  `pesan` text NOT NULL,
  `status` enum('antre','terkirim','gagal') NOT NULL DEFAULT 'antre',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pengingat_survei_periode_id_foreign` (`periode_id`),
  KEY `pengingat_survei_alumni_id_foreign` (`alumni_id`),
  CONSTRAINT `pengingat_survei_alumni_id_foreign` FOREIGN KEY (`alumni_id`) REFERENCES `alumni` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pengingat_survei_periode_id_foreign` FOREIGN KEY (`periode_id`) REFERENCES `periode_survei` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pengingat_survei` WRITE;
/*!40000 ALTER TABLE `pengingat_survei` DISABLE KEYS */;
INSERT INTO `pengingat_survei` VALUES
(1,2,3,'Halo Dimas Anggara, program studi mengajak Anda mengisi Tracer Study 2026.','antre','2026-12-13 22:43:26','2026-12-13 22:43:26');
/*!40000 ALTER TABLE `pengingat_survei` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `periode_survei`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `periode_survei` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nama_periode` varchar(100) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `periode_survei` WRITE;
/*!40000 ALTER TABLE `periode_survei` DISABLE KEYS */;
INSERT INTO `periode_survei` VALUES
(1,'Tracer Study 2025','2025-09-01','2025-12-31',0,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(2,'Tracer Study 2026','2026-10-01','2027-01-31',1,'2026-12-13 22:43:26','2026-12-13 22:43:26');
/*!40000 ALTER TABLE `periode_survei` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pertanyaan_survei`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pertanyaan_survei` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `periode_id` bigint(20) unsigned NOT NULL,
  `teks_pertanyaan` varchar(255) NOT NULL,
  `jenis_jawaban` enum('teks','skala','pilihan') NOT NULL,
  `opsi` varchar(255) DEFAULT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pertanyaan_survei_periode_id_foreign` (`periode_id`),
  CONSTRAINT `pertanyaan_survei_periode_id_foreign` FOREIGN KEY (`periode_id`) REFERENCES `periode_survei` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pertanyaan_survei` WRITE;
/*!40000 ALTER TABLE `pertanyaan_survei` DISABLE KEYS */;
INSERT INTO `pertanyaan_survei` VALUES
(1,1,'Seberapa relevan kurikulum prodi dengan pekerjaan Anda?','skala',NULL,1,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(2,1,'Kompetensi apa yang paling terpakai di pekerjaan Anda?','teks',NULL,2,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(3,2,'Bagaimana Anda mendapatkan pekerjaan pertama?','pilihan','Lowongan kampus,Jejaring alumni,Portal kerja,Lainnya',1,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(4,2,'Seberapa relevan kurikulum prodi dengan pekerjaan Anda?','skala',NULL,2,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(5,2,'Seberapa puas Anda dengan mata kuliah pemrograman?','skala',NULL,3,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(6,2,'Kompetensi apa yang paling terpakai di pekerjaan Anda?','teks',NULL,4,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(7,2,'Saran Anda untuk pengembangan kurikulum','teks',NULL,5,'2026-12-13 22:43:26','2026-12-13 22:43:26');
/*!40000 ALTER TABLE `pertanyaan_survei` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor_induk` varchar(30) NOT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `no_whatsapp` varchar(25) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','alumni','dosen') NOT NULL,
  `jenis_dosen` enum('biasa','kaprodi') DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_nomor_induk_unique` (`nomor_induk`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'ADM001','Staf Program Studi','admin@example.com',NULL,'$2y$12$3RsBNmIhoHU.l5uwnzSceO.UfpoSgDJ6YgTZqqnyK/Uq7H0pGJIhK','admin',NULL,NULL,1,NULL,'2026-12-13 22:43:21','2026-12-13 22:43:21'),
(2,'KPR001','Ketua Program Studi','kaprodi@example.com',NULL,'$2y$12$qKDHBPv.gEYXko3EoYidY.odlkqnf2dDE6hPpnW03dfYDLtAQTeTa','dosen','kaprodi',NULL,1,NULL,'2026-12-13 22:43:21','2026-12-13 22:43:21'),
(3,'2010101','Rizky Pratama',NULL,NULL,'$2y$12$If1dKgrv.ccoX0rVyY/k6.X2.vP82s9304hGN3NGu8JK75z0PgSp.','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:22','2026-12-13 22:43:22'),
(4,'2010102','Siti Nurhaliza',NULL,NULL,'$2y$12$T6I5BadhnsYQwyMCm2YWResQ/TiUssSwOS/Q6/iN3RPaZ3sHDbSJe','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:22','2026-12-13 22:43:22'),
(5,'2010103','Dimas Anggara',NULL,NULL,'$2y$12$F7diTDMdVTbm84SnaKdPA.ww9oN0KcvdgLz9ZkskKOzB.tdv1yewO','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:22','2026-12-13 22:43:22'),
(6,'2010104','Putri Maharani',NULL,NULL,'$2y$12$Dq0idda9XVX1gyuZXLYmk.zpI6EdX75sBXyezFh1aA5.gVRTFjce6','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:22','2026-12-13 22:43:22'),
(7,'2010105','Fajar Nugraha',NULL,NULL,'$2y$12$XRHxXH0z9mM.XDHGhPAaXOyOXEaqVTBrnUiZiAptZiWmYGSp3o3KO','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:23','2026-12-13 22:43:23'),
(8,'2010106','Anisa Rahma',NULL,NULL,'$2y$12$nb5Dc/jRhpkI70xKYdig5.tbowTmuAZtSs9lh4F1WYHYUzGl6OFye','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:23','2026-12-13 22:43:23'),
(9,'2010107','Bayu Setiawan',NULL,NULL,'$2y$12$4W2MBtL6YSpn2isGnnjdCOBi140.I5iyBanJvi/UtARQUJNAM9YPy','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:23','2026-12-13 22:43:23'),
(10,'2010108','Dewi Lestari',NULL,NULL,'$2y$12$jG7Iv2DL56KvlUeYH.Qo1.nHYIBRGjQofzHTqwieAefhUwwZmPAbm','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:24','2026-12-13 22:43:24'),
(11,'2010109','Ilham Maulana',NULL,NULL,'$2y$12$Ps1/6fT0Wx.6J88TwoljFu4qvYshKGfL3MUli.nwx7.cGXaxfYFRq','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:24','2026-12-13 22:43:24'),
(12,'2010110','Nabila Azzahra',NULL,NULL,'$2y$12$Q85QcJ4cjymyoYlvkW.r0enYN8qLwz431cTsavc8Pt2MRuNGEs9vW','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:24','2026-12-13 22:43:24'),
(13,'2010111','Rama Wijaya',NULL,NULL,'$2y$12$UieB9NUxf9jrL/yfCMkYBubYSesxRJF61tOTKcinZTT5OA20f299a','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:24','2026-12-13 22:43:24'),
(14,'2010112','Salsabila Putri',NULL,NULL,'$2y$12$eQwSS7e8OlGFbk34lSMmv.ufMUUcCZGKn3ebv/KOfLWWQ/mBx0IRO','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:25','2026-12-13 22:43:25'),
(15,'2010113','Galih Prakoso',NULL,NULL,'$2y$12$f84LBp5zzpp4MYWAJrXiWOJixZrfZmjXZarygvR7aHukLlt/Ytgn.','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:25','2026-12-13 22:43:25'),
(16,'2010114','Maya Kusuma',NULL,NULL,'$2y$12$R9Ot5ivKci1fMwtHZYrqQOrYpUlwhPYDYYym7QhkuVXwkFgrlLGFq','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:25','2026-12-13 22:43:25'),
(17,'2010115','Yoga Permana',NULL,NULL,'$2y$12$ZVv6tbPIdDA5gXn53n1C2ONtTyBPDoonntnt0cMBs7NGe0PeqNc4O','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:25','2026-12-13 22:43:25'),
(18,'2010116','Intan Permata',NULL,NULL,'$2y$12$fUCH91eTaZJOFSA3xATEyuq/5uyQ/LosawGl4lzZ4XxX1rL9bwJT6','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(19,'2010117','Reza Firmansyah',NULL,NULL,'$2y$12$oMut5RVIAoCl6pSGlpap7e3DuLptUK1a4353HHbXdMJm53xJJ6iey','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(20,'2010118','Citra Ayu',NULL,NULL,'$2y$12$iuGKImoe8Gg7w.hmE0hUzefR9Yn7eVwmbZevJk20Zm72GZZ2/9zPi','alumni',NULL,NULL,1,NULL,'2026-12-13 22:43:26','2026-12-13 22:43:26'),
(21,'DSN001','Dosen Program Studi','dosen@example.com',NULL,'$2y$12$WkQOnGVZutSbo.SbJh6lNOK4.gheBSdGnxLfbR4GXIgQ1xLffmb/W','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00'),
(22,'DSN002','Dr. Andi Setiawan, S.Kom., M.Kom.','andi.setiawan@example.com',NULL,'$2y$12$K4VU5sl.x4b.2tqN54ZWk.POPCYdUgNkMrnAir/JQ8wmrSsfF20LK','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00'),
(23,'DSN003','Siti Rahmawati, S.T., M.T.','siti.rahmawati@example.com',NULL,'$2y$12$K4VU5sl.x4b.2tqN54ZWk.POPCYdUgNkMrnAir/JQ8wmrSsfF20LK','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00'),
(24,'DSN004','Budi Santoso, S.Kom., M.T.','budi.santoso@example.com',NULL,'$2y$12$K4VU5sl.x4b.2tqN54ZWk.POPCYdUgNkMrnAir/JQ8wmrSsfF20LK','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00'),
(25,'DSN005','Dewi Anggraini, S.Kom., M.Kom.','dewi.anggraini@example.com',NULL,'$2y$12$K4VU5sl.x4b.2tqN54ZWk.POPCYdUgNkMrnAir/JQ8wmrSsfF20LK','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00'),
(26,'DSN006','Rizal Firmansyah, S.T., M.Kom.','rizal.firmansyah@example.com',NULL,'$2y$12$K4VU5sl.x4b.2tqN54ZWk.POPCYdUgNkMrnAir/JQ8wmrSsfF20LK','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00'),
(27,'DSN007','Maya Puspitasari, S.Kom., M.T.','maya.puspitasari@example.com',NULL,'$2y$12$K4VU5sl.x4b.2tqN54ZWk.POPCYdUgNkMrnAir/JQ8wmrSsfF20LK','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00'),
(28,'DSN008','Fajar Nugroho, S.Kom., M.Kom.','fajar.nugroho@example.com',NULL,'$2y$12$K4VU5sl.x4b.2tqN54ZWk.POPCYdUgNkMrnAir/JQ8wmrSsfF20LK','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00'),
(29,'DSN009','Nina Kurniawati, S.T., M.T.','nina.kurniawati@example.com',NULL,'$2y$12$K4VU5sl.x4b.2tqN54ZWk.POPCYdUgNkMrnAir/JQ8wmrSsfF20LK','dosen','biasa',NULL,1,NULL,'2026-12-14 00:00:00','2026-12-14 00:00:00');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

