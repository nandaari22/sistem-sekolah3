-- ==========================================================================
-- Sistem Kelas Sekolah Digital (RuangKelas) - Complete Live SQL Dump
-- Generated dynamically on 2026-12-25T06:48:10.767Z
-- Target: MySQL / MariaDB / phpMyAdmin (PHP 8.0+)
-- Target Database Name: sekolahku
-- ==========================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` varchar(64) NOT NULL,
  `username` varchar(64) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(128) NOT NULL,
  `role` varchar(32) NOT NULL,
  `student_id` varchar(64) DEFAULT NULL,
  `class_id` varchar(64) DEFAULT NULL,
  `lock_login_selection` tinyint(1) NOT NULL DEFAULT 0,
  `allowed_menus` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `users` (`id`, `username`, `password`, `name`, `role`, `student_id`, `class_id`, `lock_login_selection`, `allowed_menus`) VALUES ('usr-1', 'admin', 'admin', 'Administrator Sistem', 'admin', NULL, NULL, 0, NULL);
INSERT INTO `users` (`id`, `username`, `password`, `name`, `role`, `student_id`, `class_id`, `lock_login_selection`, `allowed_menus`) VALUES ('usr-2', 'guru', 'guru123', 'Ahmad Fauzi, M.Si.', 'guru', NULL, NULL, 0, '["dashboard","penilaian-input","penilaian-rekap","curhat-tulis","curhat-daftar","kedisiplinan-point","raport-sts-nilai","catatan-guru-wali","ujian-cbt-2-dashboard","ujian-cbt-2-pengumuman","ujian-cbt-2-kelasmateri","ujian-cbt-2-kelastugas","ujian-cbt-2-kelasmaterijadwal","ujian-cbt-2-cbtbanksoal","ujian-cbt-2-cbtjadwal","ujian-cbt-2-cbttoken","ujian-cbt-2-kelasstatus","ujian-cbt-2-kelasnilai","ujian-cbt-2-cbtcetak","ujian-cbt-2-cbtstatus","ujian-cbt-2-cbtnilai","ujian-cbt-2-cbtanalisis","ujian-cbt-2-cbtrekap"]');
INSERT INTO `users` (`id`, `username`, `password`, `name`, `role`, `student_id`, `class_id`, `lock_login_selection`, `allowed_menus`) VALUES ('usr-4', 'sekretaris', 'sekretaris123', 'Sekretaris Kelas', 'sekretaris', NULL, NULL, 0, '["dashboard","siswa","absensi-ketidakhadiran","kedisiplinan-point","materi"]');

DROP TABLE IF EXISTS `classes`;
CREATE TABLE `classes` (
  `id` varchar(64) NOT NULL,
  `name` varchar(64) NOT NULL,
  `grade_level` varchar(32) NOT NULL,
  `homeroom_teacher` varchar(128) DEFAULT NULL,
  `academic_year` varchar(32) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 32,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `classes` (`id`, `name`, `grade_level`, `homeroom_teacher`, `academic_year`, `capacity`) VALUES ('cls-xa', 'X-A Merdeka', 'Kelas X', 'Dra. Ratna Sari Dewi, M.Pd.', '2026/2027', 32);
INSERT INTO `classes` (`id`, `name`, `grade_level`, `homeroom_teacher`, `academic_year`, `capacity`) VALUES ('cls-xb', 'X-B Merdeka', 'Kelas X', 'Budi Santoso, S.Pd.', '2026/2027', 32);
INSERT INTO `classes` (`id`, `name`, `grade_level`, `homeroom_teacher`, `academic_year`, `capacity`) VALUES ('cls-xi1', 'XI-IPA 1', 'Kelas XI', 'Ahmad Fauzi, M.Si.', '2026/2027', 30);

DROP TABLE IF EXISTS `homeroom_teachers`;
CREATE TABLE `homeroom_teachers` (
  `id` varchar(64) NOT NULL,
  `nip` varchar(64) DEFAULT NULL,
  `name` varchar(128) NOT NULL,
  `subject_specialty` varchar(128) DEFAULT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `email` varchar(128) DEFAULT NULL,
  `class_id` varchar(64) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `homeroom_teachers` (`id`, `nip`, `name`, `subject_specialty`, `phone`, `email`, `class_id`, `status`) VALUES ('wk-01', '198204152008012011', 'Dra. Ratna Sari Dewi, M.Pd.', 'Matematika', '0812-2201-4401', 'ratna.dewi@ruangkelas.sch.id', 'cls-xa', 'Aktif');
INSERT INTO `homeroom_teachers` (`id`, `nip`, `name`, `subject_specialty`, `phone`, `email`, `class_id`, `status`) VALUES ('wk-02', '198609212010011008', 'Budi Santoso, S.Pd.', 'Bahasa Indonesia', '0813-3302-5502', 'budi.santoso@ruangkelas.sch.id', 'cls-xb', 'Aktif');
INSERT INTO `homeroom_teachers` (`id`, `nip`, `name`, `subject_specialty`, `phone`, `email`, `class_id`, `status`) VALUES ('wk-03', '198401102009021004', 'Ahmad Fauzi, M.Si.', 'IPA Terpadu', '0856-4403-6603', 'ahmad.fauzi@ruangkelas.sch.id', 'cls-xi1', 'Aktif');

DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` varchar(64) NOT NULL,
  `nis` varchar(32) NOT NULL,
  `nisn` varchar(32) DEFAULT NULL,
  `name` varchar(128) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `gender` enum('L','P') NOT NULL,
  `parent_phone` varchar(64) DEFAULT '-',
  `status` varchar(32) NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-01', '20261001', '', 'Aisyah Putri Maharani', 'cls-xa', 'P', '0812-3456-7801', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-02', '20261002', '', 'Bagas Pratama Wijaya', 'cls-xa', 'L', '0812-3456-7802', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-03', '20261003', '', 'Citra Lestari Handayani', 'cls-xa', 'P', '0812-3456-7803', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-04', '20261004', '', 'Dimas Aditya Nugroho', 'cls-xa', 'L', '0812-3456-7804', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-05', '20261005', '', 'Eka Rahmawati', 'cls-xa', 'P', '0812-3456-7805', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-06', '20261006', '', 'Fajar Ramadhan', 'cls-xa', 'L', '0812-3456-7806', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-07', '20261007', '', 'Gita Puspita Sari', 'cls-xa', 'P', '0812-3456-7807', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-08', '20261008', '', 'Hendra Kusuma', 'cls-xa', 'L', '0812-3456-7808', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-09', '20261009', '', 'Intan Permata', 'cls-xb', 'P', '0813-4455-8801', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-10', '20261010', '', 'Joko Susilo', 'cls-xb', 'L', '0813-4455-8802', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-11', '20261011', '', 'Kartika Ayuningtyas', 'cls-xb', 'P', '0813-4455-8803', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-12', '20261012', '', 'Lutfi Hakim', 'cls-xb', 'L', '0813-4455-8804', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-13', '20261013', '', 'Mutiara Azzahra', 'cls-xb', 'P', '0813-4455-8805', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-14', '20252001', '', 'Nadia Safitri', 'cls-xi1', 'P', '0856-7788-9901', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-15', '20252002', '', 'Oki Setiawan', 'cls-xi1', 'L', '0856-7788-9902', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-16', '20252003', '', 'Putri Wulandari', 'cls-xi1', 'P', '0856-7788-9903', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-17', '20252004', '', 'Rizky Maulana', 'cls-xi1', 'L', '0856-7788-9904', 'Aktif');
INSERT INTO `students` (`id`, `nis`, `nisn`, `name`, `class_id`, `gender`, `parent_phone`, `status`) VALUES ('stu-18', '20252005', '', 'Salsa Bila Khairunnisa', 'cls-xi1', 'P', '0856-7788-9905', 'Aktif');

DROP TABLE IF EXISTS `subject_items`;
CREATE TABLE `subject_items` (
  `id` varchar(64) NOT NULL,
  `code` varchar(32) NOT NULL,
  `name` varchar(128) NOT NULL,
  `subject_group` varchar(64) NOT NULL DEFAULT 'Umum',
  `kkm` int(11) NOT NULL DEFAULT 75,
  `hours_per_week` int(11) NOT NULL DEFAULT 2,
  `teacher_name` varchar(128) DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `subject_items` (`id`, `code`, `name`, `subject_group`, `kkm`, `hours_per_week`, `teacher_name`, `status`) VALUES ('sub-01', 'MAT-01', 'Matematika', 'MIPA & Teknologi', 75, 4, 'Dra. Ratna Sari Dewi, M.Pd.', 'Aktif');
INSERT INTO `subject_items` (`id`, `code`, `name`, `subject_group`, `kkm`, `hours_per_week`, `teacher_name`, `status`) VALUES ('sub-02', 'BIN-02', 'Bahasa Indonesia', 'Bahasa & Sastra', 75, 4, 'Budi Santoso, S.Pd.', 'Aktif');
INSERT INTO `subject_items` (`id`, `code`, `name`, `subject_group`, `kkm`, `hours_per_week`, `teacher_name`, `status`) VALUES ('sub-03', 'IPA-03', 'IPA Terpadu', 'MIPA & Teknologi', 75, 4, 'Ahmad Fauzi, M.Si.', 'Aktif');
INSERT INTO `subject_items` (`id`, `code`, `name`, `subject_group`, `kkm`, `hours_per_week`, `teacher_name`, `status`) VALUES ('sub-04', 'BIG-04', 'Bahasa Inggris', 'Bahasa & Sastra', 75, 3, 'Siti Nurhaliza, S.Pd.', 'Aktif');
INSERT INTO `subject_items` (`id`, `code`, `name`, `subject_group`, `kkm`, `hours_per_week`, `teacher_name`, `status`) VALUES ('sub-05', 'INF-05', 'Informatika', 'MIPA & Teknologi', 75, 3, 'Ahmad Fauzi, M.Si.', 'Aktif');

DROP TABLE IF EXISTS `grades`;
CREATE TABLE `grades` (
  `id` varchar(64) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `subject` varchar(128) NOT NULL,
  `tugas_json` text DEFAULT NULL,
  `ph_json` text DEFAULT NULL,
  `sts` int(11) DEFAULT NULL,
  `sas` int(11) DEFAULT NULL,
  `karakter_json` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `grades` (`id`, `student_id`, `class_id`, `subject`, `tugas_json`, `ph_json`, `sts`, `sas`, `karakter_json`, `updated_at`) VALUES ('cls-xa__Matematika__stu-01', 'stu-01', 'cls-xa', 'Matematika', '[88,90,86,92,91,89,94]', '[85,88,84,90,87,91]', 82, 86, '[90,92,89]', '2026-12-07 15:44:23');
INSERT INTO `grades` (`id`, `student_id`, `class_id`, `subject`, `tugas_json`, `ph_json`, `sts`, `sas`, `karakter_json`, `updated_at`) VALUES ('cls-xa__Matematika__stu-02', 'stu-02', 'cls-xa', 'Matematika', '[78,80,76,82,79,81,84]', '[74,76,72,78,75,79]', 64, 68, '[84,86,85]', '2026-12-07 15:44:23');
INSERT INTO `grades` (`id`, `student_id`, `class_id`, `subject`, `tugas_json`, `ph_json`, `sts`, `sas`, `karakter_json`, `updated_at`) VALUES ('cls-xa__Matematika__stu-03', 'stu-03', 'cls-xa', 'Matematika', '[92,94,90,95,93,91,96]', '[90,92,89,93,91,94]', 88, 91, '[94,93,95]', '2026-12-07 15:44:23');
INSERT INTO `grades` (`id`, `student_id`, `class_id`, `subject`, `tugas_json`, `ph_json`, `sts`, `sas`, `karakter_json`, `updated_at`) VALUES ('cls-xa__Matematika__stu-04', 'stu-04', 'cls-xa', 'Matematika', '[72,75,70,76,74,78,75]', '[68,70,65,72,71,74]', 54, 58, '[80,82,79]', '2026-12-07 15:44:23');
INSERT INTO `grades` (`id`, `student_id`, `class_id`, `subject`, `tugas_json`, `ph_json`, `sts`, `sas`, `karakter_json`, `updated_at`) VALUES ('cls-xa__Matematika__stu-05', 'stu-05', 'cls-xa', 'Matematika', '[84,86,85,88,87,85,89]', '[80,82,81,84,83,85]', 76, 79, '[88,87,90]', '2026-12-07 15:44:23');
INSERT INTO `grades` (`id`, `student_id`, `class_id`, `subject`, `tugas_json`, `ph_json`, `sts`, `sas`, `karakter_json`, `updated_at`) VALUES ('cls-xa__Matematika__stu-06', 'stu-06', 'cls-xa', 'Matematika', '[68,72,70,74,71,73,75]', '[64,68,66,70,69,71]', 48, 52, '[78,80,77]', '2026-12-07 15:44:23');
INSERT INTO `grades` (`id`, `student_id`, `class_id`, `subject`, `tugas_json`, `ph_json`, `sts`, `sas`, `karakter_json`, `updated_at`) VALUES ('cls-xa__Matematika__stu-07', 'stu-07', 'cls-xa', 'Matematika', '[86,85,88,87,89,90,88]', '[82,84,85,86,84,87]', 78, 82, '[89,90,88]', '2026-12-07 15:44:23');
INSERT INTO `grades` (`id`, `student_id`, `class_id`, `subject`, `tugas_json`, `ph_json`, `sts`, `sas`, `karakter_json`, `updated_at`) VALUES ('cls-xa__Matematika__stu-08', 'stu-08', 'cls-xa', 'Matematika', '[80,82,79,83,81,84,82]', '[77,75,79,80,78,81]', 70, 74, '[85,84,86]', '2026-12-07 15:44:23');

DROP TABLE IF EXISTS `katrol_configs`;
CREATE TABLE `katrol_configs` (
  `id` varchar(64) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `subject` varchar(128) NOT NULL,
  `sts_min` int(11) NOT NULL DEFAULT 75,
  `sts_max` int(11) NOT NULL DEFAULT 95,
  `sas_min` int(11) NOT NULL DEFAULT 75,
  `sas_max` int(11) NOT NULL DEFAULT 96,
  `scale_base` varchar(32) NOT NULL DEFAULT 'class',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `katrol_configs` (`id`, `class_id`, `subject`, `sts_min`, `sts_max`, `sas_min`, `sas_max`, `scale_base`) VALUES ('cls-xa__Matematika', 'cls-xa', 'Matematika', 75, 95, 76, 96, 'class');

DROP TABLE IF EXISTS `materials`;
CREATE TABLE `materials` (
  `id` varchar(64) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subject` varchar(128) NOT NULL,
  `class_id` varchar(255) NOT NULL,
  `target_class_ids` text DEFAULT NULL,
  `type` varchar(64) NOT NULL,
  `summary` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `resource_url` text DEFAULT NULL,
  `cover_image` text DEFAULT NULL,
  `author_name` varchar(128) DEFAULT NULL,
  `published_at` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `materials` (`id`, `title`, `subject`, `class_id`, `target_class_ids`, `type`, `summary`, `content`, `resource_url`, `cover_image`, `author_name`, `published_at`) VALUES ('mat-01', 'Persamaan Linear Dua Variabel & Grafik Koordinat', 'Matematika', 'cls-xa', '["cls-xa"]', 'Modul', 'Panduan lengkap menyelesaikan SPLDV dengan metode eliminasi, substitusi, dan interpretasi grafik Kartesius beserta latihan soal.', 'Materi Pertemuan 1–3 Semester Genap:\n\n1. Konsep Dasar SPLDV: Bentuk umum ax + by = c dengan dua variabel berpangkat satu.\n2. Metode Grafik: Menentukan titik potong dua garis lurus pada bidang koordinat.\n3. Metode Substitusi & Eliminasi: Langkah sistematis menyederhanakan persamaan untuk memperoleh himpunan penyelesaian.\n\nLatihan Mandiri: Kerjakan 5 soal studi kasus pada halaman akhir sebelum Penilaian Harian 4.', 'https://belajar.kemdikbud.go.id', '/assets/images/materi_matematika_geometri_1796616998646.jpg', 'Dra. Ratna Sari Dewi, M.Pd.', '2026-12-06');
INSERT INTO `materials` (`id`, `title`, `subject`, `class_id`, `target_class_ids`, `type`, `summary`, `content`, `resource_url`, `cover_image`, `author_name`, `published_at`) VALUES ('mat-02', 'Struktur Sel Tumbuhan, Klorofil & Ekosistem', 'IPA Terpadu', 'ALL', '["ALL"]', 'Ringkasan', 'Ringkasan anatomi jaringan daun, proses fotosintesis pada tingkat molekuler, serta interaksi biotik-abiotik.', 'Pokok Bahasan Biologi Terpadu:\n\n• Jaringan Epidermis & Mesofil: Peran stomata dalam pertukaran gas CO2 dan O2.\n• Reaksi Terang & Siklus Calvin: Konversi energi cahaya menjadi energi kimia pada kloroplas.\n• Rantai Makanan & Jaring Ekosistem: Aliran energi antar tingkat trofik.\n\nSiapkan laporan pengamatan mikroskop sederhana untuk dikumpulkan pada Tugas 5.', 'https://rumah.belajar.go.id', '/assets/images/materi_sains_ekosistem_1796617000659.jpg', 'Ahmad Fauzi, M.Si.', '2026-12-05');
INSERT INTO `materials` (`id`, `title`, `subject`, `class_id`, `target_class_ids`, `type`, `summary`, `content`, `resource_url`, `cover_image`, `author_name`, `published_at`) VALUES ('mat-03', 'Kaidah Kebahasaan Teks Argumentasi & Resensi Buku', 'Bahasa Indonesia', 'cls-xb', '["cls-xb"]', 'Modul', 'Struktur paragraf deduktif-induktif, penggunaan konjungsi kausalitas, dan teknik menyusun kritik sastra yang objektif.', 'Panduan Literasi & Penulisan Akademik:\n\n1. Membedakan fakta empiris dan opini argumentatif dalam tajuk rencana.\n2. Menggunakan kalimat efektif serta ejaan PUEBI/EYD V yang tepat.\n3. Kerangka Resensi: Identitas karya, sinopsis ringkas, analisis keunggulan/kelemahan, dan rekomendasi pembaca.', 'https://badanbahasa.kemdikbud.go.id', '/assets/images/materi_bahasa_literasi_1796617001086.jpg', 'Budi Santoso, S.Pd.', '2026-12-07');
INSERT INTO `materials` (`id`, `title`, `subject`, `class_id`, `target_class_ids`, `type`, `summary`, `content`, `resource_url`, `cover_image`, `author_name`, `published_at`) VALUES ('mat-04', 'Algoritma Percabangan & Logika Dasar Pemrograman', 'Informatika', 'cls-xi1', '["cls-xi1"]', 'Tautan', 'Memahami flowchart if-else bersarang, operator logika boolean, serta studi kasus sistem penilaian otomatis.', 'Topik Praktikum Lab Komputer:\n\n• Mengubah alur masalah sehari-hari menjadi diagram alir (flowchart).\n• Implementasi kondisi majemuk (AND, OR, NOT) tanpa kebocoran cabang.\n• Latihan membuat kalkulator predikat nilai siswa.', 'https://informatika.belajar.id', NULL, 'Ahmad Fauzi, M.Si.', '2026-12-07');

DROP TABLE IF EXISTS `curhat_entries`;
CREATE TABLE `curhat_entries` (
  `id` varchar(64) NOT NULL,
  `student_name` varchar(128) NOT NULL,
  `is_anonymous` tinyint(1) NOT NULL DEFAULT 0,
  `class_id` varchar(64) NOT NULL,
  `category` varchar(64) NOT NULL,
  `mood` varchar(64) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'Menunggu',
  `teacher_reply` text DEFAULT NULL,
  `replied_at` varchar(32) DEFAULT NULL,
  `created_at` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `curhat_entries` (`id`, `student_name`, `is_anonymous`, `class_id`, `category`, `mood`, `message`, `status`, `teacher_reply`, `replied_at`, `created_at`) VALUES ('cur-01', 'Siswa Anonim', 1, 'cls-xa', 'Akademik', 'Cemas', 'Bu/Pak, saya akhir-akhir ini merasa kewalahan membagi waktu antara latihan lomba ekstrakurikuler dan persiapan STS Matematika. Nilai PH terakhir saya turun dan saya takut mengecewakan orang tua.', 'Ditanggapi', 'Terima kasih sudah berani bercerita dengan jujur. Tidak apa-apa merasa lelah saat jadwal padat. Besok setelah jam istirahat kedua kita atur jadwal belajar ringkas bersama dan membahas topik PH yang masih sulit, ya.', '2026-12-06', '2026-12-05');
INSERT INTO `curhat_entries` (`id`, `student_name`, `is_anonymous`, `class_id`, `category`, `mood`, `message`, `status`, `teacher_reply`, `replied_at`, `created_at`) VALUES ('cur-02', 'Citra Lestari Handayani', 0, 'cls-xa', 'Pertemanan', 'Sedih', 'Saya merasa canggung di kelompok tugas proyek karena ide saya sering tidak didengarkan dan pembagian tugasnya terasa kurang adil.', 'Menunggu', '', '', '2026-12-07');
INSERT INTO `curhat_entries` (`id`, `student_name`, `is_anonymous`, `class_id`, `category`, `mood`, `message`, `status`, `teacher_reply`, `replied_at`, `created_at`) VALUES ('cur-03', 'Siswa Anonim', 1, 'cls-xi1', 'Motivasi', 'Lelah', 'Akhir semester mulai terasa berat dan saya kehilangan fokus belajar di rumah karena suasana rumah cukup bising di sore hari.', 'Menunggu', '', '', '2026-12-07');

DROP TABLE IF EXISTS `violation_rules`;
CREATE TABLE `violation_rules` (
  `id` varchar(64) NOT NULL,
  `code` varchar(32) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(32) NOT NULL,
  `points` int(11) NOT NULL,
  `sanction_guide` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `violation_rules` (`id`, `code`, `name`, `category`, `points`, `sanction_guide`) VALUES ('rule-01', 'P-01', 'Terlambat hadir melebihi 10 menit tanpa keterangan', 'Ringan', 5, 'Teguran lisan & mencatat alasan keterlambatan');
INSERT INTO `violation_rules` (`id`, `code`, `name`, `category`, `points`, `sanction_guide`) VALUES ('rule-02', 'P-02', 'Atribut seragam sekolah tidak lengkap / tidak rapi', 'Ringan', 5, 'Teguran lisan & pembinaan kerapihan oleh wali kelas');
INSERT INTO `violation_rules` (`id`, `code`, `name`, `category`, `points`, `sanction_guide`) VALUES ('rule-03', 'P-03', 'Menggunakan gawai saat pembelajaran tanpa izin guru', 'Sedang', 15, 'Penitipan gawai hingga jam pulang & pembinaan wali kelas');
INSERT INTO `violation_rules` (`id`, `code`, `name`, `category`, `points`, `sanction_guide`) VALUES ('rule-04', 'P-04', 'Meninggalkan jam pelajaran / membolos', 'Sedang', 20, 'Konseling BK, tugas pembinaan & pemberitahuan orang tua');
INSERT INTO `violation_rules` (`id`, `code`, `name`, `category`, `points`, `sanction_guide`) VALUES ('rule-05', 'P-05', 'Merusak sarana atau fasilitas kelas / sekolah', 'Berat', 35, 'Surat Peringatan 1, perbaikan fasilitas & panggilan orang tua');
INSERT INTO `violation_rules` (`id`, `code`, `name`, `category`, `points`, `sanction_guide`) VALUES ('rule-06', 'P-06', 'Perundungan (bullying) atau perkelahian di lingkungan sekolah', 'Berat', 50, 'Konseling intensif BK, Surat Peringatan & panggilan orang tua');

DROP TABLE IF EXISTS `discipline_records`;
CREATE TABLE `discipline_records` (
  `id` varchar(64) NOT NULL,
  `date` varchar(32) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `rule_id` varchar(64) DEFAULT NULL,
  `violation_name` varchar(255) NOT NULL,
  `category` varchar(32) NOT NULL,
  `points` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `reported_by` varchar(128) DEFAULT NULL,
  `follow_up_status` varchar(64) NOT NULL DEFAULT 'Belum Ditindak',
  `follow_up_action` text DEFAULT NULL,
  `follow_up_date` varchar(32) DEFAULT NULL,
  `follow_up_by` varchar(128) DEFAULT NULL,
  `follow_up_attachments` longtext DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `discipline_records` (`id`, `date`, `class_id`, `student_id`, `rule_id`, `violation_name`, `category`, `points`, `description`, `reported_by`, `follow_up_status`, `follow_up_action`, `follow_up_date`, `follow_up_by`, `follow_up_attachments`, `created_at`) VALUES ('disc-01', '2026-12-05', 'cls-xa', 'stu-06', 'rule-01', 'Terlambat hadir melebihi 10 menit tanpa keterangan', 'Ringan', 5, 'Hadir pukul 07.22 WIB saat jam pelajaran pertama sudah berlangsung.', 'Dra. Ratna Sari Dewi, M.Pd.', 'Selesai', 'Teguran lisan dan membuat komitmen datang tepat waktu bersama wali kelas.', '2026-12-05', 'Dra. Ratna Sari Dewi, M.Pd.', '[]', '2026-12-05 15:44:23');
INSERT INTO `discipline_records` (`id`, `date`, `class_id`, `student_id`, `rule_id`, `violation_name`, `category`, `points`, `description`, `reported_by`, `follow_up_status`, `follow_up_action`, `follow_up_date`, `follow_up_by`, `follow_up_attachments`, `created_at`) VALUES ('disc-02', '2026-12-06', 'cls-xb', 'stu-10', 'rule-04', 'Meninggalkan jam pelajaran / membolos', 'Sedang', 20, 'Tidak berada di kelas setelah jam istirahat kedua hingga jam pelajaran terakhir.', 'Budi Santoso, S.Pd.', 'Dalam Pembinaan', 'Dijadwalkan sesi konseling BK dan komunikasi awal dengan orang tua.', '2026-12-07', 'Guru BK & Budi Santoso, S.Pd.', '[]', '2026-12-06 15:44:23');
INSERT INTO `discipline_records` (`id`, `date`, `class_id`, `student_id`, `rule_id`, `violation_name`, `category`, `points`, `description`, `reported_by`, `follow_up_status`, `follow_up_action`, `follow_up_date`, `follow_up_by`, `follow_up_attachments`, `created_at`) VALUES ('disc-03', '2026-12-07', 'cls-xa', 'stu-02', 'rule-03', 'Menggunakan gawai saat pembelajaran tanpa izin guru', 'Sedang', 15, 'Bermain gim di ponsel saat diskusi kelompok berlangsung.', 'Dra. Ratna Sari Dewi, M.Pd.', 'Belum Ditindak', '', '', '', '[]', '2026-12-07 15:44:23');

DROP TABLE IF EXISTS `absences`;
CREATE TABLE `absences` (
  `id` varchar(64) NOT NULL,
  `date` varchar(32) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `status` varchar(32) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `absences` (`id`, `date`, `class_id`, `student_id`, `status`, `note`, `created_at`) VALUES ('abs-01', '2026-12-07', 'cls-xa', 'stu-04', 'Sakit', 'Demam, ada surat keterangan orang tua', '2026-12-07 15:44:23');
INSERT INTO `absences` (`id`, `date`, `class_id`, `student_id`, `status`, `note`, `created_at`) VALUES ('abs-02', '2026-12-07', 'cls-xa', 'stu-06', 'Izin', 'Mengikuti lomba olimpiade tingkat kota', '2026-12-07 15:44:23');
INSERT INTO `absences` (`id`, `date`, `class_id`, `student_id`, `status`, `note`, `created_at`) VALUES ('abs-03', '2026-12-06', 'cls-xb', 'stu-10', 'Alpha', 'Belum ada keterangan hingga jam pelajaran ke-4', '2026-12-06 15:44:23');

DROP TABLE IF EXISTS `full_attendance`;
CREATE TABLE `full_attendance` (
  `id` varchar(64) NOT NULL,
  `date` varchar(32) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `total_students` int(11) NOT NULL,
  `note` text DEFAULT NULL,
  `recorded_by` varchar(128) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `full_attendance` (`id`, `date`, `class_id`, `total_students`, `note`, `recorded_by`, `created_at`) VALUES ('full-01', '2026-12-07', 'cls-xi1', 5, 'Seluruh siswa hadir tepat waktu pada jam pertama', 'Ahmad Fauzi, M.Si.', '2026-12-07 15:44:23');
INSERT INTO `full_attendance` (`id`, `date`, `class_id`, `total_students`, `note`, `recorded_by`, `created_at`) VALUES ('full-02', '2026-12-06', 'cls-xa', 8, 'Kehadiran penuh 100%, tidak ada sakit/izin/alpha', 'Dra. Ratna Sari Dewi, M.Pd.', '2026-12-06 15:44:23');
INSERT INTO `full_attendance` (`id`, `date`, `class_id`, `total_students`, `note`, `recorded_by`, `created_at`) VALUES ('full-03', '2026-12-05', 'cls-xb', 5, 'Masuk semua setelah upacara pagi', 'Budi Santoso, S.Pd.', '2026-12-05 15:44:23');

DROP TABLE IF EXISTS `truancies`;
CREATE TABLE `truancies` (
  `id` varchar(64) NOT NULL,
  `date` varchar(32) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `hour_slot` varchar(64) NOT NULL,
  `subject` varchar(128) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `recorded_by` varchar(128) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `sts_scores`;
CREATE TABLE `sts_scores` (
  `id` varchar(191) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `academic_year` varchar(32) NOT NULL,
  `semester` varchar(64) NOT NULL,
  `subject` varchar(191) NOT NULL,
  `tp1` int(11) DEFAULT NULL,
  `tp2` int(11) DEFAULT NULL,
  `tp3` int(11) DEFAULT NULL,
  `kkm` int(11) NOT NULL DEFAULT 75,
  `score` int(11) DEFAULT NULL,
  `competency_note` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Matematika__stu-01', 'stu-01', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Matematika', 88, 85, 88, 75, 92, 'Sangat baik dalam memahami persamaan linear dan pemecahan masalah aljabar.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Indonesia__stu-01', 'stu-01', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Indonesia', 95, 97, 96, 75, 96, 'Menunjukkan penguasaan kompetensi Bahasa Indonesia sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__IPA Terpadu__stu-01', 'stu-01', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'IPA Terpadu', 93, 95, 94, 75, 94, 'Menunjukkan penguasaan kompetensi IPA Terpadu sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Inggris__stu-01', 'stu-01', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Inggris', 94, 96, 95, 75, 95, 'Menunjukkan penguasaan kompetensi Bahasa Inggris sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Informatika__stu-01', 'stu-01', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Informatika', 96, 98, 97, 75, 97, 'Menunjukkan penguasaan kompetensi Informatika sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Matematika__stu-02', 'stu-02', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Matematika', 78, 74, 76, 75, 75, 'Mampu menyelesaikan konsep dasar persamaan linear dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Indonesia__stu-02', 'stu-02', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Indonesia', 78, 80, 79, 75, 79, 'Mencapai ketuntasan belajar Bahasa Indonesia dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__IPA Terpadu__stu-02', 'stu-02', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'IPA Terpadu', 76, 78, 77, 75, 77, 'Mencapai ketuntasan belajar IPA Terpadu dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Inggris__stu-02', 'stu-02', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Inggris', 77, 79, 78, 75, 78, 'Mencapai ketuntasan belajar Bahasa Inggris dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Informatika__stu-02', 'stu-02', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Informatika', 79, 81, 80, 75, 80, 'Mencapai ketuntasan belajar Informatika dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Matematika__stu-03', 'stu-03', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Matematika', 92, 90, 92, 75, 98, 'Sangat baik dalam memahami persamaan linear dan pemecahan masalah aljabar.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Indonesia__stu-03', 'stu-03', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Indonesia', 97, 98, 98, 75, 98, 'Menunjukkan penguasaan kompetensi Bahasa Indonesia sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__IPA Terpadu__stu-03', 'stu-03', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'IPA Terpadu', 97, 98, 98, 75, 98, 'Menunjukkan penguasaan kompetensi IPA Terpadu sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Inggris__stu-03', 'stu-03', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Inggris', 97, 98, 98, 75, 98, 'Menunjukkan penguasaan kompetensi Bahasa Inggris sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Informatika__stu-03', 'stu-03', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Informatika', 97, 98, 98, 75, 98, 'Menunjukkan penguasaan kompetensi Informatika sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Matematika__stu-04', 'stu-04', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Matematika', 72, 68, 70, 75, 75, 'Mampu menyelesaikan konsep dasar persamaan linear dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Indonesia__stu-04', 'stu-04', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Indonesia', 78, 80, 79, 75, 79, 'Mencapai ketuntasan belajar Bahasa Indonesia dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__IPA Terpadu__stu-04', 'stu-04', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'IPA Terpadu', 76, 78, 77, 75, 77, 'Mencapai ketuntasan belajar IPA Terpadu dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Inggris__stu-04', 'stu-04', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Inggris', 77, 79, 78, 75, 78, 'Mencapai ketuntasan belajar Bahasa Inggris dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Informatika__stu-04', 'stu-04', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Informatika', 79, 81, 80, 75, 80, 'Mencapai ketuntasan belajar Informatika dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Matematika__stu-05', 'stu-05', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Matematika', 84, 80, 82, 75, 86, 'Mampu menyelesaikan konsep dasar persamaan linear dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Indonesia__stu-05', 'stu-05', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Indonesia', 89, 91, 90, 75, 90, 'Menunjukkan penguasaan kompetensi Bahasa Indonesia sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__IPA Terpadu__stu-05', 'stu-05', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'IPA Terpadu', 87, 89, 88, 75, 88, 'Menunjukkan penguasaan kompetensi IPA Terpadu sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Inggris__stu-05', 'stu-05', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Inggris', 88, 90, 89, 75, 89, 'Menunjukkan penguasaan kompetensi Bahasa Inggris sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Informatika__stu-05', 'stu-05', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Informatika', 90, 92, 91, 75, 91, 'Menunjukkan penguasaan kompetensi Informatika sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Matematika__stu-06', 'stu-06', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Matematika', 68, 64, 68, 75, 75, 'Mampu menyelesaikan konsep dasar persamaan linear dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Indonesia__stu-06', 'stu-06', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Indonesia', 78, 80, 79, 75, 79, 'Mencapai ketuntasan belajar Bahasa Indonesia dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__IPA Terpadu__stu-06', 'stu-06', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'IPA Terpadu', 76, 78, 77, 75, 77, 'Mencapai ketuntasan belajar IPA Terpadu dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Inggris__stu-06', 'stu-06', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Inggris', 77, 79, 78, 75, 78, 'Mencapai ketuntasan belajar Bahasa Inggris dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Informatika__stu-06', 'stu-06', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Informatika', 79, 81, 80, 75, 80, 'Mencapai ketuntasan belajar Informatika dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Matematika__stu-07', 'stu-07', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Matematika', 86, 82, 84, 75, 88, 'Sangat baik dalam memahami persamaan linear dan pemecahan masalah aljabar.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Indonesia__stu-07', 'stu-07', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Indonesia', 91, 93, 92, 75, 92, 'Menunjukkan penguasaan kompetensi Bahasa Indonesia sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__IPA Terpadu__stu-07', 'stu-07', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'IPA Terpadu', 89, 91, 90, 75, 90, 'Menunjukkan penguasaan kompetensi IPA Terpadu sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Inggris__stu-07', 'stu-07', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Inggris', 90, 92, 91, 75, 91, 'Menunjukkan penguasaan kompetensi Bahasa Inggris sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Informatika__stu-07', 'stu-07', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Informatika', 92, 94, 93, 75, 93, 'Menunjukkan penguasaan kompetensi Informatika sangat baik pada tengah semester.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Matematika__stu-08', 'stu-08', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Matematika', 80, 77, 75, 75, 80, 'Mampu menyelesaikan konsep dasar persamaan linear dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Indonesia__stu-08', 'stu-08', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Indonesia', 83, 85, 84, 75, 84, 'Mencapai ketuntasan belajar Bahasa Indonesia dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__IPA Terpadu__stu-08', 'stu-08', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'IPA Terpadu', 81, 83, 82, 75, 82, 'Mencapai ketuntasan belajar IPA Terpadu dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Bahasa Inggris__stu-08', 'stu-08', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Bahasa Inggris', 82, 84, 83, 75, 83, 'Mencapai ketuntasan belajar Bahasa Inggris dengan baik.', '2026-12-07 15:44:23');
INSERT INTO `sts_scores` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `tp1`, `tp2`, `tp3`, `kkm`, `score`, `competency_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__Informatika__stu-08', 'stu-08', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 'Informatika', 84, 86, 85, 75, 85, 'Mencapai ketuntasan belajar Informatika dengan baik.', '2026-12-07 15:44:23');

DROP TABLE IF EXISTS `sts_attendance`;
CREATE TABLE `sts_attendance` (
  `id` varchar(191) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `academic_year` varchar(32) NOT NULL,
  `semester` varchar(64) NOT NULL,
  `sakit` int(11) NOT NULL DEFAULT 0,
  `izin` int(11) NOT NULL DEFAULT 0,
  `alpha` int(11) NOT NULL DEFAULT 0,
  `homeroom_note` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `sts_attendance` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `sakit`, `izin`, `alpha`, `homeroom_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__stu-01', 'stu-01', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 0, 0, 0, 'Pertahankan kedisiplinan, keaktifan diskusi, dan prestasi belajarmu di kelas.', '2026-12-07 15:44:23');
INSERT INTO `sts_attendance` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `sakit`, `izin`, `alpha`, `homeroom_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__stu-04', 'stu-04', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 1, 0, 0, 'Terus tingkatkan ketelitian latihan soal agar capaian tengah semester semakin optimal.', '2026-12-07 15:44:23');
INSERT INTO `sts_attendance` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `sakit`, `izin`, `alpha`, `homeroom_note`, `updated_at`) VALUES ('cls-xa__2026/2027__Semester 1 (Ganjil)__stu-06', 'stu-06', 'cls-xa', '2026/2027', 'Semester 1 (Ganjil)', 0, 1, 0, 'Aktif berprestasi di kegiatan sekolah; tetap jaga keseimbangan dengan tugas harian.', '2026-12-07 15:44:23');

DROP TABLE IF EXISTS `tka_scores`;
CREATE TABLE `tka_scores` (
  `id` varchar(128) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `subjects_json` longtext NOT NULL,
  `tka_mat` decimal(6,2) DEFAULT NULL,
  `tka_bin` decimal(6,2) DEFAULT NULL,
  `custom_scores_json` longtext DEFAULT NULL,
  `updated_at` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `semester_scores`;
CREATE TABLE `semester_scores` (
  `id` varchar(191) NOT NULL,
  `student_id` varchar(64) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `academic_year` varchar(32) NOT NULL,
  `semester` varchar(64) NOT NULL,
  `scores_json` longtext NOT NULL,
  `updated_at` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `app_settings`;
CREATE TABLE `app_settings` (
  `setting_key` varchar(128) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES ('sts_settings', '{"schoolName":"SMP NEGERI 4 TULUNGAGUNG","schoolAddress":"JL. KH ABDUL FATAH IV/1 TLP. (0355)322519","city":"Tulungagung","reportDate":"2026-12-07","principalName":"Drs. Hendra Wijaya, M.Pd.","principalNip":"197108141998021003","logoLeft":"","logoRight":"","showKkm":true,"showDescription":true,"kopLines":{"line1":{"text":"PEMERINTAH DAERAH KABUPATEN TULUNGAGUNG","fontWeight":"bold","fontStyle":"normal","fontSize":13,"spacingAfter":0.5},"line2":{"text":"DINAS PENDIDIKAN","fontWeight":"bold","fontStyle":"normal","fontSize":14,"spacingAfter":0.5},"line3":{"text":"SMP NEGERI 4 TULUNGAGUNG","fontWeight":"bold","fontStyle":"normal","fontSize":18,"spacingAfter":0.5},"line4":{"text":"NPSN: 205155498","fontWeight":"normal","fontStyle":"normal","fontSize":11,"spacingAfter":0.5,"secondaryText":"NSS: 201051601080"},"line5":{"text":"JL. KH ABDUL FATAH IV/1 TLP. (0355)322519","fontWeight":"normal","fontStyle":"normal","fontSize":11,"spacingAfter":0.5},"line6":{"text":"T U L U N G A G U N G","fontWeight":"bold","fontStyle":"normal","fontSize":12,"spacingAfter":1.8},"line7":{"text":"LAPORAN PENILAIAN TENGAH SEMESTER GANJIL","fontWeight":"bold","fontStyle":"normal","fontSize":13,"spacingAfter":0.6},"line8":{"text":"TAHUN PELAJARAN 2026 / 2027","fontWeight":"bold","fontStyle":"normal","fontSize":12,"spacingAfter":2.6}},"keySubjects":[{"order":1,"label":"Pendidikan Agama dan Budi Pekerti","sourceSubject":"","enabled":true},{"order":2,"label":"Pendidikan Pancasila","sourceSubject":"","enabled":true},{"order":3,"label":"Bahasa Indonesia","sourceSubject":"","enabled":true},{"order":4,"label":"Matematika","sourceSubject":"","enabled":true},{"order":5,"label":"Ilmu Pengetahuan Alam","sourceSubject":"","enabled":true},{"order":6,"label":"Ilmu Pengetahuan Sosial","sourceSubject":"","enabled":true},{"order":7,"label":"Bahasa Inggris","sourceSubject":"","enabled":true},{"order":8,"label":"Pendidikan Jasmani, Olah Raga dan Kesehatan","sourceSubject":"","enabled":true},{"order":9,"label":"Informatika","sourceSubject":"","enabled":true},{"order":10,"label":"Seni Budaya / Prakarya","sourceSubject":"","enabled":true},{"order":11,"label":"Bahasa Jawa","sourceSubject":"","enabled":true}],"printPage":{"marginTop":9,"marginBottom":9,"marginLeft":14,"marginRight":14,"kopToTitleGap":3.5,"identityFontSize":9,"tableFontSize":9,"identityLeftWidth":52,"identityRowGap":1.2,"identityToTableGap":4,"tableToAbsenceGap":4,"signatureTopGap":4.5,"signatureSpace":10,"principalTopGap":4.8},"semesterSubjectOrder":["PAIBP","PPKN","BIN","BIG","MULOK","MTK","IPA","IPS","PJOK","PSB","INF","PAK"],"semesterPakClassIds":[]}');
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES ('login_settings', '{"schoolName":"SMP NEGERI 4 TULUNGAGUNG","schoolTagline":"RuangKelas — Sistem Kelas Sekolah Digital & Manajemen Akademik","logoUrl":"/assets/images/school_logo_1796660079827.jpg","backgroundUrl":"/assets/images/login_school_bg_1796660080821.jpg","backgroundOpacity":40,"appBackgroundUrl":"/assets/images/login_school_bg_1796660080821.jpg","appBackgroundOpacity":100,"appName":"RuangKelas","websiteLogoUrl":""}');
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES ('auto_backup_settings', '{"enabled":false,"scheduleDay":"everyday","timerHours":0,"timerMinutes":30,"timerSeconds":0,"autoDownloadFile":false,"driveUrl":"","driveFolderId":"1Yf1ufo1kgsUTmIzr50zOpP_CBhDYS9gE","connectionStatus":"disconnected","lastStatusMessage":"Belum terhubung ke URL Drive.","lastCheckedAt":null,"lastBackupAt":null,"lastBackupFileName":"","evidenceDriveUrl":"","evidenceDriveFolderId":"1pva09Oxkjqdni4xorx6DF5vox6Hv3XIf","evidenceConnectionStatus":"disconnected","evidenceLastStatusMessage":"Belum diuji koneksi ke folder Drive bukti kedisiplinan.","evidenceLastCheckedAt":null}');
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES ('tka_custom_subjects', '[{"id":"tka-mat","code":"MAT","name":"Matematika"},{"id":"tka-bin","code":"BIN","name":"Bahasa Indonesia"}]');
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES ('academic_years', '[{"id":"tp-20262027-ganjil","year":"2026/2027","semester":"Ganjil","isActive":true,"description":"Tahun Pelajaran aktif bawaan sistem","createdAt":"2026-12-12T09:58:45.624Z","updatedAt":"2026-12-20T13:14:50.145Z","stats":{"classes":3,"students":18,"homeroomTeachers":3,"absences":3,"grades":8,"disciplineRecords":3,"journals":0,"materials":4}}]');
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES ('active_academic_year_id', '"tp-20262027-ganjil"');
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES ('active_academic_year', '"2026/2027"');
INSERT INTO `app_settings` (`setting_key`, `setting_value`) VALUES ('active_semester', '"Ganjil"');

DROP TABLE IF EXISTS `schedules`;
CREATE TABLE `schedules` (
  `id` varchar(64) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `day` varchar(32) NOT NULL,
  `time_slot` varchar(64) NOT NULL,
  `subject` varchar(160) NOT NULL,
  `teacher_name` varchar(160) DEFAULT NULL,
  `room` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `journals`;
CREATE TABLE `journals` (
  `id` varchar(64) NOT NULL,
  `date` varchar(32) NOT NULL,
  `class_id` varchar(64) NOT NULL,
  `subject` varchar(160) NOT NULL,
  `teacher_name` varchar(160) DEFAULT NULL,
  `hour_number` varchar(64) DEFAULT NULL,
  `topic` text NOT NULL,
  `attendance_summary` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `teaching_modules`;
CREATE TABLE `teaching_modules` (
  `id` varchar(64) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subject` varchar(160) NOT NULL,
  `grade_level` varchar(100) NOT NULL,
  `semester` varchar(32) NOT NULL DEFAULT 'Genap',
  `allocated_hours` varchar(64) DEFAULT NULL,
  `topic` text NOT NULL,
  `learning_objectives` text DEFAULT NULL,
  `pancasila_dimensions` text DEFAULT NULL,
  `learning_model` varchar(160) DEFAULT NULL,
  `activities` text DEFAULT NULL,
  `assessment` text DEFAULT NULL,
  `file_url` text DEFAULT NULL,
  `author_name` varchar(160) DEFAULT NULL,
  `created_at` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `deleted_archive`;
CREATE TABLE `deleted_archive` (
  `id` varchar(64) NOT NULL,
  `entity_type` varchar(64) NOT NULL,
  `category_label` varchar(64) NOT NULL,
  `title` varchar(255) NOT NULL,
  `detail` text DEFAULT NULL,
  `item_count` int(11) NOT NULL DEFAULT 1,
  `payload_json` longtext NOT NULL,
  `deleted_by` varchar(128) DEFAULT NULL,
  `deleted_at` varchar(64) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `online_presence`;
CREATE TABLE `online_presence` (
  `session_id` varchar(64) NOT NULL,
  `portal` varchar(16) NOT NULL,
  `user_id` varchar(64) NOT NULL,
  `username` varchar(64) DEFAULT '',
  `name` varchar(160) NOT NULL,
  `role` varchar(32) NOT NULL,
  `class_name` varchar(120) DEFAULT '',
  `active_menu_label` varchar(120) DEFAULT '',
  `ip_address` varchar(64) DEFAULT '',
  `logged_in_at` int(11) DEFAULT NULL,
  `last_seen` int(11) NOT NULL,
  PRIMARY KEY (`session_id`),
  KEY `idx_last_seen` (`last_seen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

DROP TABLE IF EXISTS `presence_daily_history`;
CREATE TABLE `presence_daily_history` (
  `id` varchar(191) NOT NULL,
  `history_date` varchar(16) NOT NULL,
  `account_key` varchar(180) NOT NULL,
  `portal` varchar(16) NOT NULL,
  `user_id` varchar(64) DEFAULT '',
  `username` varchar(64) DEFAULT '',
  `name` varchar(160) NOT NULL,
  `role` varchar(32) NOT NULL,
  `class_name` varchar(120) DEFAULT '',
  `last_menu_label` varchar(120) DEFAULT '',
  `first_login_at` int(11) NOT NULL,
  `last_seen_at` int(11) NOT NULL,
  `last_accounted_at` int(11) NOT NULL,
  `active_seconds` int(11) NOT NULL DEFAULT 0,
  `login_count` int(11) NOT NULL DEFAULT 1,
  `last_session_id` varchar(64) DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_history_date` (`history_date`),
  KEY `idx_last_seen_at` (`last_seen_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('d8d7bf1a78ea66c8d04af721bf0b7be38988c1b4', '2026-12-17', 'staff::usr-1::administrator sistem::admin::', 'staff', 'usr-1', 'admin', 'Administrator Sistem', 'admin', '', 'Daftar Akun Aktif', 1797501789, 1797502456, 1797502456, 536, 2, 'sid-8a237114-c14d-4253-aaf0-80c3dd5685e2');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('79649a8eec2e3bcd81b99fbf826076c983554d5c', '2026-12-17', 'staff::usr-2::ahmad fauzi, m.si.::guru::', 'staff', 'usr-2', 'guru', 'Ahmad Fauzi, M.Si.', 'guru', '', 'Dashboard', 1797501871, 1797502306, 1797502306, 66, 2, 'sid-8a237114-c14d-4253-aaf0-80c3dd5685e2');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('cef01171e74eb21d48007967d1faf9edf45d5e74', '2026-12-17', 'staff::usr-4::sekretaris kelas::sekretaris::', 'staff', 'usr-4', 'sekretaris', 'Sekretaris Kelas', 'sekretaris', '', 'Dashboard', 1797502309, 1797502315, 1797502315, 6, 1, 'sid-8a237114-c14d-4253-aaf0-80c3dd5685e2');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('1a00292522fd44c533cd639d9f540ad85652c49b', '2026-12-18', 'staff::usr-1::administrator sistem::admin::', 'staff', 'usr-1', 'admin', 'Administrator Sistem', 'admin', '', 'Catat Pelanggaran Siswa', 1797567837, 1797589253, 1797589253, 1147, 3, 'sid-1402d1b9-601d-46af-975a-d59066bb0031');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('8c4ec161614d6e8c9dc22261b74ac9780fc9fdfc', '2026-12-19', 'staff::usr-1::administrator sistem::admin::', 'staff', 'usr-1', 'admin', 'Administrator Sistem', 'admin', '', 'Bank Soal', 1797687965, 1797697017, 1797697017, 534, 4, 'sid-80f45f05-8561-43e6-9ecf-a8cbd033fd04');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('14738286665c98e4bb8db8600b46462ad75b9b20', '2026-12-20', 'staff::usr-1::administrator sistem::admin::', 'staff', 'usr-1', 'admin', 'Administrator Sistem', 'admin', '', 'Backup & Restore', 1797726621, 1797785996, 1797785996, 9962, 17, 'sid-4d81cab1-cb75-4a27-bf61-0991e21c8f7c');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('71ba37347c9114705f455d9350e351923ecce9d7', '2026-12-21', 'staff::usr-1::administrator sistem::admin::', 'staff', 'usr-1', 'admin', 'Administrator Sistem', 'admin', '', 'Portal Ujian Siswa', 1797854705, 1797871335, 1797871335, 2252, 5, 'sid-2591546e-f22c-463a-b0db-cbce17870e33');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('b0b82cd0b3ed7c198d6eed2a7993f1407eeeb5d1', '2026-12-20', 'student::portal-siswa-stu-tps2f9-856b::adilla restyana putri::siswa::8a', 'student', 'portal-siswa-stu-tps2f9-856b', '11839', 'Adilla Restyana Putri', 'siswa', '8A', 'Ujian CBT / Portal Ujian Siswa', 1797782779, 1797783325, 1797783325, 457, 2, 'sid-2dc40600-93f6-41a1-ac8b-27659940d0a5');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('aeb072969135e01be39197575433d5b99660caad', '2026-12-20', 'student::usr-tpzg6n-c65a::portal peserta didik · 8a::siswa::8a', 'student', 'usr-tpzg6n-c65a', 'siswa_8A', 'Portal Peserta Didik · 8A', 'siswa', '8A', 'Dashboard', 1797782734, 1797782763, 1797782763, 29, 1, 'sid-2dc40600-93f6-41a1-ac8b-27659940d0a5');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('481ed095f6fc6f353aa655c7e89074d88cb7b5f4', '2026-12-20', 'staff::usr-2::admin guru::guru::', 'staff', 'usr-2', 'guru', 'Admin Guru', 'guru', '', 'Mata Pelajaran', 1797760713, 1797761048, 1797761048, 335, 1, 'sid-161d58c8-31b1-4051-90ad-85d4ce415b21');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('e59b6a81c838869a127d442bbd8e511fce720371', '2026-12-20', 'student::usr-tpzdov-4717::portal peserta didik · 7a::siswa::7a', 'student', 'usr-tpzdov-4717', 'siswa_7A', 'Portal Peserta Didik · 7A', 'siswa', '7A', 'Dashboard', 1797745678, 1797760638, 1797760638, 98, 2, 'sid-161d58c8-31b1-4051-90ad-85d4ce415b21');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('2f432622bb6cfc5dc39efc7fc303ecb54e927456', '2026-12-20', 'student::portal-siswa-stu-tps1wr-50ac::cinta rahmadani::siswa::7a', 'student', 'portal-siswa-stu-tps1wr-50ac', '12177', 'Cinta Rahmadani', 'siswa', '7A', 'Portal Ujian Siswa', 1797745708, 1797745728, 1797745728, 20, 1, 'sid-8c7706d6-f09e-4648-842e-54f57b1ce8f0');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('727c899648e7303102404fa2d75667a701d80ad3', '2026-12-22', 'staff::usr-1::administrator sistem::admin::', 'staff', 'usr-1', 'admin', 'Administrator Sistem', 'admin', '', 'File Pendukung Soal', 1797875412, 1797957413, 1797957413, 454, 4, 'sid-ef80a0e7-5a46-49b5-b004-4265c7d16c0d');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('df96dded3027b0e4e2f09c3d08e6782ee2f39538', '2026-12-23', 'staff::usr-1::administrator sistem::admin::', 'staff', 'usr-1', 'admin', 'Administrator Sistem', 'admin', '', 'Dashboard', 1798023793, 1798030816, 1798030816, 500, 2, 'sid-31960236-ab8a-4cad-a414-2944ed87446d');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('daf4b6a8b8d20ce0e18ce5de72ab29baa6529e3f', '2026-12-23', 'student::portal-siswa-stu-04::dimas aditya nugroho::siswa::x-a merdeka', 'student', 'portal-siswa-stu-04', '20261004', 'Dimas Aditya Nugroho', 'siswa', 'X-A Merdeka', 'Dashboard', 1798026761, 1798026766, 1798026766, 4, 1, 'sid-31960236-ab8a-4cad-a414-2944ed87446d');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('3ec11f212c866ec619c8a7d43c69ab0992228a0f', '2026-12-25', 'staff::usr-1::administrator sistem::admin::', 'staff', 'usr-1', 'admin', 'Administrator Sistem', 'admin', '', 'Dashboard', 1798133853, 1798181290, 1798181290, 1055, 10, 'sid-cfcd1038-4b31-4534-af8d-254dd7adf7a3');
INSERT INTO `presence_daily_history` (`id`, `history_date`, `account_key`, `portal`, `user_id`, `username`, `name`, `role`, `class_name`, `last_menu_label`, `first_login_at`, `last_seen_at`, `last_accounted_at`, `active_seconds`, `login_count`, `last_session_id`) VALUES ('eb2960950f9dce55bd13ac57964671fc10e382c2', '2026-12-25', 'staff::usr-2::ahmad fauzi, m.si.::guru::', 'staff', 'usr-2', 'guru', 'Ahmad Fauzi, M.Si.', 'guru', '', 'Dashboard', 1798133920, 1798133949, 1798133949, 27, 1, 'sid-df37ad0d-cea2-4a79-82f8-806c5ebd3426');

DROP TABLE IF EXISTS `cbt_admin`;
CREATE TABLE `cbt_admin` (
  `Urut` double DEFAULT NULL,
  `XSekolah` longtext DEFAULT NULL,
  `XTingkat` longtext DEFAULT NULL,
  `XIp` longtext DEFAULT NULL,
  `XAlamat` longtext DEFAULT NULL,
  `XTelp` longtext DEFAULT NULL,
  `XFax` longtext DEFAULT NULL,
  `XEmail` longtext DEFAULT NULL,
  `XWeb` longtext DEFAULT NULL,
  `XLogo` longtext DEFAULT NULL,
  `XBanner` longtext DEFAULT NULL,
  `XKepSek` longtext DEFAULT NULL,
  `XAdmin` longtext DEFAULT NULL,
  `XPicAdmin` longtext DEFAULT NULL,
  `XWarna` longtext DEFAULT NULL,
  `XStatus` longtext DEFAULT NULL,
  `XKodeSekolah` longtext DEFAULT NULL,
  `XNIPKepsek` longtext DEFAULT NULL,
  `XNIPAdmin` longtext DEFAULT NULL,
  `XPengawas` longtext DEFAULT NULL,
  `XNIPPengawas` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_admin` (`Urut`, `XSekolah`, `XTingkat`, `XIp`, `XAlamat`, `XTelp`, `XFax`, `XEmail`, `XWeb`, `XLogo`, `XBanner`, `XKepSek`, `XAdmin`, `XPicAdmin`, `XWarna`, `XStatus`, `XKodeSekolah`, `XNIPKepsek`, `XNIPAdmin`, `XPengawas`, `XNIPPengawas`) VALUES (2, 'SMP NEGERI 4 TULUNGAGUNG', 'SMP', '127.0.0.1', 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519', '081615555611', '-', 'www.tuwagapat.com', 'www.tuwagapat.com', '/assets/images/school_logo_1796660079827.jpg', 'logo.png', 'Drs. Hendra Wijaya, M.Pd.', 'abizayra', '15541974_1211472018934821_4807101813906355199_n.png', 'ffca01', '1', '205155498', '197108141998021003', '3333333333', '', '');

DROP TABLE IF EXISTS `cbt_user`;
CREATE TABLE `cbt_user` (
  `Urut` double DEFAULT NULL,
  `Username` longtext DEFAULT NULL,
  `Password` longtext DEFAULT NULL,
  `NIP` longtext DEFAULT NULL,
  `Nama` longtext DEFAULT NULL,
  `HP` longtext DEFAULT NULL,
  `FacebookID` longtext DEFAULT NULL,
  `login` double DEFAULT NULL,
  `Status` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_user` (`Urut`, `Username`, `Password`, `NIP`, `Nama`, `HP`, `FacebookID`, `login`, `Status`) VALUES (1, 'admin', 'admin', '', 'Administrator CBT', '', '', 1, '1');
INSERT INTO `cbt_user` (`Urut`, `Username`, `Password`, `NIP`, `Nama`, `HP`, `FacebookID`, `login`, `Status`) VALUES (2, 'guru', 'guru', '', 'Guru Utama', '', '', 0, '1');
INSERT INTO `cbt_user` (`Urut`, `Username`, `Password`, `NIP`, `Nama`, `HP`, `FacebookID`, `login`, `Status`) VALUES (4, 'guru1', 'guru1', '', 'Guru ke 2', '', '', 0, '1');

DROP TABLE IF EXISTS `cbt_setid`;
CREATE TABLE `cbt_setid` (
  `Urut` double DEFAULT NULL,
  `XKodeAY` longtext DEFAULT NULL,
  `XNamaAY` longtext DEFAULT NULL,
  `XStatus` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_setid` (`Urut`, `XKodeAY`, `XNamaAY`, `XStatus`) VALUES (1, 'BEE2015/16', 'Tahun Ajaran 2015/2016', '0');
INSERT INTO `cbt_setid` (`Urut`, `XKodeAY`, `XNamaAY`, `XStatus`) VALUES (2, 'BEE2016/17', 'Tahun Ajaran 2016/2017', '0');
INSERT INTO `cbt_setid` (`Urut`, `XKodeAY`, `XNamaAY`, `XStatus`) VALUES (3, '2016/2017', 'Tahun Ajaran 2016/2017', '1');

DROP TABLE IF EXISTS `cbt_tes`;
CREATE TABLE `cbt_tes` (
  `Urut` double DEFAULT NULL,
  `XKodeUjian` longtext DEFAULT NULL,
  `XNamaUjian` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_tes` (`Urut`, `XKodeUjian`, `XNamaUjian`) VALUES (1, 'UH', 'Ulangan Harian');
INSERT INTO `cbt_tes` (`Urut`, `XKodeUjian`, `XNamaUjian`) VALUES (2, 'UTS', 'Ujian Tengah Semester');
INSERT INTO `cbt_tes` (`Urut`, `XKodeUjian`, `XNamaUjian`) VALUES (3, 'UAS', 'Ujian Akhir Semester');
INSERT INTO `cbt_tes` (`Urut`, `XKodeUjian`, `XNamaUjian`) VALUES (4, 'TO1', 'Try Out I');
INSERT INTO `cbt_tes` (`Urut`, `XKodeUjian`, `XNamaUjian`) VALUES (5, 'TO2', 'Try Out II');
INSERT INTO `cbt_tes` (`Urut`, `XKodeUjian`, `XNamaUjian`) VALUES (6, 'TO3', 'Try Out III');
INSERT INTO `cbt_tes` (`Urut`, `XKodeUjian`, `XNamaUjian`) VALUES (7, 'TO4', 'Try Out IV');
INSERT INTO `cbt_tes` (`Urut`, `XKodeUjian`, `XNamaUjian`) VALUES (8, 'TO5', 'Try Out V');

DROP TABLE IF EXISTS `server_sekolah`;
CREATE TABLE `server_sekolah` (
  `Urut` double DEFAULT NULL,
  `XServerId` longtext DEFAULT NULL,
  `XServerName` longtext DEFAULT NULL,
  `XSekolah` longtext DEFAULT NULL,
  `XIPSekolah` longtext DEFAULT NULL,
  `XStatus` longtext DEFAULT NULL,
  `XSN` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `server_sekolah` (`Urut`, `XServerId`, `XServerName`, `XSekolah`, `XIPSekolah`, `XStatus`, `XSN`) VALUES (1, 'P0511161', 'BSMART', 'SMA BEESMART', '115.178.237.179', '1', '');

DROP TABLE IF EXISTS `cbt_kelas`;
CREATE TABLE `cbt_kelas` (
  `Urut` double DEFAULT NULL,
  `XKodeLevel` longtext DEFAULT NULL,
  `XNamaKelas` longtext DEFAULT NULL,
  `XKodeJurusan` longtext DEFAULT NULL,
  `XKodeKelas` longtext DEFAULT NULL,
  `XStatusKelas` longtext DEFAULT NULL,
  `XKodeSekolah` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_kelas` (`Urut`, `XKodeLevel`, `XNamaKelas`, `XKodeJurusan`, `XKodeKelas`, `XStatusKelas`, `XKodeSekolah`) VALUES (1, 'Kelas X', 'X-A Merdeka', 'UMUM', 'X-A Merdeka', '1', '205155498');
INSERT INTO `cbt_kelas` (`Urut`, `XKodeLevel`, `XNamaKelas`, `XKodeJurusan`, `XKodeKelas`, `XStatusKelas`, `XKodeSekolah`) VALUES (2, 'Kelas X', 'X-B Merdeka', 'UMUM', 'X-B Merdeka', '1', '205155498');
INSERT INTO `cbt_kelas` (`Urut`, `XKodeLevel`, `XNamaKelas`, `XKodeJurusan`, `XKodeKelas`, `XStatusKelas`, `XKodeSekolah`) VALUES (3, 'Kelas XI', 'XI-IPA 1', 'UMUM', 'XI-IPA 1', '1', '205155498');

DROP TABLE IF EXISTS `cbt_mapel`;
CREATE TABLE `cbt_mapel` (
  `Urut` double DEFAULT NULL,
  `XKodeKelas` longtext DEFAULT NULL,
  `XKodeMapel` longtext DEFAULT NULL,
  `XNamaMapel` longtext DEFAULT NULL,
  `XPersenUH` double DEFAULT NULL,
  `XPersenUTS` double DEFAULT NULL,
  `XPersenUAS` double DEFAULT NULL,
  `XKKM` double DEFAULT NULL,
  `XMapelAgama` longtext DEFAULT NULL,
  `XKodeSekolah` longtext DEFAULT NULL,
  `XTglBuat` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_mapel` (`Urut`, `XKodeKelas`, `XKodeMapel`, `XNamaMapel`, `XPersenUH`, `XPersenUTS`, `XPersenUAS`, `XKKM`, `XMapelAgama`, `XKodeSekolah`, `XTglBuat`) VALUES (1, 'ALL', 'MAT-01', 'Matematika', 70, 10, 20, 75, 'N', '205155498', '2026-12-25');
INSERT INTO `cbt_mapel` (`Urut`, `XKodeKelas`, `XKodeMapel`, `XNamaMapel`, `XPersenUH`, `XPersenUTS`, `XPersenUAS`, `XKKM`, `XMapelAgama`, `XKodeSekolah`, `XTglBuat`) VALUES (2, 'ALL', 'BIN-02', 'Bahasa Indonesia', 70, 10, 20, 75, 'N', '205155498', '2026-12-25');
INSERT INTO `cbt_mapel` (`Urut`, `XKodeKelas`, `XKodeMapel`, `XNamaMapel`, `XPersenUH`, `XPersenUTS`, `XPersenUAS`, `XKKM`, `XMapelAgama`, `XKodeSekolah`, `XTglBuat`) VALUES (3, 'ALL', 'IPA-03', 'IPA Terpadu', 70, 10, 20, 75, 'N', '205155498', '2026-12-25');
INSERT INTO `cbt_mapel` (`Urut`, `XKodeKelas`, `XKodeMapel`, `XNamaMapel`, `XPersenUH`, `XPersenUTS`, `XPersenUAS`, `XKKM`, `XMapelAgama`, `XKodeSekolah`, `XTglBuat`) VALUES (4, 'ALL', 'BIG-04', 'Bahasa Inggris', 70, 10, 20, 75, 'N', '205155498', '2026-12-25');
INSERT INTO `cbt_mapel` (`Urut`, `XKodeKelas`, `XKodeMapel`, `XNamaMapel`, `XPersenUH`, `XPersenUTS`, `XPersenUAS`, `XKKM`, `XMapelAgama`, `XKodeSekolah`, `XTglBuat`) VALUES (5, 'ALL', 'INF-05', 'Informatika', 70, 10, 20, 75, 'N', '205155498', '2026-12-25');

DROP TABLE IF EXISTS `cbt_siswa`;
CREATE TABLE `cbt_siswa` (
  `Urut` double DEFAULT NULL,
  `XNomerUjian` longtext DEFAULT NULL,
  `XNIK` longtext DEFAULT NULL,
  `XKodeJurusan` longtext DEFAULT NULL,
  `XNamaSiswa` longtext DEFAULT NULL,
  `XKodeKelas` longtext DEFAULT NULL,
  `XKodeLevel` longtext DEFAULT NULL,
  `XJenisKelamin` longtext DEFAULT NULL,
  `XPassword` longtext DEFAULT NULL,
  `XFoto` longtext DEFAULT NULL,
  `XAgama` longtext DEFAULT NULL,
  `XSetId` longtext DEFAULT NULL,
  `XSesi` double DEFAULT NULL,
  `XRuang` longtext DEFAULT NULL,
  `XKodeSekolah` longtext DEFAULT NULL,
  `XPilihan` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (1, '20261001', '20261001', 'UMUM', 'Aisyah Putri Maharani', 'X-A Merdeka', 'Kelas X', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (2, '20261002', '20261002', 'UMUM', 'Bagas Pratama Wijaya', 'X-A Merdeka', 'Kelas X', 'L', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (3, '20261003', '20261003', 'UMUM', 'Citra Lestari Handayani', 'X-A Merdeka', 'Kelas X', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (4, '20261004', '20261004', 'UMUM', 'Dimas Aditya Nugroho', 'X-A Merdeka', 'Kelas X', 'L', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (5, '20261005', '20261005', 'UMUM', 'Eka Rahmawati', 'X-A Merdeka', 'Kelas X', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (6, '20261006', '20261006', 'UMUM', 'Fajar Ramadhan', 'X-A Merdeka', 'Kelas X', 'L', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (7, '20261007', '20261007', 'UMUM', 'Gita Puspita Sari', 'X-A Merdeka', 'Kelas X', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (8, '20261008', '20261008', 'UMUM', 'Hendra Kusuma', 'X-A Merdeka', 'Kelas X', 'L', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (9, '20261009', '20261009', 'UMUM', 'Intan Permata', 'X-B Merdeka', 'Kelas X', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (10, '20261010', '20261010', 'UMUM', 'Joko Susilo', 'X-B Merdeka', 'Kelas X', 'L', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (11, '20261011', '20261011', 'UMUM', 'Kartika Ayuningtyas', 'X-B Merdeka', 'Kelas X', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (12, '20261012', '20261012', 'UMUM', 'Lutfi Hakim', 'X-B Merdeka', 'Kelas X', 'L', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (13, '20261013', '20261013', 'UMUM', 'Mutiara Azzahra', 'X-B Merdeka', 'Kelas X', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (14, '20252001', '20252001', 'UMUM', 'Nadia Safitri', 'XI-IPA 1', 'Kelas XI', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (15, '20252002', '20252002', 'UMUM', 'Oki Setiawan', 'XI-IPA 1', 'Kelas XI', 'L', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (16, '20252003', '20252003', 'UMUM', 'Putri Wulandari', 'XI-IPA 1', 'Kelas XI', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (17, '20252004', '20252004', 'UMUM', 'Rizky Maulana', 'XI-IPA 1', 'Kelas XI', 'L', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');
INSERT INTO `cbt_siswa` (`Urut`, `XNomerUjian`, `XNIK`, `XKodeJurusan`, `XNamaSiswa`, `XKodeKelas`, `XKodeLevel`, `XJenisKelamin`, `XPassword`, `XFoto`, `XAgama`, `XSetId`, `XSesi`, `XRuang`, `XKodeSekolah`, `XPilihan`) VALUES (18, '20252005', '20252005', 'UMUM', 'Salsa Bila Khairunnisa', 'XI-IPA 1', 'Kelas XI', 'P', '123456', 'nouser.png', 'ISLAM', '2026/2027', 1, 'RUANG-1', '205155498', '');

DROP TABLE IF EXISTS `cbt_paketsoal`;
CREATE TABLE `cbt_paketsoal` (
  `Urut` double DEFAULT NULL,
  `XKodeKelas` longtext DEFAULT NULL,
  `XLevel` longtext DEFAULT NULL,
  `XKodeJurusan` longtext DEFAULT NULL,
  `XKodeMapel` longtext DEFAULT NULL,
  `XPaketSoal` longtext DEFAULT NULL,
  `XSesi` double DEFAULT NULL,
  `XJenisSoal` double DEFAULT NULL,
  `XPilGanda` double DEFAULT NULL,
  `XEsai` double DEFAULT NULL,
  `XPersenPil` double DEFAULT NULL,
  `XPersenEsai` double DEFAULT NULL,
  `XKodeSoal` longtext DEFAULT NULL,
  `XJumPilihan` double DEFAULT NULL,
  `XJumSoal` double DEFAULT NULL,
  `JumUjian` double DEFAULT NULL,
  `XAcakSoal` longtext DEFAULT NULL,
  `XGuru` longtext DEFAULT NULL,
  `XSetId` longtext DEFAULT NULL,
  `XSemua` longtext DEFAULT NULL,
  `XStatusSoal` longtext DEFAULT NULL,
  `XTglBuat` longtext DEFAULT NULL,
  `XKodeSekolah` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_paketsoal` (`Urut`, `XKodeKelas`, `XLevel`, `XKodeJurusan`, `XKodeMapel`, `XPaketSoal`, `XSesi`, `XJenisSoal`, `XPilGanda`, `XEsai`, `XPersenPil`, `XPersenEsai`, `XKodeSoal`, `XJumPilihan`, `XJumSoal`, `JumUjian`, `XAcakSoal`, `XGuru`, `XSetId`, `XSemua`, `XStatusSoal`, `XTglBuat`, `XKodeSekolah`) VALUES (1, 'ALL', 'XI', 'ALL', 'XGAL3', 'Paket Template Bahasa Inggris (bee_soal_temp.xls)', 1, 1, 6, 5, 70, 30, 'BING-XI-01', 4, 11, 11, 'Y', 'admin', '2016/2017', 'Y', 'Y', '2026-12-19', 'P9999991');

DROP TABLE IF EXISTS `cbt_soal`;
CREATE TABLE `cbt_soal` (
  `Urut` double DEFAULT NULL,
  `XKodeMapel` longtext DEFAULT NULL,
  `XKodeSoal` longtext DEFAULT NULL,
  `XJenisSoal` double DEFAULT NULL,
  `XKodeKelas` longtext DEFAULT NULL,
  `XLevel` longtext DEFAULT NULL,
  `XNomerSoal` double DEFAULT NULL,
  `XRagu` longtext DEFAULT NULL,
  `XTanya` longtext DEFAULT NULL,
  `XAudioTanya` longtext DEFAULT NULL,
  `XVideoTanya` longtext DEFAULT NULL,
  `XGambarTanya` longtext DEFAULT NULL,
  `XJawab1` longtext DEFAULT NULL,
  `XJawab2` longtext DEFAULT NULL,
  `XJawab3` longtext DEFAULT NULL,
  `XJawab4` longtext DEFAULT NULL,
  `XJawab5` longtext DEFAULT NULL,
  `XGambarJawab1` longtext DEFAULT NULL,
  `XGambarJawab2` longtext DEFAULT NULL,
  `XGambarJawab3` longtext DEFAULT NULL,
  `XGambarJawab4` longtext DEFAULT NULL,
  `XGambarJawab5` longtext DEFAULT NULL,
  `XKunciJawaban` longtext DEFAULT NULL,
  `XKategori` double DEFAULT NULL,
  `XAcakSoal` longtext DEFAULT NULL,
  `XAcakOpsi` longtext DEFAULT NULL,
  `XAgama` longtext DEFAULT NULL,
  `XKodeSekolah` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (1, 'XGAL3', 'BING-XI-01', 1, 'ALL', 'XI', 1, '', 'Where did Ifa and her mother plan to go?', '', '', 'soal1.jpg', 'Bandung', 'Bunaken', 'Surabaya', 'Kupang', '', '', '', '', '', '', '2', 1, 'T', 'T', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (2, 'XGAL3', 'BING-XI-01', 1, 'ALL', 'XI', 2, '', '"Sorry that we have to cancel our trip to Bunaken next month." The underlined word is closest in meaning to ....', '', 'angrybirds.mp4', '', 'Expedition', 'Adventure', 'Cruise', 'Tour', '', '', '', '', '', '', '4', 2, 'T', 'T', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (3, 'XGAL3', 'BING-XI-01', 1, 'ALL', 'XI', 3, '', 'Visitors will possibly choose IKONYO Grand Hotel because ....', '', '', 'soal1.png', 'it gives them airline ticket discount', 'it is the only hotel down town', 'it is promoted on the Internet', 'it offers good facilities', '', '', '', '', '', '', '4', 3, 'T', 'Y', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (4, 'XGAL3', 'BING-XI-01', 1, 'ALL', 'XI', 4, '', 'What is the conclusion taken from the advertisement?', 'smalistening.mp3', '', '', 'there is a minimarket at the hotel', 'parents with small children should pay more', 'we can hold a wedding party at IKONYO Hotel', 'certain food are available in the restaurants', '', '', '', '', '', '', '4', 1, 'A', 'T', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (5, 'XGAL3', 'BING-XI-01', 1, 'ALL', 'XI', 5, '', 'According to the text, 23 March is commemorated\'s ...', '', '', 'soal1.jpg', 'Choir Day anniversary', 'the school\'s principal birthday', 'the school anniversary', 'Ms. Andini\'s special day', '', '', '', '', '', '', '3', 2, 'A', 'Y', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (6, 'XGAL3', 'BING-XI-01', 1, 'ALL', 'XI', 6, '', 'To whom should we meet to get the detailed information?', '', '', '', 'The principal', 'Ms. Andini', 'The winning team', 'The students of SMP Bintang Kejora', '', '', '', '', '', '', '2', 3, 'A', 'T', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (7, 'XGAL3', 'BING-XI-01', 2, 'ALL', 'XI', 56, '', 'Soal Esai 1', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 1, 'A', 'T', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (8, 'XGAL3', 'BING-XI-01', 2, 'ALL', 'XI', 57, '', 'Soal Esai 2', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 2, 'A', 'T', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (9, 'XGAL3', 'BING-XI-01', 2, 'ALL', 'XI', 58, '', 'Soal Esai 3', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 3, 'A', 'T', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (10, 'XGAL3', 'BING-XI-01', 2, 'ALL', 'XI', 59, '', 'Soal Esai 4', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 1, 'A', 'T', '', 'P9999991');
INSERT INTO `cbt_soal` (`Urut`, `XKodeMapel`, `XKodeSoal`, `XJenisSoal`, `XKodeKelas`, `XLevel`, `XNomerSoal`, `XRagu`, `XTanya`, `XAudioTanya`, `XVideoTanya`, `XGambarTanya`, `XJawab1`, `XJawab2`, `XJawab3`, `XJawab4`, `XJawab5`, `XGambarJawab1`, `XGambarJawab2`, `XGambarJawab3`, `XGambarJawab4`, `XGambarJawab5`, `XKunciJawaban`, `XKategori`, `XAcakSoal`, `XAcakOpsi`, `XAgama`, `XKodeSekolah`) VALUES (11, 'XGAL3', 'BING-XI-01', 2, 'ALL', 'XI', 60, '', 'Soal Esai 5', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 2, 'A', 'T', '', 'P9999991');

DROP TABLE IF EXISTS `cbt_tugas`;
CREATE TABLE `cbt_tugas` (
  `Urut` double DEFAULT NULL,
  `XLevel` longtext DEFAULT NULL,
  `XNIK` longtext DEFAULT NULL,
  `XKodeMapel` longtext DEFAULT NULL,
  `XKodeKelas` longtext DEFAULT NULL,
  `XKodeJurusan` longtext DEFAULT NULL,
  `XSemester` double DEFAULT NULL,
  `XSetId` longtext DEFAULT NULL,
  `XNilaiTugas` double DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_tugas` (`Urut`, `XLevel`, `XNIK`, `XKodeMapel`, `XKodeKelas`, `XKodeJurusan`, `XSemester`, `XSetId`, `XNilaiTugas`) VALUES (1, 'SMU', 'SMK01001', 'XGAL1', 'X', 'IPA', 1, '2016/2017', 70);

DROP TABLE IF EXISTS `cbt_ujian`;
CREATE TABLE `cbt_ujian` (
  `Urut` double DEFAULT NULL,
  `XKodeUjian` longtext DEFAULT NULL,
  `XSemester` double DEFAULT NULL,
  `XLevel` longtext DEFAULT NULL,
  `XKodeKelas` longtext DEFAULT NULL,
  `XKodeJurusan` longtext DEFAULT NULL,
  `XKodeMapel` longtext DEFAULT NULL,
  `XKodeSoal` longtext DEFAULT NULL,
  `XLambat` longtext DEFAULT NULL,
  `XJumPilihan` double DEFAULT NULL,
  `XJumSoal` double DEFAULT NULL,
  `XPilGanda` double DEFAULT NULL,
  `XEsai` double DEFAULT NULL,
  `XAcakSoal` longtext DEFAULT NULL,
  `XTglUjian` longtext DEFAULT NULL,
  `XJamUjian` longtext DEFAULT NULL,
  `XBatasMasuk` longtext DEFAULT NULL,
  `XSisaWaktu` longtext DEFAULT NULL,
  `XLamaUjian` longtext DEFAULT NULL,
  `XIdleTime` double DEFAULT NULL,
  `XTokenUjian` longtext DEFAULT NULL,
  `XGuru` longtext DEFAULT NULL,
  `XTglBuat` longtext DEFAULT NULL,
  `XSetId` longtext DEFAULT NULL,
  `XStatusUjian` longtext DEFAULT NULL,
  `XPengawas` longtext DEFAULT NULL,
  `XNIPPengawas` longtext DEFAULT NULL,
  `XSesi` double DEFAULT NULL,
  `XKodeSekolah` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_ujian` (`Urut`, `XKodeUjian`, `XSemester`, `XLevel`, `XKodeKelas`, `XKodeJurusan`, `XKodeMapel`, `XKodeSoal`, `XLambat`, `XJumPilihan`, `XJumSoal`, `XPilGanda`, `XEsai`, `XAcakSoal`, `XTglUjian`, `XJamUjian`, `XBatasMasuk`, `XSisaWaktu`, `XLamaUjian`, `XIdleTime`, `XTokenUjian`, `XGuru`, `XTglBuat`, `XSetId`, `XStatusUjian`, `XPengawas`, `XNIPPengawas`, `XSesi`, `XKodeSekolah`) VALUES (1, 'UH', 1, 'XI', 'ALL', 'ALL', 'XGAL3', 'BING-XI-01', '0', 4, 11, 6, 5, 'Y', '2026-12-19', '07:00:00', '23:59:00', '01:00:00', '01:00:00', 0, 'ZQIFG', 'admin', '2026-12-19', '2016/2017', '1', 'Sigit Hariono', '99999999999', 1, 'P9999991');

DROP TABLE IF EXISTS `cbt_siswa_ujian`;
CREATE TABLE `cbt_siswa_ujian` (
  `Urut` double DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt_jawaban`;
CREATE TABLE `cbt_jawaban` (
  `Urut` double DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt_nilai`;
CREATE TABLE `cbt_nilai` (
  `Urut` double DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt_upload_file`;
CREATE TABLE `cbt_upload_file` (
  `Urut` double DEFAULT NULL,
  `XNamaFile` longtext DEFAULT NULL,
  `XFolder` longtext DEFAULT NULL,
  `XCreated` longtext DEFAULT NULL,
  KEY `idx_urut` (`Urut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt_upload_file` (`Urut`, `XNamaFile`, `XFolder`, `XCreated`) VALUES (1, 'smalistening.mp3', 'audio', '2026-12-19');
INSERT INTO `cbt_upload_file` (`Urut`, `XNamaFile`, `XFolder`, `XCreated`) VALUES (2, 'soal1.jpg', 'pictures', '2026-12-19');
INSERT INTO `cbt_upload_file` (`Urut`, `XNamaFile`, `XFolder`, `XCreated`) VALUES (3, 'soal1.png', 'pictures', '2026-12-19');
INSERT INTO `cbt_upload_file` (`Urut`, `XNamaFile`, `XFolder`, `XCreated`) VALUES (4, 'angrybirds.mp4', 'video', '2026-12-19');

-- =========================================
-- Modul Ujian CBT 2 (Prefix: cbt2_)
-- =========================================

DROP TABLE IF EXISTS `cbt2_setting`;
CREATE TABLE `cbt2_setting` (
  `id_setting` double DEFAULT NULL,
  `kode_sekolah` longtext DEFAULT NULL,
  `sekolah` longtext DEFAULT NULL,
  `npsn` longtext DEFAULT NULL,
  `nss` longtext DEFAULT NULL,
  `jenjang` double DEFAULT NULL,
  `kepsek` longtext DEFAULT NULL,
  `nip` longtext DEFAULT NULL,
  `tanda_tangan` longtext DEFAULT NULL,
  `alamat` longtext DEFAULT NULL,
  `desa` longtext DEFAULT NULL,
  `kecamatan` longtext DEFAULT NULL,
  `kota` longtext DEFAULT NULL,
  `provinsi` longtext DEFAULT NULL,
  `kode_pos` double DEFAULT NULL,
  `telp` longtext DEFAULT NULL,
  `fax` longtext DEFAULT NULL,
  `web` longtext DEFAULT NULL,
  `email` longtext DEFAULT NULL,
  `nama_aplikasi` longtext DEFAULT NULL,
  `logo_kanan` longtext DEFAULT NULL,
  `logo_kiri` longtext DEFAULT NULL,
  `versi` longtext DEFAULT NULL,
  `ip_server` longtext DEFAULT NULL,
  `waktu` longtext DEFAULT NULL,
  `server` longtext DEFAULT NULL,
  `id_server` longtext DEFAULT NULL,
  `sekolah_id` longtext DEFAULT NULL,
  `db_versi` longtext DEFAULT NULL,
  `satuan_pendidikan` longtext DEFAULT NULL,
  `cbt_only` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_setting` (`id_setting`, `kode_sekolah`, `sekolah`, `npsn`, `nss`, `jenjang`, `kepsek`, `nip`, `tanda_tangan`, `alamat`, `desa`, `kecamatan`, `kota`, `provinsi`, `kode_pos`, `telp`, `fax`, `web`, `email`, `nama_aplikasi`, `logo_kanan`, `logo_kiri`, `versi`, `ip_server`, `waktu`, `server`, `id_server`, `sekolah_id`, `db_versi`, `satuan_pendidikan`, `cbt_only`) VALUES (1, 'SMAGN', 'SMP NEGERI 4 TULUNGAGUNG', '20261530', '301020504010', 2, 'Drs. Hendra Wijaya, M.Pd.', '197108141998021003', '', 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519', 'Harapan Jaya', 'Cibinong', 'Tulungagung', 'Jawa Barat', 16914, '(021) 8765432', '(021) 8765433', 'https://cbt2.sch.id', 'info@cbt2.sch.id', 'CBT2', '/cbt2/img/cbt2_circle.png', '/assets/images/school_logo_1796660079827.jpg', '1.5.3', '0.0.0.0', 'Asia/Jakarta', 'Localhost / Cloud', 'SRV-GCBT-01', 'GCBT-153', '1.5.3', '2', 0);

DROP TABLE IF EXISTS `cbt2_api_setting`;
CREATE TABLE `cbt2_api_setting` (
  `id` double DEFAULT NULL,
  `auto_sync` double DEFAULT NULL,
  `edit_profile_siswa` double DEFAULT NULL,
  `edit_profile_guru` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_api_setting` (`id`, `auto_sync`, `edit_profile_siswa`, `edit_profile_guru`) VALUES (1, 1, 1, 1);

DROP TABLE IF EXISTS `cbt2_api_token`;
CREATE TABLE `cbt2_api_token` (
  `id_api` double DEFAULT NULL,
  `timestamp` longtext DEFAULT NULL,
  `id_user` double DEFAULT NULL,
  `address` longtext DEFAULT NULL,
  `agent` longtext DEFAULT NULL,
  `device` longtext DEFAULT NULL,
  `token` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_bulan`;
CREATE TABLE `cbt2_bulan` (
  `id_bln` double DEFAULT NULL,
  `nama_bln` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (1, 'Januari');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (2, 'Februari');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (3, 'Maret');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (4, 'April');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (5, 'Mei');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (6, 'Juni');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (7, 'Juli');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (8, 'Agustus');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (9, 'September');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (10, 'Oktober');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (11, 'November');
INSERT INTO `cbt2_bulan` (`id_bln`, `nama_bln`) VALUES (12, 'Desember');

DROP TABLE IF EXISTS `cbt2_hari`;
CREATE TABLE `cbt2_hari` (
  `id_hri` double DEFAULT NULL,
  `nama_hri` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_hari` (`id_hri`, `nama_hri`) VALUES (1, 'Senin');
INSERT INTO `cbt2_hari` (`id_hri`, `nama_hri`) VALUES (2, 'Selasa');
INSERT INTO `cbt2_hari` (`id_hri`, `nama_hri`) VALUES (3, 'Rabu');
INSERT INTO `cbt2_hari` (`id_hri`, `nama_hri`) VALUES (4, 'Kamis');
INSERT INTO `cbt2_hari` (`id_hri`, `nama_hri`) VALUES (5, 'Jum\'at');
INSERT INTO `cbt2_hari` (`id_hri`, `nama_hri`) VALUES (6, 'Sabtu');
INSERT INTO `cbt2_hari` (`id_hri`, `nama_hri`) VALUES (7, 'Minggu');

DROP TABLE IF EXISTS `cbt2_groups`;
CREATE TABLE `cbt2_groups` (
  `id` double DEFAULT NULL,
  `name` longtext DEFAULT NULL,
  `description` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_groups` (`id`, `name`, `description`) VALUES (1, 'admin', 'Administrator');
INSERT INTO `cbt2_groups` (`id`, `name`, `description`) VALUES (2, 'guru', 'Pembuat Soal dan ujian');
INSERT INTO `cbt2_groups` (`id`, `name`, `description`) VALUES (3, 'siswa', 'Peserta Ujian');

DROP TABLE IF EXISTS `cbt2_users`;
CREATE TABLE `cbt2_users` (
  `id` double DEFAULT NULL,
  `username` longtext DEFAULT NULL,
  `email` longtext DEFAULT NULL,
  `password_hash` longtext DEFAULT NULL,
  `first_name` longtext DEFAULT NULL,
  `last_name` longtext DEFAULT NULL,
  `company` longtext DEFAULT NULL,
  `phone` longtext DEFAULT NULL,
  `active` double DEFAULT NULL,
  `created_on` double DEFAULT NULL,
  `last_login` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (1, 'admin', 'admin@cbt2.sch.id', '$2b$08$V17EuwvflTAgW9yEmSW0NesyJrHmRA.U3FeZqWnqvHTdVq70z2o0q', 'Administrator', 'Sistem', 'CBT2 Nusantara', '081200000001', 1, 1798003612, 1798003623);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (2, 'guru1', 'budi.santoso@ruangkelas.sch.id', '$2b$08$09YD1TxD9qYFS5bSNrQm3.KK8xFa4605fCruEcbDLO7b9Q586EgnC', 'Budi', 'Santoso, S.Pd.', 'CBT2 Nusantara', '0813-3302-5502', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (3, 'guru2', 'siti.aminah@cbt2.sch.id', '$2b$08$09YD1TxD9qYFS5bSNrQm3.KK8xFa4605fCruEcbDLO7b9Q586EgnC', 'Siti', 'Aminah, M.Pd.', 'CBT2 Nusantara', '081211110002', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (4, 'guru3', 'hendra.wijaya@cbt2.sch.id', '$2b$08$09YD1TxD9qYFS5bSNrQm3.KK8xFa4605fCruEcbDLO7b9Q586EgnC', 'Hendra', 'Wijaya, S.Kom.', 'CBT2 Nusantara', '081211110003', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (5, 'guru4', 'ratna.dewi@cbt2.sch.id', '$2b$08$09YD1TxD9qYFS5bSNrQm3.KK8xFa4605fCruEcbDLO7b9Q586EgnC', 'Ratna', 'Dewi, S.Si.', 'CBT2 Nusantara', '081211110004', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (6, 'siswa1', 'ahmad.rizky@siswa.cbt2.sch.id', '$2b$08$PQSu9H9ZV8ZVc2XSkk7XGudBzlQpdS4yLZT0gTD21sz54vdq0WfnS', 'Ahmad', 'Rizky Pratama', 'VII-A', '085600000001', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (7, 'siswa2', 'nadia.putri@siswa.cbt2.sch.id', '$2b$08$PQSu9H9ZV8ZVc2XSkk7XGudBzlQpdS4yLZT0gTD21sz54vdq0WfnS', 'Nadia', 'Putri Maharani', 'VII-A', '085600000002', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (8, 'siswa3', 'fajar.nugroho@siswa.cbt2.sch.id', '$2b$08$PQSu9H9ZV8ZVc2XSkk7XGudBzlQpdS4yLZT0gTD21sz54vdq0WfnS', 'Fajar', 'Nugroho', 'VII-A', '085600000003', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (9, 'siswa4', 'aisyah.zahra@siswa.cbt2.sch.id', '$2b$08$PQSu9H9ZV8ZVc2XSkk7XGudBzlQpdS4yLZT0gTD21sz54vdq0WfnS', 'Aisyah', 'Zahra', 'VII-B', '085600000004', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (10, 'siswa5', 'dimas.pratama@siswa.cbt2.sch.id', '$2b$08$PQSu9H9ZV8ZVc2XSkk7XGudBzlQpdS4yLZT0gTD21sz54vdq0WfnS', 'Dimas', 'Pratama', 'VII-B', '085600000005', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (11, 'siswa6', 'laila.kusuma@siswa.cbt2.sch.id', '$2b$08$PQSu9H9ZV8ZVc2XSkk7XGudBzlQpdS4yLZT0gTD21sz54vdq0WfnS', 'Laila', 'Kusuma Sari', 'VIII-A', '085600000006', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (12, 'siswa7', 'bagas.saputra@siswa.cbt2.sch.id', '$2b$08$PQSu9H9ZV8ZVc2XSkk7XGudBzlQpdS4yLZT0gTD21sz54vdq0WfnS', 'Bagas', 'Saputra', 'VIII-A', '085600000007', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (13, 'siswa8', 'zahra.alifah@siswa.cbt2.sch.id', '$2b$08$PQSu9H9ZV8ZVc2XSkk7XGudBzlQpdS4yLZT0gTD21sz54vdq0WfnS', 'Zahra', 'Alifah', 'IX-A', '085600000008', 1, 1798003612, 1798003612);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (14, 'guru5', 'ratna.dewi@ruangkelas.sch.id', '', 'Dra.', 'Ratna Sari Dewi, M.Pd.', 'synced-main', '0812-2201-4401', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (15, 'guru', 'ahmad.fauzi@ruangkelas.sch.id', '$2b$08$NwPHF9XN1BJv8KSxqKkOm.OFjpnP7P6dfMo./zLPAajYxy2bAZXcq', 'Ahmad', 'Fauzi, M.Si.', 'synced-main', '0856-4403-6603', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (16, 'siswa20261001', 'siswa20261001@sekolah.sch.id', '', 'Aisyah', 'Putri Maharani', 'synced-main', '0812-3456-7801', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (17, 'siswa20261002', 'siswa20261002@sekolah.sch.id', '', 'Bagas', 'Pratama Wijaya', 'synced-main', '0812-3456-7802', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (18, 'siswa20261003', 'siswa20261003@sekolah.sch.id', '', 'Citra', 'Lestari Handayani', 'synced-main', '0812-3456-7803', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (19, 'siswa20261004', 'siswa20261004@sekolah.sch.id', '', 'Dimas', 'Aditya Nugroho', 'synced-main', '0812-3456-7804', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (20, 'siswa20261005', 'siswa20261005@sekolah.sch.id', '', 'Eka', 'Rahmawati', 'synced-main', '0812-3456-7805', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (21, 'siswa20261006', 'siswa20261006@sekolah.sch.id', '', 'Fajar', 'Ramadhan', 'synced-main', '0812-3456-7806', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (22, 'siswa20261007', 'siswa20261007@sekolah.sch.id', '', 'Gita', 'Puspita Sari', 'synced-main', '0812-3456-7807', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (23, 'siswa20261008', 'siswa20261008@sekolah.sch.id', '', 'Hendra', 'Kusuma', 'synced-main', '0812-3456-7808', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (24, 'siswa20261009', 'siswa20261009@sekolah.sch.id', '', 'Intan', 'Permata', 'synced-main', '0813-4455-8801', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (25, 'siswa20261010', 'siswa20261010@sekolah.sch.id', '', 'Joko', 'Susilo', 'synced-main', '0813-4455-8802', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (26, 'siswa20261011', 'siswa20261011@sekolah.sch.id', '', 'Kartika', 'Ayuningtyas', 'synced-main', '0813-4455-8803', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (27, 'siswa20261012', 'siswa20261012@sekolah.sch.id', '', 'Lutfi', 'Hakim', 'synced-main', '0813-4455-8804', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (28, 'siswa20261013', 'siswa20261013@sekolah.sch.id', '', 'Mutiara', 'Azzahra', 'synced-main', '0813-4455-8805', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (29, 'siswa20252001', 'siswa20252001@sekolah.sch.id', '', 'Nadia', 'Safitri', 'synced-main', '0856-7788-9901', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (30, 'siswa20252002', 'siswa20252002@sekolah.sch.id', '', 'Oki', 'Setiawan', 'synced-main', '0856-7788-9902', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (31, 'siswa20252003', 'siswa20252003@sekolah.sch.id', '', 'Putri', 'Wulandari', 'synced-main', '0856-7788-9903', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (32, 'siswa20252004', 'siswa20252004@sekolah.sch.id', '', 'Rizky', 'Maulana', 'synced-main', '0856-7788-9904', 1, 1798020741, NULL);
INSERT INTO `cbt2_users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `company`, `phone`, `active`, `created_on`, `last_login`) VALUES (33, 'siswa20252005', 'siswa20252005@sekolah.sch.id', '', 'Salsa', 'Bila Khairunnisa', 'synced-main', '0856-7788-9905', 1, 1798020741, NULL);

DROP TABLE IF EXISTS `cbt2_users_groups`;
CREATE TABLE `cbt2_users_groups` (
  `id` double DEFAULT NULL,
  `user_id` double DEFAULT NULL,
  `group_id` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (1, 1, 1);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (2, 2, 2);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (3, 3, 2);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (4, 4, 2);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (5, 5, 2);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (6, 6, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (7, 7, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (8, 8, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (9, 9, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (10, 10, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (11, 11, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (12, 12, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (13, 13, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (14, 14, 2);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (15, 15, 2);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (16, 16, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (17, 17, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (18, 18, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (19, 19, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (20, 20, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (21, 21, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (22, 22, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (23, 23, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (24, 24, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (25, 25, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (26, 26, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (27, 27, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (28, 28, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (29, 29, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (30, 30, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (31, 31, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (32, 32, 3);
INSERT INTO `cbt2_users_groups` (`id`, `user_id`, `group_id`) VALUES (33, 33, 3);

DROP TABLE IF EXISTS `cbt2_users_profile`;
CREATE TABLE `cbt2_users_profile` (
  `id_user` double DEFAULT NULL,
  `nama_lengkap` longtext DEFAULT NULL,
  `jabatan` longtext DEFAULT NULL,
  `level_access` double DEFAULT NULL,
  `foto` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (1, 'Administrator Sistem', 'Administrator', 1, '/cbt2/profiles/user.jpg');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (2, 'Budi Santoso, S.Pd.', 'Wali Kelas', 2, '/cbt2/img/guru.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (3, 'Siti Aminah, M.Pd.', 'Wali Kelas VII-B / Guru B. Indonesia', 2, '/cbt2/img/guru.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (4, 'Hendra Wijaya, S.Kom.', 'Guru Informatika & Proktor CBT', 2, '/cbt2/img/guru.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (5, 'Ratna Dewi, S.Si.', 'Wali Kelas VIII-A / Guru IPA', 2, '/cbt2/img/guru.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (14, 'Dra. Ratna Sari Dewi, M.Pd.', 'Wali Kelas', 2, '/cbt2/img/guru.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (15, 'Ahmad Fauzi, M.Si.', 'Wali Kelas', 2, '/cbt2/img/guru.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (16, 'Aisyah Putri Maharani', 'Siswa X-A Merdeka', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (17, 'Bagas Pratama Wijaya', 'Siswa X-A Merdeka', 3, '/cbt2/img/siswa-l.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (18, 'Citra Lestari Handayani', 'Siswa X-A Merdeka', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (19, 'Dimas Aditya Nugroho', 'Siswa X-A Merdeka', 3, '/cbt2/img/siswa-l.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (20, 'Eka Rahmawati', 'Siswa X-A Merdeka', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (21, 'Fajar Ramadhan', 'Siswa X-A Merdeka', 3, '/cbt2/img/siswa-l.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (22, 'Gita Puspita Sari', 'Siswa X-A Merdeka', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (23, 'Hendra Kusuma', 'Siswa X-A Merdeka', 3, '/cbt2/img/siswa-l.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (24, 'Intan Permata', 'Siswa X-B Merdeka', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (25, 'Joko Susilo', 'Siswa X-B Merdeka', 3, '/cbt2/img/siswa-l.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (26, 'Kartika Ayuningtyas', 'Siswa X-B Merdeka', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (27, 'Lutfi Hakim', 'Siswa X-B Merdeka', 3, '/cbt2/img/siswa-l.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (28, 'Mutiara Azzahra', 'Siswa X-B Merdeka', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (29, 'Nadia Safitri', 'Siswa XI-IPA 1', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (30, 'Oki Setiawan', 'Siswa XI-IPA 1', 3, '/cbt2/img/siswa-l.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (31, 'Putri Wulandari', 'Siswa XI-IPA 1', 3, '/cbt2/img/siswa-p.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (32, 'Rizky Maulana', 'Siswa XI-IPA 1', 3, '/cbt2/img/siswa-l.png');
INSERT INTO `cbt2_users_profile` (`id_user`, `nama_lengkap`, `jabatan`, `level_access`, `foto`) VALUES (33, 'Salsa Bila Khairunnisa', 'Siswa XI-IPA 1', 3, '/cbt2/img/siswa-p.png');

DROP TABLE IF EXISTS `cbt2_level_guru`;
CREATE TABLE `cbt2_level_guru` (
  `id_level` double DEFAULT NULL,
  `level` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_level_guru` (`id_level`, `level`) VALUES (1, 'Kepala Sekolah');
INSERT INTO `cbt2_level_guru` (`id_level`, `level`) VALUES (2, 'Wakil Kepala Sekolah');
INSERT INTO `cbt2_level_guru` (`id_level`, `level`) VALUES (3, 'Bimbingan Konseling');
INSERT INTO `cbt2_level_guru` (`id_level`, `level`) VALUES (4, 'Walikelas');
INSERT INTO `cbt2_level_guru` (`id_level`, `level`) VALUES (5, 'Guru');

DROP TABLE IF EXISTS `cbt2_level_kelas`;
CREATE TABLE `cbt2_level_kelas` (
  `id_level` double DEFAULT NULL,
  `level` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_level_kelas` (`id_level`, `level`) VALUES (1, '10');
INSERT INTO `cbt2_level_kelas` (`id_level`, `level`) VALUES (2, '11');

DROP TABLE IF EXISTS `cbt2_master_tp`;
CREATE TABLE `cbt2_master_tp` (
  `id_tp` double DEFAULT NULL,
  `tahun` longtext DEFAULT NULL,
  `active` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_tp` (`id_tp`, `tahun`, `active`) VALUES (1, '2020/2021', 0);
INSERT INTO `cbt2_master_tp` (`id_tp`, `tahun`, `active`) VALUES (2, '2021/2022', 0);
INSERT INTO `cbt2_master_tp` (`id_tp`, `tahun`, `active`) VALUES (3, '2022/2023', 0);
INSERT INTO `cbt2_master_tp` (`id_tp`, `tahun`, `active`) VALUES (4, '2023/2024', 0);
INSERT INTO `cbt2_master_tp` (`id_tp`, `tahun`, `active`) VALUES (5, '2026/2027', 1);

DROP TABLE IF EXISTS `cbt2_master_smt`;
CREATE TABLE `cbt2_master_smt` (
  `id_smt` double DEFAULT NULL,
  `smt` longtext DEFAULT NULL,
  `nama_smt` longtext DEFAULT NULL,
  `active` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_smt` (`id_smt`, `smt`, `nama_smt`, `active`) VALUES (1, 'Ganjil', 'I (satu)', 1);
INSERT INTO `cbt2_master_smt` (`id_smt`, `smt`, `nama_smt`, `active`) VALUES (2, 'Genap', 'II (dua)', 0);

DROP TABLE IF EXISTS `cbt2_master_jurusan`;
CREATE TABLE `cbt2_master_jurusan` (
  `id_jurusan` double DEFAULT NULL,
  `nama_jurusan` longtext DEFAULT NULL,
  `kode_jurusan` longtext DEFAULT NULL,
  `mapel_peminatan` longtext DEFAULT NULL,
  `status` double DEFAULT NULL,
  `deletable` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_jurusan` (`id_jurusan`, `nama_jurusan`, `kode_jurusan`, `mapel_peminatan`, `status`, `deletable`) VALUES (0, 'NON JURUSAN', 'NON', NULL, 1, 0);
INSERT INTO `cbt2_master_jurusan` (`id_jurusan`, `nama_jurusan`, `kode_jurusan`, `mapel_peminatan`, `status`, `deletable`) VALUES (1, 'IPA', 'IPA', NULL, 1, 0);
INSERT INTO `cbt2_master_jurusan` (`id_jurusan`, `nama_jurusan`, `kode_jurusan`, `mapel_peminatan`, `status`, `deletable`) VALUES (2, 'IPS', 'IPS', NULL, 1, 0);
INSERT INTO `cbt2_master_jurusan` (`id_jurusan`, `nama_jurusan`, `kode_jurusan`, `mapel_peminatan`, `status`, `deletable`) VALUES (3, 'BAHASA', 'BAHASA', NULL, 1, 0);
INSERT INTO `cbt2_master_jurusan` (`id_jurusan`, `nama_jurusan`, `kode_jurusan`, `mapel_peminatan`, `status`, `deletable`) VALUES (4, 'KEAGAMAAN', 'AGAMA', NULL, 0, 1);

DROP TABLE IF EXISTS `cbt2_master_kelompok_mapel`;
CREATE TABLE `cbt2_master_kelompok_mapel` (
  `id_kel_mapel` double DEFAULT NULL,
  `kode_kel_mapel` longtext DEFAULT NULL,
  `nama_kel_mapel` longtext DEFAULT NULL,
  `kategori` longtext DEFAULT NULL,
  `id_parent` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_kelompok_mapel` (`id_kel_mapel`, `kode_kel_mapel`, `nama_kel_mapel`, `kategori`, `id_parent`) VALUES (1, 'A', 'Kelompok A (Wajib)', 'WAJIB', 0);
INSERT INTO `cbt2_master_kelompok_mapel` (`id_kel_mapel`, `kode_kel_mapel`, `nama_kel_mapel`, `kategori`, `id_parent`) VALUES (2, 'B', 'Kelompok B', 'WAJIB', 0);
INSERT INTO `cbt2_master_kelompok_mapel` (`id_kel_mapel`, `kode_kel_mapel`, `nama_kel_mapel`, `kategori`, `id_parent`) VALUES (3, 'C', 'Kelompok C', 'PEMINATAN', 0);
INSERT INTO `cbt2_master_kelompok_mapel` (`id_kel_mapel`, `kode_kel_mapel`, `nama_kel_mapel`, `kategori`, `id_parent`) VALUES (4, 'MULOK', 'Muatan Lokal', 'MULOK', 0);
INSERT INTO `cbt2_master_kelompok_mapel` (`id_kel_mapel`, `kode_kel_mapel`, `nama_kel_mapel`, `kategori`, `id_parent`) VALUES (5, 'C1', 'Kelompok C1', 'PEMINATAN', 3);
INSERT INTO `cbt2_master_kelompok_mapel` (`id_kel_mapel`, `kode_kel_mapel`, `nama_kel_mapel`, `kategori`, `id_parent`) VALUES (6, 'PAI', 'PAI', 'PAI (Kemenag)', 0);

DROP TABLE IF EXISTS `cbt2_master_mapel`;
CREATE TABLE `cbt2_master_mapel` (
  `id_mapel` double DEFAULT NULL,
  `nama_mapel` longtext DEFAULT NULL,
  `kode` longtext DEFAULT NULL,
  `kelompok` longtext DEFAULT NULL,
  `bobot_p` double DEFAULT NULL,
  `bobot_k` double DEFAULT NULL,
  `jenjang` double DEFAULT NULL,
  `urutan` double DEFAULT NULL,
  `status` double DEFAULT NULL,
  `deletable` double DEFAULT NULL,
  `urutan_tampil` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_mapel` (`id_mapel`, `nama_mapel`, `kode`, `kelompok`, `bobot_p`, `bobot_k`, `jenjang`, `urutan`, `status`, `deletable`, `urutan_tampil`) VALUES (8, 'Matematika', 'MAT-01', 'A', 0, 0, 1, 1, 1, 1, 1);
INSERT INTO `cbt2_master_mapel` (`id_mapel`, `nama_mapel`, `kode`, `kelompok`, `bobot_p`, `bobot_k`, `jenjang`, `urutan`, `status`, `deletable`, `urutan_tampil`) VALUES (6, 'Bahasa Indonesia', 'BIN-02', 'A', 0, 0, 1, 2, 1, 1, 2);
INSERT INTO `cbt2_master_mapel` (`id_mapel`, `nama_mapel`, `kode`, `kelompok`, `bobot_p`, `bobot_k`, `jenjang`, `urutan`, `status`, `deletable`, `urutan_tampil`) VALUES (43, 'IPA Terpadu', 'IPA-03', 'B', 60, 40, 0, 3, 1, 1, 3);
INSERT INTO `cbt2_master_mapel` (`id_mapel`, `nama_mapel`, `kode`, `kelompok`, `bobot_p`, `bobot_k`, `jenjang`, `urutan`, `status`, `deletable`, `urutan_tampil`) VALUES (7, 'Bahasa Inggris', 'BIG-04', 'A', 0, 0, 1, 4, 1, 1, 4);
INSERT INTO `cbt2_master_mapel` (`id_mapel`, `nama_mapel`, `kode`, `kelompok`, `bobot_p`, `bobot_k`, `jenjang`, `urutan`, `status`, `deletable`, `urutan_tampil`) VALUES (32, 'Informatika', 'INF-05', 'C', 0, 0, 3, 5, 1, 1, 5);

DROP TABLE IF EXISTS `cbt2_master_ekstra`;
CREATE TABLE `cbt2_master_ekstra` (
  `id_ekstra` double DEFAULT NULL,
  `nama_ekstra` longtext DEFAULT NULL,
  `kode_ekstra` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_ekstra` (`id_ekstra`, `nama_ekstra`, `kode_ekstra`) VALUES (1, 'Pramuka', 'PRAM');
INSERT INTO `cbt2_master_ekstra` (`id_ekstra`, `nama_ekstra`, `kode_ekstra`) VALUES (2, 'Baca Tulis Al Quran', 'BTQ');
INSERT INTO `cbt2_master_ekstra` (`id_ekstra`, `nama_ekstra`, `kode_ekstra`) VALUES (3, 'Tahfidz', 'TFZ');

DROP TABLE IF EXISTS `cbt2_master_guru`;
CREATE TABLE `cbt2_master_guru` (
  `id_guru` double DEFAULT NULL,
  `id_user` double DEFAULT NULL,
  `nip` longtext DEFAULT NULL,
  `nama_guru` longtext DEFAULT NULL,
  `email` longtext DEFAULT NULL,
  `kode_guru` longtext DEFAULT NULL,
  `username` longtext DEFAULT NULL,
  `password` longtext DEFAULT NULL,
  `no_ktp` longtext DEFAULT NULL,
  `tempat_lahir` longtext DEFAULT NULL,
  `tgl_lahir` longtext DEFAULT NULL,
  `jenis_kelamin` longtext DEFAULT NULL,
  `agama` longtext DEFAULT NULL,
  `no_hp` longtext DEFAULT NULL,
  `alamat_jalan` longtext DEFAULT NULL,
  `rt_rw` longtext DEFAULT NULL,
  `dusun` longtext DEFAULT NULL,
  `kelurahan` longtext DEFAULT NULL,
  `kecamatan` longtext DEFAULT NULL,
  `kabupaten` longtext DEFAULT NULL,
  `provinsi` longtext DEFAULT NULL,
  `kode_pos` double DEFAULT NULL,
  `kewarganegaraan` longtext DEFAULT NULL,
  `nuptk` longtext DEFAULT NULL,
  `jenis_ptk` longtext DEFAULT NULL,
  `tgs_tambahan` longtext DEFAULT NULL,
  `status_pegawai` longtext DEFAULT NULL,
  `status_aktif` longtext DEFAULT NULL,
  `status_nikah` longtext DEFAULT NULL,
  `tmt` longtext DEFAULT NULL,
  `keahlian_isyarat` longtext DEFAULT NULL,
  `npwp` longtext DEFAULT NULL,
  `foto` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_guru` (`id_guru`, `id_user`, `nip`, `nama_guru`, `email`, `kode_guru`, `username`, `password`, `no_ktp`, `tempat_lahir`, `tgl_lahir`, `jenis_kelamin`, `agama`, `no_hp`, `alamat_jalan`, `rt_rw`, `dusun`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `kewarganegaraan`, `nuptk`, `jenis_ptk`, `tgs_tambahan`, `status_pegawai`, `status_aktif`, `status_nikah`, `tmt`, `keahlian_isyarat`, `npwp`, `foto`) VALUES (5, 14, '198204152008012011', 'Dra. Ratna Sari Dewi, M.Pd.', 'ratna.dewi@ruangkelas.sch.id', 'G05', 'guru5', '', '', '', '', 'L', '', '0812-2201-4401', '', '', '', '', '', '', '', NULL, 'WNI', '', 'Guru Mapel', 'Wali Kelas', 'GTY', 'Aktif', '', '', '', '', '/cbt2/img/guru.png');
INSERT INTO `cbt2_master_guru` (`id_guru`, `id_user`, `nip`, `nama_guru`, `email`, `kode_guru`, `username`, `password`, `no_ktp`, `tempat_lahir`, `tgl_lahir`, `jenis_kelamin`, `agama`, `no_hp`, `alamat_jalan`, `rt_rw`, `dusun`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `kewarganegaraan`, `nuptk`, `jenis_ptk`, `tgs_tambahan`, `status_pegawai`, `status_aktif`, `status_nikah`, `tmt`, `keahlian_isyarat`, `npwp`, `foto`) VALUES (1, 2, '198609212010011008', 'Budi Santoso, S.Pd.', 'budi.santoso@ruangkelas.sch.id', 'GR01', 'guru1', '', '3201011204850001', 'Bogor', '1985-04-12', 'L', 'Islam', '0813-3302-5502', 'Jl. Melati No. 12', '002/004', 'Harapan', 'Harapan Jaya', 'Cibinong', 'Bogor', 'Jawa Barat', 16914, 'WNI', '1744763664110042', 'Guru Mapel', 'Wali Kelas', 'PNS', 'Aktif', 'Menikah', '2010-01-01', 'Tidak', '451239876403000', '/cbt2/img/guru.png');
INSERT INTO `cbt2_master_guru` (`id_guru`, `id_user`, `nip`, `nama_guru`, `email`, `kode_guru`, `username`, `password`, `no_ktp`, `tempat_lahir`, `tgl_lahir`, `jenis_kelamin`, `agama`, `no_hp`, `alamat_jalan`, `rt_rw`, `dusun`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `kewarganegaraan`, `nuptk`, `jenis_ptk`, `tgs_tambahan`, `status_pegawai`, `status_aktif`, `status_nikah`, `tmt`, `keahlian_isyarat`, `npwp`, `foto`) VALUES (6, 15, '198401102009021004', 'Ahmad Fauzi, M.Si.', 'ahmad.fauzi@ruangkelas.sch.id', 'G06', 'guru', '', '', '', '', 'L', '', '0856-4403-6603', '', '', '', '', '', '', '', NULL, 'WNI', '', 'Guru Mapel', 'Wali Kelas', 'GTY', 'Aktif', '', '', '', '', '/cbt2/img/guru.png');

DROP TABLE IF EXISTS `cbt2_jabatan_guru`;
CREATE TABLE `cbt2_jabatan_guru` (
  `id_jabatan_guru` longtext DEFAULT NULL,
  `id_guru` double DEFAULT NULL,
  `id_jabatan` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `mapel_kelas` longtext DEFAULT NULL,
  `ekstra_kelas` longtext DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_jabatan_guru` (`id_jabatan_guru`, `id_guru`, `id_jabatan`, `id_kelas`, `mapel_kelas`, `ekstra_kelas`, `id_tp`, `id_smt`) VALUES ('5-3-1', 5, 4, 5, '[{"id_mapel":8,"nama_mapel":"Matematika","kelas_id":[5]}]', '[]', 3, 1);
INSERT INTO `cbt2_jabatan_guru` (`id_jabatan_guru`, `id_guru`, `id_jabatan`, `id_kelas`, `mapel_kelas`, `ekstra_kelas`, `id_tp`, `id_smt`) VALUES ('1-3-1', 1, 4, 6, '[{"id_mapel":6,"nama_mapel":"Bahasa Indonesia","kelas_id":[6]}]', '[]', 3, 1);
INSERT INTO `cbt2_jabatan_guru` (`id_jabatan_guru`, `id_guru`, `id_jabatan`, `id_kelas`, `mapel_kelas`, `ekstra_kelas`, `id_tp`, `id_smt`) VALUES ('6-3-1', 6, 4, 7, '[{"id_mapel":43,"nama_mapel":"IPA Terpadu","kelas_id":[7]}]', '[]', 3, 1);
INSERT INTO `cbt2_jabatan_guru` (`id_jabatan_guru`, `id_guru`, `id_jabatan`, `id_kelas`, `mapel_kelas`, `ekstra_kelas`, `id_tp`, `id_smt`) VALUES ('5-5-1', 5, 4, 5, '[{"id_mapel":8,"nama_mapel":"Matematika","kelas_id":[5]}]', '[]', 5, 1);
INSERT INTO `cbt2_jabatan_guru` (`id_jabatan_guru`, `id_guru`, `id_jabatan`, `id_kelas`, `mapel_kelas`, `ekstra_kelas`, `id_tp`, `id_smt`) VALUES ('1-5-1', 1, 4, 6, '[{"id_mapel":6,"nama_mapel":"Bahasa Indonesia","kelas_id":[6]}]', '[]', 5, 1);
INSERT INTO `cbt2_jabatan_guru` (`id_jabatan_guru`, `id_guru`, `id_jabatan`, `id_kelas`, `mapel_kelas`, `ekstra_kelas`, `id_tp`, `id_smt`) VALUES ('6-5-1', 6, 4, 7, '[{"id_mapel":43,"nama_mapel":"IPA Terpadu","kelas_id":[7]}]', '[]', 5, 1);

DROP TABLE IF EXISTS `cbt2_master_kelas`;
CREATE TABLE `cbt2_master_kelas` (
  `id_kelas` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `nama_kelas` longtext DEFAULT NULL,
  `kode_kelas` longtext DEFAULT NULL,
  `jurusan_id` double DEFAULT NULL,
  `level_id` double DEFAULT NULL,
  `guru_id` double DEFAULT NULL,
  `siswa_id` double DEFAULT NULL,
  `jumlah_siswa` longtext DEFAULT NULL,
  `set_siswa` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_kelas` (`id_kelas`, `id_tp`, `id_smt`, `nama_kelas`, `kode_kelas`, `jurusan_id`, `level_id`, `guru_id`, `siswa_id`, `jumlah_siswa`, `set_siswa`) VALUES (5, 5, 1, 'X-A Merdeka', 'X-A-MERDEKA', 0, 10, 5, 9, '[9,10,11,12,13,14,15,16]', '1');
INSERT INTO `cbt2_master_kelas` (`id_kelas`, `id_tp`, `id_smt`, `nama_kelas`, `kode_kelas`, `jurusan_id`, `level_id`, `guru_id`, `siswa_id`, `jumlah_siswa`, `set_siswa`) VALUES (6, 5, 1, 'X-B Merdeka', 'X-B-MERDEKA', 0, 10, 1, 17, '[17,18,19,20,21]', '1');
INSERT INTO `cbt2_master_kelas` (`id_kelas`, `id_tp`, `id_smt`, `nama_kelas`, `kode_kelas`, `jurusan_id`, `level_id`, `guru_id`, `siswa_id`, `jumlah_siswa`, `set_siswa`) VALUES (7, 5, 1, 'XI-IPA 1', 'XI-IPA-1', 0, 11, 6, 22, '[22,23,24,25,26]', '1');

DROP TABLE IF EXISTS `cbt2_master_siswa`;
CREATE TABLE `cbt2_master_siswa` (
  `id_siswa` double DEFAULT NULL,
  `nisn` longtext DEFAULT NULL,
  `nis` longtext DEFAULT NULL,
  `nama` longtext DEFAULT NULL,
  `jenis_kelamin` longtext DEFAULT NULL,
  `username` longtext DEFAULT NULL,
  `password` longtext DEFAULT NULL,
  `kelas_awal` double DEFAULT NULL,
  `tahun_masuk` longtext DEFAULT NULL,
  `sekolah_asal` longtext DEFAULT NULL,
  `tempat_lahir` longtext DEFAULT NULL,
  `tanggal_lahir` longtext DEFAULT NULL,
  `agama` longtext DEFAULT NULL,
  `hp` longtext DEFAULT NULL,
  `email` longtext DEFAULT NULL,
  `foto` longtext DEFAULT NULL,
  `anak_ke` double DEFAULT NULL,
  `status_keluarga` longtext DEFAULT NULL,
  `alamat` longtext DEFAULT NULL,
  `rt` longtext DEFAULT NULL,
  `rw` longtext DEFAULT NULL,
  `kelurahan` longtext DEFAULT NULL,
  `kecamatan` longtext DEFAULT NULL,
  `kabupaten` longtext DEFAULT NULL,
  `provinsi` longtext DEFAULT NULL,
  `kode_pos` double DEFAULT NULL,
  `nama_ayah` longtext DEFAULT NULL,
  `tgl_lahir_ayah` longtext DEFAULT NULL,
  `pendidikan_ayah` longtext DEFAULT NULL,
  `pekerjaan_ayah` longtext DEFAULT NULL,
  `nohp_ayah` longtext DEFAULT NULL,
  `alamat_ayah` longtext DEFAULT NULL,
  `nama_ibu` longtext DEFAULT NULL,
  `tgl_lahir_ibu` longtext DEFAULT NULL,
  `pendidikan_ibu` longtext DEFAULT NULL,
  `pekerjaan_ibu` longtext DEFAULT NULL,
  `nohp_ibu` longtext DEFAULT NULL,
  `alamat_ibu` longtext DEFAULT NULL,
  `nama_wali` longtext DEFAULT NULL,
  `tgl_lahir_wali` longtext DEFAULT NULL,
  `pendidikan_wali` longtext DEFAULT NULL,
  `pekerjaan_wali` longtext DEFAULT NULL,
  `nohp_wali` longtext DEFAULT NULL,
  `alamat_wali` longtext DEFAULT NULL,
  `nik` longtext DEFAULT NULL,
  `warga_negara` longtext DEFAULT NULL,
  `uid` longtext DEFAULT NULL,
  `active` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (9, '', '20261001', 'Aisyah Putri Maharani', 'P', 'siswa20261001', '', 10, '2026', '', '', '', '', '0812-3456-7801', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-01', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (10, '', '20261002', 'Bagas Pratama Wijaya', 'L', 'siswa20261002', '', 10, '2026', '', '', '', '', '0812-3456-7802', '', '/cbt2/img/siswa-l.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-02', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (11, '', '20261003', 'Citra Lestari Handayani', 'P', 'siswa20261003', '', 10, '2026', '', '', '', '', '0812-3456-7803', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-03', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (12, '', '20261004', 'Dimas Aditya Nugroho', 'L', 'siswa20261004', '', 10, '2026', '', '', '', '', '0812-3456-7804', '', '/cbt2/img/siswa-l.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-04', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (13, '', '20261005', 'Eka Rahmawati', 'P', 'siswa20261005', '', 10, '2026', '', '', '', '', '0812-3456-7805', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-05', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (14, '', '20261006', 'Fajar Ramadhan', 'L', 'siswa20261006', '', 10, '2026', '', '', '', '', '0812-3456-7806', '', '/cbt2/img/siswa-l.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-06', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (15, '', '20261007', 'Gita Puspita Sari', 'P', 'siswa20261007', '', 10, '2026', '', '', '', '', '0812-3456-7807', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-07', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (16, '', '20261008', 'Hendra Kusuma', 'L', 'siswa20261008', '', 10, '2026', '', '', '', '', '0812-3456-7808', '', '/cbt2/img/siswa-l.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-08', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (17, '', '20261009', 'Intan Permata', 'P', 'siswa20261009', '', 10, '2026', '', '', '', '', '0813-4455-8801', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-09', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (18, '', '20261010', 'Joko Susilo', 'L', 'siswa20261010', '', 10, '2026', '', '', '', '', '0813-4455-8802', '', '/cbt2/img/siswa-l.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-10', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (19, '', '20261011', 'Kartika Ayuningtyas', 'P', 'siswa20261011', '', 10, '2026', '', '', '', '', '0813-4455-8803', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-11', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (20, '', '20261012', 'Lutfi Hakim', 'L', 'siswa20261012', '', 10, '2026', '', '', '', '', '0813-4455-8804', '', '/cbt2/img/siswa-l.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-12', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (21, '', '20261013', 'Mutiara Azzahra', 'P', 'siswa20261013', '', 10, '2026', '', '', '', '', '0813-4455-8805', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-13', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (22, '', '20252001', 'Nadia Safitri', 'P', 'siswa20252001', '', 11, '2026', '', '', '', '', '0856-7788-9901', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-14', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (23, '', '20252002', 'Oki Setiawan', 'L', 'siswa20252002', '', 11, '2026', '', '', '', '', '0856-7788-9902', '', '/cbt2/img/siswa-l.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-15', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (24, '', '20252003', 'Putri Wulandari', 'P', 'siswa20252003', '', 11, '2026', '', '', '', '', '0856-7788-9903', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-16', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (25, '', '20252004', 'Rizky Maulana', 'L', 'siswa20252004', '', 11, '2026', '', '', '', '', '0856-7788-9904', '', '/cbt2/img/siswa-l.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-17', 1);
INSERT INTO `cbt2_master_siswa` (`id_siswa`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `username`, `password`, `kelas_awal`, `tahun_masuk`, `sekolah_asal`, `tempat_lahir`, `tanggal_lahir`, `agama`, `hp`, `email`, `foto`, `anak_ke`, `status_keluarga`, `alamat`, `rt`, `rw`, `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos`, `nama_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `nohp_ayah`, `alamat_ayah`, `nama_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `nohp_ibu`, `alamat_ibu`, `nama_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `nohp_wali`, `alamat_wali`, `nik`, `warga_negara`, `uid`, `active`) VALUES (26, '', '20252005', 'Salsa Bila Khairunnisa', 'P', 'siswa20252005', '', 11, '2026', '', '', '', '', '0856-7788-9905', '', '/cbt2/img/siswa-p.png', NULL, '1', '', '', '', '', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'WNI', 'uid-main-stu-18', 1);

DROP TABLE IF EXISTS `cbt2_kelas_siswa`;
CREATE TABLE `cbt2_kelas_siswa` (
  `id_kelas_siswa` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (243, 3, 1, 9, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (244, 3, 1, 10, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (245, 3, 1, 11, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (246, 3, 1, 12, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (247, 3, 1, 13, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (248, 3, 1, 14, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (249, 3, 1, 15, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (250, 3, 1, 16, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (251, 3, 1, 17, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (252, 3, 1, 18, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (253, 3, 1, 19, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (254, 3, 1, 20, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (255, 3, 1, 21, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (256, 3, 1, 22, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (257, 3, 1, 23, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (258, 3, 1, 24, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (259, 3, 1, 25, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (260, 3, 1, 26, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (747, 5, 1, 9, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (748, 5, 1, 10, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (749, 5, 1, 11, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (750, 5, 1, 12, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (751, 5, 1, 13, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (752, 5, 1, 14, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (753, 5, 1, 15, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (754, 5, 1, 16, 5);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (755, 5, 1, 17, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (756, 5, 1, 18, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (757, 5, 1, 19, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (758, 5, 1, 20, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (759, 5, 1, 21, 6);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (760, 5, 1, 22, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (761, 5, 1, 23, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (762, 5, 1, 24, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (763, 5, 1, 25, 7);
INSERT INTO `cbt2_kelas_siswa` (`id_kelas_siswa`, `id_tp`, `id_smt`, `id_siswa`, `id_kelas`) VALUES (764, 5, 1, 26, 7);

DROP TABLE IF EXISTS `cbt2_kelas_struktur`;
CREATE TABLE `cbt2_kelas_struktur` (
  `id_kelas` double DEFAULT NULL,
  `ketua` double DEFAULT NULL,
  `wakil_ketua` double DEFAULT NULL,
  `sekretaris_1` double DEFAULT NULL,
  `sekretaris_2` double DEFAULT NULL,
  `bendahara_1` double DEFAULT NULL,
  `bendahara_2` double DEFAULT NULL,
  `sie_ekstrakurikuler` double DEFAULT NULL,
  `sie_upacara` double DEFAULT NULL,
  `sie_olahraga` double DEFAULT NULL,
  `sie_keagamaan` double DEFAULT NULL,
  `sie_keamanan` double DEFAULT NULL,
  `sie_ketertiban` double DEFAULT NULL,
  `sie_kebersihan` double DEFAULT NULL,
  `sie_keindahan` double DEFAULT NULL,
  `sie_kesehatan` double DEFAULT NULL,
  `sie_kekeluargaan` double DEFAULT NULL,
  `sie_humas` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_struktur` (`id_kelas`, `ketua`, `wakil_ketua`, `sekretaris_1`, `sekretaris_2`, `bendahara_1`, `bendahara_2`, `sie_ekstrakurikuler`, `sie_upacara`, `sie_olahraga`, `sie_keagamaan`, `sie_keamanan`, `sie_ketertiban`, `sie_kebersihan`, `sie_keindahan`, `sie_kesehatan`, `sie_kekeluargaan`, `sie_humas`) VALUES (1, 1, 2, 3, NULL, 2, NULL, 3, 1, 3, 1, 3, 2, 2, 2, 1, 3, 1);

DROP TABLE IF EXISTS `cbt2_kelas_ekstra`;
CREATE TABLE `cbt2_kelas_ekstra` (
  `id_kelas_ekstra` longtext DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `ekstra` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_ekstra` (`id_kelas_ekstra`, `id_tp`, `id_smt`, `id_kelas`, `ekstra`) VALUES ('1-3-1', 3, 1, 1, '[1,2]');
INSERT INTO `cbt2_kelas_ekstra` (`id_kelas_ekstra`, `id_tp`, `id_smt`, `id_kelas`, `ekstra`) VALUES ('2-3-1', 3, 1, 2, '[1,3]');

DROP TABLE IF EXISTS `cbt2_kelas_jadwal_kbm`;
CREATE TABLE `cbt2_kelas_jadwal_kbm` (
  `id_kbm` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `kbm_jam_pel` double DEFAULT NULL,
  `kbm_jam_mulai` longtext DEFAULT NULL,
  `kbm_jml_mapel_hari` double DEFAULT NULL,
  `istirahat` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_jadwal_kbm` (`id_kbm`, `id_tp`, `id_smt`, `id_kelas`, `kbm_jam_pel`, `kbm_jam_mulai`, `kbm_jml_mapel_hari`, `istirahat`) VALUES (1, 3, 1, 1, 40, '07:00', 7, '[{"ist":4,"dur":20}]');
INSERT INTO `cbt2_kelas_jadwal_kbm` (`id_kbm`, `id_tp`, `id_smt`, `id_kelas`, `kbm_jam_pel`, `kbm_jam_mulai`, `kbm_jml_mapel_hari`, `istirahat`) VALUES (2, 3, 1, 2, 40, '07:00', 7, '[{"ist":4,"dur":20}]');
INSERT INTO `cbt2_kelas_jadwal_kbm` (`id_kbm`, `id_tp`, `id_smt`, `id_kelas`, `kbm_jam_pel`, `kbm_jam_mulai`, `kbm_jml_mapel_hari`, `istirahat`) VALUES (3, 3, 1, 3, 40, '07:00', 7, '[{"ist":4,"dur":20}]');
INSERT INTO `cbt2_kelas_jadwal_kbm` (`id_kbm`, `id_tp`, `id_smt`, `id_kelas`, `kbm_jam_pel`, `kbm_jam_mulai`, `kbm_jml_mapel_hari`, `istirahat`) VALUES (4, 3, 1, 4, 40, '07:00', 7, '[{"ist":4,"dur":20}]');

DROP TABLE IF EXISTS `cbt2_kelas_jadwal_mapel`;
CREATE TABLE `cbt2_kelas_jadwal_mapel` (
  `id_jadwal` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_hari` double DEFAULT NULL,
  `jam_ke` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (1, 3, 1, 1, 1, 1, 8);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (2, 3, 1, 1, 1, 2, 8);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (3, 3, 1, 1, 1, 3, 6);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (4, 3, 1, 1, 1, 5, 9);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (5, 3, 1, 1, 1, 6, 7);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (6, 3, 1, 1, 2, 1, 9);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (7, 3, 1, 1, 2, 2, 9);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (8, 3, 1, 1, 2, 3, 32);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (9, 3, 1, 1, 3, 1, 6);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (10, 3, 1, 1, 3, 2, 8);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (11, 3, 1, 1, 4, 1, 7);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (12, 3, 1, 1, 4, 2, 11);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (13, 3, 1, 1, 5, 1, 41);
INSERT INTO `cbt2_kelas_jadwal_mapel` (`id_jadwal`, `id_tp`, `id_smt`, `id_kelas`, `id_hari`, `jam_ke`, `id_mapel`) VALUES (14, 3, 1, 1, 5, 2, 10);

DROP TABLE IF EXISTS `cbt2_kelas_materi`;
CREATE TABLE `cbt2_kelas_materi` (
  `id_materi` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `kode_materi` longtext DEFAULT NULL,
  `id_guru` double DEFAULT NULL,
  `nama_guru` longtext DEFAULT NULL,
  `materi_kelas` longtext DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `kode_mapel` longtext DEFAULT NULL,
  `judul_materi` longtext DEFAULT NULL,
  `isi_materi` longtext DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `link_file` longtext DEFAULT NULL,
  `tgl_mulai` longtext DEFAULT NULL,
  `created_on` longtext DEFAULT NULL,
  `updated_on` longtext DEFAULT NULL,
  `status` double DEFAULT NULL,
  `youtube` longtext DEFAULT NULL,
  `jenis` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_materi` (`id_materi`, `id_tp`, `id_smt`, `kode_materi`, `id_guru`, `nama_guru`, `materi_kelas`, `id_mapel`, `kode_mapel`, `judul_materi`, `isi_materi`, `file`, `link_file`, `tgl_mulai`, `created_on`, `updated_on`, `status`, `youtube`, `jenis`) VALUES (1, 3, 1, 'MAT-MTK-01', 1, NULL, '[1,2]', 8, 'MTK', 'Bilangan Bulat & Operasi Aljabar Dasar', '<p>Pelajari sifat komutatif, asosiatif, dan distributif pada operasi bilangan bulat serta penerapan garis bilangan dalam soal cerita sehari-hari.</p><ul><li>Penjumlahan dan pengurangan bilangan bertanda</li><li>Perkalian dan pembagian bilangan bulat</li><li>Urutan operasi hitung campuran</li></ul>', '[]', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', '2026-12-20 07:30:00', '2026-12-19 10:00:00', '2026-12-19 10:00:00', 1, '', 1);
INSERT INTO `cbt2_kelas_materi` (`id_materi`, `id_tp`, `id_smt`, `kode_materi`, `id_guru`, `nama_guru`, `materi_kelas`, `id_mapel`, `kode_mapel`, `judul_materi`, `isi_materi`, `file`, `link_file`, `tgl_mulai`, `created_on`, `updated_on`, `status`, `youtube`, `jenis`) VALUES (2, 3, 1, 'TUG-MTK-01', 1, NULL, '[1,2]', 8, 'MTK', 'Latihan Soal Operasi Hitung Campuran', '<p>Kerjakan 5 soal cerita operasi bilangan bulat di buku catatan atau ketik langsung langkah penyelesaiannya pada kolom jawaban di bawah ini.</p>', '[]', '', '2026-12-21 08:00:00', '2026-12-20 09:00:00', '2026-12-20 09:00:00', 1, '', 2);
INSERT INTO `cbt2_kelas_materi` (`id_materi`, `id_tp`, `id_smt`, `kode_materi`, `id_guru`, `nama_guru`, `materi_kelas`, `id_mapel`, `kode_mapel`, `judul_materi`, `isi_materi`, `file`, `link_file`, `tgl_mulai`, `created_on`, `updated_on`, `status`, `youtube`, `jenis`) VALUES (3, 3, 1, 'MAT-IPA-01', 4, NULL, '[1,3]', 43, 'IPA', 'Klasifikasi Makhluk Hidup & Ekosistem', '<p>Memahami ciri-ciri makhluk hidup, sistem klasifikasi 5 kingdom (Monera, Protista, Fungi, Plantae, Animalia), dan interaksi komponen biotik-abiotik.</p>', '[]', '', '2026-12-22 07:30:00', '2026-12-21 11:00:00', '2026-12-21 11:00:00', 1, '', 1);

DROP TABLE IF EXISTS `cbt2_kelas_jadwal_materi`;
CREATE TABLE `cbt2_kelas_jadwal_materi` (
  `id_kjm` longtext DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_materi` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `nama_guru` longtext DEFAULT NULL,
  `jadwal_materi` longtext DEFAULT NULL,
  `jenis` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_jadwal_materi` (`id_kjm`, `id_tp`, `id_smt`, `id_materi`, `id_mapel`, `id_kelas`, `nama_guru`, `jadwal_materi`, `jenis`) VALUES ('kjm-1-1', 3, 1, 1, 8, 1, NULL, '2026-12-22', 1);
INSERT INTO `cbt2_kelas_jadwal_materi` (`id_kjm`, `id_tp`, `id_smt`, `id_materi`, `id_mapel`, `id_kelas`, `nama_guru`, `jadwal_materi`, `jenis`) VALUES ('kjm-2-1', 3, 1, 2, 8, 1, NULL, '2026-12-22', 2);
INSERT INTO `cbt2_kelas_jadwal_materi` (`id_kjm`, `id_tp`, `id_smt`, `id_materi`, `id_mapel`, `id_kelas`, `nama_guru`, `jadwal_materi`, `jenis`) VALUES ('kjm-3-1', 3, 1, 3, 43, 1, NULL, '2026-12-22', 1);

DROP TABLE IF EXISTS `cbt2_log_materi`;
CREATE TABLE `cbt2_log_materi` (
  `id_log` longtext DEFAULT NULL,
  `log_time` longtext DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `jam_ke` double DEFAULT NULL,
  `id_materi` longtext DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `log_type` double DEFAULT NULL,
  `log_desc` longtext DEFAULT NULL,
  `text` longtext DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `nilai` longtext DEFAULT NULL,
  `catatan` longtext DEFAULT NULL,
  `address` longtext DEFAULT NULL,
  `agent` longtext DEFAULT NULL,
  `device` longtext DEFAULT NULL,
  `finish_time` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_log_materi` (`id_log`, `log_time`, `id_siswa`, `jam_ke`, `id_materi`, `id_mapel`, `log_type`, `log_desc`, `text`, `file`, `nilai`, `catatan`, `address`, `agent`, `device`, `finish_time`) VALUES ('log-1-1', '2026-12-22 07:45:00', 1, 1, 'kjm-1-1', 8, 1, 'Membaca materi Bilangan Bulat', 'Sudah dipelajari dan dicatat.', '[]', '90', 'Sangat baik, aktif bertanya.', '127.0.0.1', 'Browser', 'Desktop', '2026-12-22 08:05:00');
INSERT INTO `cbt2_log_materi` (`id_log`, `log_time`, `id_siswa`, `jam_ke`, `id_materi`, `id_mapel`, `log_type`, `log_desc`, `text`, `file`, `nilai`, `catatan`, `address`, `agent`, `device`, `finish_time`) VALUES ('log-2-1', '2026-12-22 08:15:00', 1, 2, 'kjm-2-1', 8, 2, 'Mengumpulkan tugas Operasi Hitung', '1) (-12) + 8 x 3 = 12. 2) Suhu akhir ruang pendingin adalah -4°C.', '[]', '95', 'Langkah penyelesaian sangat rapi.', '127.0.0.1', 'Browser', 'Desktop', '2026-12-22 08:40:00');

DROP TABLE IF EXISTS `cbt2_kelas_catatan_mapel`;
CREATE TABLE `cbt2_kelas_catatan_mapel` (
  `id_catatan` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `type` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_guru` double DEFAULT NULL,
  `level` longtext DEFAULT NULL,
  `tgl` longtext DEFAULT NULL,
  `text` longtext DEFAULT NULL,
  `readed` longtext DEFAULT NULL,
  `reading` longtext DEFAULT NULL,
  `jml` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_catatan_mapel` (`id_catatan`, `id_tp`, `id_smt`, `type`, `id_siswa`, `id_mapel`, `id_kelas`, `id_guru`, `level`, `tgl`, `text`, `readed`, `reading`, `jml`) VALUES (1, 3, 1, 2, 1, 8, 1, 1, '4', '2026-12-20 09:00:00', 'Rizky menunjukkan peningkatan sangat baik dalam pemecahan soal aljabar.', '1', '[1]', 1);

DROP TABLE IF EXISTS `cbt2_kelas_catatan_wali`;
CREATE TABLE `cbt2_kelas_catatan_wali` (
  `id_catatan` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `type` double DEFAULT NULL,
  `level` longtext DEFAULT NULL,
  `tgl` longtext DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `text` longtext DEFAULT NULL,
  `readed` longtext DEFAULT NULL,
  `reading` longtext DEFAULT NULL,
  `jml` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_kelas_catatan_wali` (`id_catatan`, `id_tp`, `id_smt`, `type`, `level`, `tgl`, `id_siswa`, `id_kelas`, `text`, `readed`, `reading`, `jml`) VALUES (1, 3, 1, 1, '1', '2026-12-21 08:00:00', NULL, 1, 'Harap seluruh siswa VII-A memastikan kartu ujian dan token sudah dicek sebelum PAS dimulai.', '1', '[1,2]', 2);

DROP TABLE IF EXISTS `cbt2_cbt_jenis`;
CREATE TABLE `cbt2_cbt_jenis` (
  `id_jenis` double DEFAULT NULL,
  `nama_jenis` longtext DEFAULT NULL,
  `kode_jenis` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_jenis` (`id_jenis`, `nama_jenis`, `kode_jenis`) VALUES (1, 'Penilaian Harian', 'PH');
INSERT INTO `cbt2_cbt_jenis` (`id_jenis`, `nama_jenis`, `kode_jenis`) VALUES (2, 'Penilaian Tengah Semester', 'PTS');
INSERT INTO `cbt2_cbt_jenis` (`id_jenis`, `nama_jenis`, `kode_jenis`) VALUES (3, 'Penilaian Akhir Semester', 'PAS');
INSERT INTO `cbt2_cbt_jenis` (`id_jenis`, `nama_jenis`, `kode_jenis`) VALUES (4, 'Penilaian Akhir Tahun', 'PAT');
INSERT INTO `cbt2_cbt_jenis` (`id_jenis`, `nama_jenis`, `kode_jenis`) VALUES (5, 'Ujian Madrasah Berbasis Komputer', 'UMBK');
INSERT INTO `cbt2_cbt_jenis` (`id_jenis`, `nama_jenis`, `kode_jenis`) VALUES (6, 'Try Out', 'TO');
INSERT INTO `cbt2_cbt_jenis` (`id_jenis`, `nama_jenis`, `kode_jenis`) VALUES (7, 'Simulasi', 'SIML');

DROP TABLE IF EXISTS `cbt2_cbt_ruang`;
CREATE TABLE `cbt2_cbt_ruang` (
  `id_ruang` double DEFAULT NULL,
  `nama_ruang` longtext DEFAULT NULL,
  `kode_ruang` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_ruang` (`id_ruang`, `nama_ruang`, `kode_ruang`) VALUES (1, 'Ruang 1', 'LAB-KOM');
INSERT INTO `cbt2_cbt_ruang` (`id_ruang`, `nama_ruang`, `kode_ruang`) VALUES (2, 'Ruang 2', 'R2');
INSERT INTO `cbt2_cbt_ruang` (`id_ruang`, `nama_ruang`, `kode_ruang`) VALUES (3, 'Ruang 3', 'R3');
INSERT INTO `cbt2_cbt_ruang` (`id_ruang`, `nama_ruang`, `kode_ruang`) VALUES (4, 'Ruang 4', 'R4');
INSERT INTO `cbt2_cbt_ruang` (`id_ruang`, `nama_ruang`, `kode_ruang`) VALUES (5, 'Ruang 5', 'R5');

DROP TABLE IF EXISTS `cbt2_cbt_sesi`;
CREATE TABLE `cbt2_cbt_sesi` (
  `id_sesi` double DEFAULT NULL,
  `nama_sesi` longtext DEFAULT NULL,
  `kode_sesi` longtext DEFAULT NULL,
  `waktu_mulai` longtext DEFAULT NULL,
  `waktu_akhir` longtext DEFAULT NULL,
  `aktif` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_sesi` (`id_sesi`, `nama_sesi`, `kode_sesi`, `waktu_mulai`, `waktu_akhir`, `aktif`) VALUES (1, 'Sesi 1', 'S1', '07:30:00', '09:30:00', 1);
INSERT INTO `cbt2_cbt_sesi` (`id_sesi`, `nama_sesi`, `kode_sesi`, `waktu_mulai`, `waktu_akhir`, `aktif`) VALUES (2, 'Sesi 2', 'S2', '09:00:00', '12:30:00', 1);
INSERT INTO `cbt2_cbt_sesi` (`id_sesi`, `nama_sesi`, `kode_sesi`, `waktu_mulai`, `waktu_akhir`, `aktif`) VALUES (3, 'Sesi 3', 'S3', '10:30:00', '14:00:00', 1);

DROP TABLE IF EXISTS `cbt2_cbt_sesi_siswa`;
CREATE TABLE `cbt2_cbt_sesi_siswa` (
  `siswa_id` double DEFAULT NULL,
  `kelas_id` double DEFAULT NULL,
  `ruang_id` double DEFAULT NULL,
  `sesi_id` double DEFAULT NULL,
  `tp_id` double DEFAULT NULL,
  `smt_id` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (9, 5, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (10, 5, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (11, 5, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (12, 5, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (13, 5, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (14, 5, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (15, 5, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (16, 5, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (17, 6, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (18, 6, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (19, 6, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (20, 6, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (21, 6, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (22, 7, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (23, 7, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (24, 7, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (25, 7, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (26, 7, 1, 1, 3, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (9, 5, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (10, 5, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (11, 5, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (12, 5, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (13, 5, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (14, 5, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (15, 5, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (16, 5, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (17, 6, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (18, 6, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (19, 6, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (20, 6, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (21, 6, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (22, 7, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (23, 7, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (24, 7, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (25, 7, 1, 1, 5, 1);
INSERT INTO `cbt2_cbt_sesi_siswa` (`siswa_id`, `kelas_id`, `ruang_id`, `sesi_id`, `tp_id`, `smt_id`) VALUES (26, 7, 1, 1, 5, 1);

DROP TABLE IF EXISTS `cbt2_cbt_kelas_ruang`;
CREATE TABLE `cbt2_cbt_kelas_ruang` (
  `id_kelas_ruang` longtext DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_ruang` double DEFAULT NULL,
  `id_sesi` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `set_siswa` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_kelas_ruang` (`id_kelas_ruang`, `id_kelas`, `id_ruang`, `id_sesi`, `id_tp`, `id_smt`, `set_siswa`) VALUES ('5-1-1', 5, 1, 1, 3, 1, 1);
INSERT INTO `cbt2_cbt_kelas_ruang` (`id_kelas_ruang`, `id_kelas`, `id_ruang`, `id_sesi`, `id_tp`, `id_smt`, `set_siswa`) VALUES ('6-2-1', 6, 2, 1, 3, 1, 1);
INSERT INTO `cbt2_cbt_kelas_ruang` (`id_kelas_ruang`, `id_kelas`, `id_ruang`, `id_sesi`, `id_tp`, `id_smt`, `set_siswa`) VALUES ('7-1-2', 7, 1, 2, 3, 1, 1);

DROP TABLE IF EXISTS `cbt2_cbt_nomor_peserta`;
CREATE TABLE `cbt2_cbt_nomor_peserta` (
  `id_nomor` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `nomor_peserta` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (9, 9, 3, 1, 'CBT-3-XAME-009');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (10, 10, 3, 1, 'CBT-3-XAME-010');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (11, 11, 3, 1, 'CBT-3-XAME-011');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (12, 12, 3, 1, 'CBT-3-XAME-012');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (13, 13, 3, 1, 'CBT-3-XAME-013');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (14, 14, 3, 1, 'CBT-3-XAME-014');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (15, 15, 3, 1, 'CBT-3-XAME-015');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (16, 16, 3, 1, 'CBT-3-XAME-016');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (17, 17, 3, 1, 'CBT-3-XBME-017');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (18, 18, 3, 1, 'CBT-3-XBME-018');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (19, 19, 3, 1, 'CBT-3-XBME-019');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (20, 20, 3, 1, 'CBT-3-XBME-020');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (21, 21, 3, 1, 'CBT-3-XBME-021');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (22, 22, 3, 1, 'CBT-3-XIIP-022');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (23, 23, 3, 1, 'CBT-3-XIIP-023');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (24, 24, 3, 1, 'CBT-3-XIIP-024');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (25, 25, 3, 1, 'CBT-3-XIIP-025');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (26, 26, 3, 1, 'CBT-3-XIIP-026');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (27, 9, 5, 1, 'CBT-3-XAME-009');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (28, 10, 5, 1, 'CBT-3-XAME-010');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (29, 11, 5, 1, 'CBT-3-XAME-011');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (30, 12, 5, 1, 'CBT-3-XAME-012');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (31, 13, 5, 1, 'CBT-3-XAME-013');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (32, 14, 5, 1, 'CBT-3-XAME-014');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (33, 15, 5, 1, 'CBT-3-XAME-015');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (34, 16, 5, 1, 'CBT-3-XAME-016');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (35, 17, 5, 1, '01-X-B-MERDEKA-001');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (36, 18, 5, 1, '01-X-B-MERDEKA-002');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (37, 19, 5, 1, '01-X-B-MERDEKA-003');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (38, 20, 5, 1, '01-X-B-MERDEKA-004');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (39, 21, 5, 1, '01-X-B-MERDEKA-005');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (40, 22, 5, 1, 'CBT-3-XIIP-022');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (41, 23, 5, 1, 'CBT-3-XIIP-023');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (42, 24, 5, 1, 'CBT-3-XIIP-024');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (43, 25, 5, 1, 'CBT-3-XIIP-025');
INSERT INTO `cbt2_cbt_nomor_peserta` (`id_nomor`, `id_siswa`, `id_tp`, `id_smt`, `nomor_peserta`) VALUES (44, 26, 5, 1, 'CBT-3-XIIP-026');

DROP TABLE IF EXISTS `cbt2_cbt_bank_soal`;
CREATE TABLE `cbt2_cbt_bank_soal` (
  `id_bank` double DEFAULT NULL,
  `bank_jenis_id` double DEFAULT NULL,
  `bank_kode` longtext DEFAULT NULL,
  `bank_level` longtext DEFAULT NULL,
  `bank_kelas` longtext DEFAULT NULL,
  `bank_mapel_id` double DEFAULT NULL,
  `bank_jurusan_id` double DEFAULT NULL,
  `bank_guru_id` double DEFAULT NULL,
  `bank_nama` longtext DEFAULT NULL,
  `kkm` double DEFAULT NULL,
  `jml_soal` double DEFAULT NULL,
  `jml_esai` double DEFAULT NULL,
  `tampil_pg` double DEFAULT NULL,
  `tampil_esai` double DEFAULT NULL,
  `bobot_pg` double DEFAULT NULL,
  `bobot_esai` double DEFAULT NULL,
  `opsi` double DEFAULT NULL,
  `date` longtext DEFAULT NULL,
  `status` double DEFAULT NULL,
  `soal_agama` longtext DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `deskripsi` longtext DEFAULT NULL,
  `jml_kompleks` double DEFAULT NULL,
  `tampil_kompleks` double DEFAULT NULL,
  `bobot_kompleks` double DEFAULT NULL,
  `jml_jodohkan` double DEFAULT NULL,
  `tampil_jodohkan` double DEFAULT NULL,
  `bobot_jodohkan` double DEFAULT NULL,
  `jml_isian` double DEFAULT NULL,
  `tampil_isian` double DEFAULT NULL,
  `bobot_isian` double DEFAULT NULL,
  `status_soal` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_bank_soal` (`id_bank`, `bank_jenis_id`, `bank_kode`, `bank_level`, `bank_kelas`, `bank_mapel_id`, `bank_jurusan_id`, `bank_guru_id`, `bank_nama`, `kkm`, `jml_soal`, `jml_esai`, `tampil_pg`, `tampil_esai`, `bobot_pg`, `bobot_esai`, `opsi`, `date`, `status`, `soal_agama`, `id_tp`, `id_smt`, `deskripsi`, `jml_kompleks`, `tampil_kompleks`, `bobot_kompleks`, `jml_jodohkan`, `tampil_jodohkan`, `bobot_jodohkan`, `jml_isian`, `tampil_isian`, `bobot_isian`, `status_soal`) VALUES (1, 3, '1', '7', '[5,6,7]', 8, 0, 5, 'pangkat', 75, 0, 0, 0, 0, 50, 10, 4, '2026-12-23 10:07:52', 1, '-', 3, 1, '', 0, 0, 15, 0, 0, 15, 0, 0, 10, 1);

DROP TABLE IF EXISTS `cbt2_cbt_soal`;
CREATE TABLE `cbt2_cbt_soal` (
  `id_soal` double DEFAULT NULL,
  `bank_id` double DEFAULT NULL,
  `mapel_id` double DEFAULT NULL,
  `jenis` double DEFAULT NULL,
  `nomor_soal` double DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `file1` longtext DEFAULT NULL,
  `tipe_file` longtext DEFAULT NULL,
  `soal` longtext DEFAULT NULL,
  `opsi_a` longtext DEFAULT NULL,
  `opsi_b` longtext DEFAULT NULL,
  `opsi_c` longtext DEFAULT NULL,
  `opsi_d` longtext DEFAULT NULL,
  `opsi_e` longtext DEFAULT NULL,
  `file_a` longtext DEFAULT NULL,
  `file_b` longtext DEFAULT NULL,
  `file_c` longtext DEFAULT NULL,
  `file_d` longtext DEFAULT NULL,
  `file_e` longtext DEFAULT NULL,
  `jawaban` longtext DEFAULT NULL,
  `created_on` double DEFAULT NULL,
  `updated_on` double DEFAULT NULL,
  `tampilkan` double DEFAULT NULL,
  `deskripsi` longtext DEFAULT NULL,
  `kesulitan` double DEFAULT NULL,
  `timer` double DEFAULT NULL,
  `timer_menit` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_cbt_jadwal`;
CREATE TABLE `cbt2_cbt_jadwal` (
  `id_jadwal` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_bank` double DEFAULT NULL,
  `id_jenis` double DEFAULT NULL,
  `tgl_mulai` longtext DEFAULT NULL,
  `tgl_selesai` longtext DEFAULT NULL,
  `durasi_ujian` double DEFAULT NULL,
  `pengawas` longtext DEFAULT NULL,
  `acak_soal` double DEFAULT NULL,
  `acak_opsi` double DEFAULT NULL,
  `hasil_tampil` double DEFAULT NULL,
  `token` double DEFAULT NULL,
  `status` double DEFAULT NULL,
  `ulang` double DEFAULT NULL,
  `reset_login` double DEFAULT NULL,
  `rekap` double DEFAULT NULL,
  `jam_ke` double DEFAULT NULL,
  `jarak` double DEFAULT NULL,
  `time_create` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_cbt_token`;
CREATE TABLE `cbt2_cbt_token` (
  `id_token` double DEFAULT NULL,
  `token` longtext DEFAULT NULL,
  `auto` double DEFAULT NULL,
  `jarak` double DEFAULT NULL,
  `updated` longtext DEFAULT NULL,
  `updated_ms` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_token` (`id_token`, `token`, `auto`, `jarak`, `updated`, `updated_ms`) VALUES (1, 'AFSRKX', 1, 5, '2026-12-25 06:47:39', 1798181259677);

DROP TABLE IF EXISTS `cbt2_cbt_pengawas`;
CREATE TABLE `cbt2_cbt_pengawas` (
  `id_pengawas` longtext DEFAULT NULL,
  `id_jadwal` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_ruang` double DEFAULT NULL,
  `id_sesi` double DEFAULT NULL,
  `id_guru` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_cbt_kop_kartu`;
CREATE TABLE `cbt2_cbt_kop_kartu` (
  `id` double DEFAULT NULL,
  `id_set_kartu` double DEFAULT NULL,
  `jenis` longtext DEFAULT NULL,
  `header_1` longtext DEFAULT NULL,
  `header_2` longtext DEFAULT NULL,
  `header_3` longtext DEFAULT NULL,
  `header_4` longtext DEFAULT NULL,
  `tanggal` longtext DEFAULT NULL,
  `foto_profil_l` longtext DEFAULT NULL,
  `foto_profil_p` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_kop_kartu` (`id`, `id_set_kartu`, `jenis`, `header_1`, `header_2`, `header_3`, `header_4`, `tanggal`, `foto_profil_l`, `foto_profil_p`) VALUES (1, NULL, 'kartu', 'PEMERINTAH DAERAH KABUPATEN TULUNGAGUNG', 'DINAS PENDIDIKAN', 'SMP NEGERI 4 TULUNGAGUNG', 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519 · T U L U N G A G U N G', 'Tulungagung, 22 Desember 2026', '', '');

DROP TABLE IF EXISTS `cbt2_cbt_kop_absensi`;
CREATE TABLE `cbt2_cbt_kop_absensi` (
  `id` double DEFAULT NULL,
  `id_kop` double DEFAULT NULL,
  `jenis` longtext DEFAULT NULL,
  `header_1` longtext DEFAULT NULL,
  `header_2` longtext DEFAULT NULL,
  `header_3` longtext DEFAULT NULL,
  `header_4` longtext DEFAULT NULL,
  `proktor` longtext DEFAULT NULL,
  `proktor_nip` longtext DEFAULT NULL,
  `pengawas_1` longtext DEFAULT NULL,
  `pengawas_1_nip` longtext DEFAULT NULL,
  `pengawas_2` longtext DEFAULT NULL,
  `pengawas_2_nip` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_kop_absensi` (`id`, `id_kop`, `jenis`, `header_1`, `header_2`, `header_3`, `header_4`, `proktor`, `proktor_nip`, `pengawas_1`, `pengawas_1_nip`, `pengawas_2`, `pengawas_2_nip`) VALUES (1, NULL, 'absensi', 'PEMERINTAH DAERAH KABUPATEN TULUNGAGUNG', 'DINAS PENDIDIKAN', 'SMP NEGERI 4 TULUNGAGUNG', 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519 · T U L U N G A G U N G', 'Hendra Wijaya, S.Kom.', '', 'Budi Santoso, S.Pd.', '198609212010011008', 'Siti Aminah, M.Pd.', '');

DROP TABLE IF EXISTS `cbt2_cbt_kop_berita`;
CREATE TABLE `cbt2_cbt_kop_berita` (
  `id` double DEFAULT NULL,
  `id_kop` double DEFAULT NULL,
  `jenis` longtext DEFAULT NULL,
  `header_1` longtext DEFAULT NULL,
  `header_2` longtext DEFAULT NULL,
  `header_3` longtext DEFAULT NULL,
  `header_4` longtext DEFAULT NULL,
  `proktor` longtext DEFAULT NULL,
  `proktor_nip` longtext DEFAULT NULL,
  `pengawas_1` longtext DEFAULT NULL,
  `pengawas_1_nip` longtext DEFAULT NULL,
  `pengawas_2` longtext DEFAULT NULL,
  `pengawas_2_nip` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_cbt_kop_berita` (`id`, `id_kop`, `jenis`, `header_1`, `header_2`, `header_3`, `header_4`, `proktor`, `proktor_nip`, `pengawas_1`, `pengawas_1_nip`, `pengawas_2`, `pengawas_2_nip`) VALUES (1, NULL, 'berita', 'PEMERINTAH DAERAH KABUPATEN TULUNGAGUNG', 'DINAS PENDIDIKAN', 'SMP NEGERI 4 TULUNGAGUNG', 'JL. KH ABDUL FATAH IV/1 TLP. (0355)322519 · T U L U N G A G U N G', 'Hendra Wijaya, S.Kom.', '', 'Budi Santoso, S.Pd.', '198609212010011008', 'Siti Aminah, M.Pd.', '');

DROP TABLE IF EXISTS `cbt2_cbt_durasi_siswa`;
CREATE TABLE `cbt2_cbt_durasi_siswa` (
  `id_durasi` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_jadwal` double DEFAULT NULL,
  `status` double DEFAULT NULL,
  `lama_ujian` longtext DEFAULT NULL,
  `mulai` longtext DEFAULT NULL,
  `selesai` longtext DEFAULT NULL,
  `reset` double DEFAULT NULL,
  `time_create` longtext DEFAULT NULL,
  `exam_session_id` longtext DEFAULT NULL,
  `hidden_since_ms` double DEFAULT NULL,
  `auto_finish_reason` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_cbt_soal_siswa`;
CREATE TABLE `cbt2_cbt_soal_siswa` (
  `id_soal_siswa` longtext DEFAULT NULL,
  `id_bank` double DEFAULT NULL,
  `id_jadwal` double DEFAULT NULL,
  `id_soal` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `jenis_soal` double DEFAULT NULL,
  `no_soal_alias` double DEFAULT NULL,
  `opsi_alias_a` longtext DEFAULT NULL,
  `opsi_alias_b` longtext DEFAULT NULL,
  `opsi_alias_c` longtext DEFAULT NULL,
  `opsi_alias_d` longtext DEFAULT NULL,
  `opsi_alias_e` longtext DEFAULT NULL,
  `jawaban_alias` longtext DEFAULT NULL,
  `jawaban_siswa` longtext DEFAULT NULL,
  `jawaban_benar` longtext DEFAULT NULL,
  `point_essai` double DEFAULT NULL,
  `soal_end` double DEFAULT NULL,
  `point_soal` longtext DEFAULT NULL,
  `nilai_koreksi` longtext DEFAULT NULL,
  `nilai_otomatis` double DEFAULT NULL,
  `time_create` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_cbt_nilai`;
CREATE TABLE `cbt2_cbt_nilai` (
  `id_nilai` double DEFAULT NULL,
  `pg_benar` double DEFAULT NULL,
  `pg_nilai` longtext DEFAULT NULL,
  `essai_nilai` longtext DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_jadwal` double DEFAULT NULL,
  `kompleks_nilai` longtext DEFAULT NULL,
  `jodohkan_nilai` longtext DEFAULT NULL,
  `isian_nilai` longtext DEFAULT NULL,
  `dikoreksi` double DEFAULT NULL,
  `time_create` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_cbt_rekap`;
CREATE TABLE `cbt2_cbt_rekap` (
  `id_rekap` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `tp` longtext DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `smt` longtext DEFAULT NULL,
  `id_jadwal` double DEFAULT NULL,
  `id_jenis` double DEFAULT NULL,
  `kode_jenis` longtext DEFAULT NULL,
  `id_bank` double DEFAULT NULL,
  `bank_kelas` longtext DEFAULT NULL,
  `bank_kode` longtext DEFAULT NULL,
  `bank_level` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `nama_mapel` longtext DEFAULT NULL,
  `kode` longtext DEFAULT NULL,
  `tgl_mulai` longtext DEFAULT NULL,
  `tgl_selesai` longtext DEFAULT NULL,
  `tampil_pg` double DEFAULT NULL,
  `tampil_esai` double DEFAULT NULL,
  `bobot_pg` double DEFAULT NULL,
  `bobot_esai` double DEFAULT NULL,
  `id_guru` double DEFAULT NULL,
  `nama_guru` longtext DEFAULT NULL,
  `nama_kelas` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_cbt_rekap_nilai`;
CREATE TABLE `cbt2_cbt_rekap_nilai` (
  `id_rekap_nilai` double DEFAULT NULL,
  `id_jadwal` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `tp` longtext DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `smt` longtext DEFAULT NULL,
  `id_jenis` double DEFAULT NULL,
  `kode_jenis` longtext DEFAULT NULL,
  `id_bank` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `kelas` longtext DEFAULT NULL,
  `mulai` longtext DEFAULT NULL,
  `selesai` longtext DEFAULT NULL,
  `durasi` longtext DEFAULT NULL,
  `bobot_pg` double DEFAULT NULL,
  `nilai_pg` longtext DEFAULT NULL,
  `bobot_esai` double DEFAULT NULL,
  `nilai_esai` longtext DEFAULT NULL,
  `kompleks_nilai` longtext DEFAULT NULL,
  `jodohkan_nilai` longtext DEFAULT NULL,
  `isian_nilai` longtext DEFAULT NULL,
  `total_nilai` longtext DEFAULT NULL,
  `id_guru` double DEFAULT NULL,
  `nama_siswa` longtext DEFAULT NULL,
  `no_peserta` longtext DEFAULT NULL,
  `time_create` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_log_ujian`;
CREATE TABLE `cbt2_log_ujian` (
  `id_log` double DEFAULT NULL,
  `log_time` longtext DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_jadwal` double DEFAULT NULL,
  `log_type` double DEFAULT NULL,
  `log_desc` longtext DEFAULT NULL,
  `address` longtext DEFAULT NULL,
  `agent` longtext DEFAULT NULL,
  `device` longtext DEFAULT NULL,
  `reset` double DEFAULT NULL,
  `finish_time` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_log_ujian` (`id_log`, `log_time`, `id_siswa`, `id_jadwal`, `log_type`, `log_desc`, `address`, `agent`, `device`, `reset`, `finish_time`) VALUES (1, '2026-12-22 07:32:00', 2, 1, 1, 'Memulai ujian PAS-MTK-7', '127.0.0.1', 'Chrome', 'Desktop', 0, '2026-12-22 08:14:15');
INSERT INTO `cbt2_log_ujian` (`id_log`, `log_time`, `id_siswa`, `id_jadwal`, `log_type`, `log_desc`, `address`, `agent`, `device`, `reset`, `finish_time`) VALUES (2, '2026-12-22 07:35:00', 3, 1, 1, 'Memulai ujian PAS-MTK-7', '127.0.0.1', 'Chrome', 'Desktop', 0, '');

DROP TABLE IF EXISTS `cbt2_post`;
CREATE TABLE `cbt2_post` (
  `id_post` double DEFAULT NULL,
  `dari` double DEFAULT NULL,
  `dari_group` double DEFAULT NULL,
  `kepada` longtext DEFAULT NULL,
  `text` longtext DEFAULT NULL,
  `tanggal` longtext DEFAULT NULL,
  `updated` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_post` (`id_post`, `dari`, `dari_group`, `kepada`, `text`, `tanggal`, `updated`) VALUES (2, 2, 2, 'siswa', 'Untuk siswa kelas VII-A, pastikan sudah mempelajari materi Bilangan Bulat dan mengerjakan tugas latihan sebelum mengikuti ujian PAS Matematika.', '2026-12-22 07:00:00', '2026-12-22 07:00:00');

DROP TABLE IF EXISTS `cbt2_post_comments`;
CREATE TABLE `cbt2_post_comments` (
  `id_comment` double DEFAULT NULL,
  `id_post` double DEFAULT NULL,
  `dari` double DEFAULT NULL,
  `dari_group` double DEFAULT NULL,
  `text` longtext DEFAULT NULL,
  `tanggal` longtext DEFAULT NULL,
  `type` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_post_comments` (`id_comment`, `id_post`, `dari`, `dari_group`, `text`, `tanggal`, `type`) VALUES (1, 2, 6, 3, 'Baik Pak Budi, materi sudah kami pelajari dan tugas sudah dikumpulkan.', '2026-12-22 07:15:00', '1');

DROP TABLE IF EXISTS `cbt2_post_reply`;
CREATE TABLE `cbt2_post_reply` (
  `id_reply` double DEFAULT NULL,
  `id_comment` double DEFAULT NULL,
  `dari` double DEFAULT NULL,
  `dari_group` double DEFAULT NULL,
  `text` longtext DEFAULT NULL,
  `tanggal` longtext DEFAULT NULL,
  `type` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;


DROP TABLE IF EXISTS `cbt2_running_text`;
CREATE TABLE `cbt2_running_text` (
  `id_text` double DEFAULT NULL,
  `text` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_running_text` (`id_text`, `text`) VALUES (1, 'Pelaksanaan PAS Ganjil TP 2022/2023 berjalan lancar · Harap menjaga ketertiban selama ujian CBT berlangsung · Cek jadwal terbaru di dashboard.');

DROP TABLE IF EXISTS `cbt2_rapor_admin_setting`;
CREATE TABLE `cbt2_rapor_admin_setting` (
  `id_setting` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `kkm_tunggal` double DEFAULT NULL,
  `kkm` double DEFAULT NULL,
  `bobot_ph` double DEFAULT NULL,
  `bobot_pts` double DEFAULT NULL,
  `bobot_pas` double DEFAULT NULL,
  `bobot_absen` double DEFAULT NULL,
  `tgl_rapor_akhir` longtext DEFAULT NULL,
  `tgl_rapor_kelas_akhir` longtext DEFAULT NULL,
  `tgl_rapor_pts` longtext DEFAULT NULL,
  `nip_kepsek` double DEFAULT NULL,
  `nip_walikelas` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_admin_setting` (`id_setting`, `id_tp`, `id_smt`, `kkm_tunggal`, `kkm`, `bobot_ph`, `bobot_pts`, `bobot_pas`, `bobot_absen`, `tgl_rapor_akhir`, `tgl_rapor_kelas_akhir`, `tgl_rapor_pts`, `nip_kepsek`, `nip_walikelas`) VALUES (1, 3, 1, 1, 75, 40, 30, 30, 0, '2026-12-23', '2026-12-23', '2026-10-15', 1, 1);

DROP TABLE IF EXISTS `cbt2_rapor_kkm`;
CREATE TABLE `cbt2_rapor_kkm` (
  `id_kkm` double DEFAULT NULL,
  `kkm` double DEFAULT NULL,
  `bobot_ph` double DEFAULT NULL,
  `bobot_pts` double DEFAULT NULL,
  `bobot_pas` double DEFAULT NULL,
  `bobot_absen` double DEFAULT NULL,
  `beban_jam` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `jenis` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_kkm` (`id_kkm`, `kkm`, `bobot_ph`, `bobot_pts`, `bobot_pas`, `bobot_absen`, `beban_jam`, `id_tp`, `id_smt`, `jenis`, `id_kelas`, `id_mapel`) VALUES (1, 75, 40, 30, 30, 0, 5, 3, 1, 1, 1, 8);
INSERT INTO `cbt2_rapor_kkm` (`id_kkm`, `kkm`, `bobot_ph`, `bobot_pts`, `bobot_pas`, `bobot_absen`, `beban_jam`, `id_tp`, `id_smt`, `jenis`, `id_kelas`, `id_mapel`) VALUES (2, 75, 40, 30, 30, 0, 4, 3, 1, 1, 1, 6);
INSERT INTO `cbt2_rapor_kkm` (`id_kkm`, `kkm`, `bobot_ph`, `bobot_pts`, `bobot_pas`, `bobot_absen`, `beban_jam`, `id_tp`, `id_smt`, `jenis`, `id_kelas`, `id_mapel`) VALUES (3, 75, 40, 30, 30, 0, 4, 3, 1, 1, 1, 9);

DROP TABLE IF EXISTS `cbt2_rapor_kikd`;
CREATE TABLE `cbt2_rapor_kikd` (
  `id_kikd` double DEFAULT NULL,
  `id_mapel_kelas` double DEFAULT NULL,
  `aspek` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `materi_kikd` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_kikd` (`id_kikd`, `id_mapel_kelas`, `aspek`, `id_tp`, `id_smt`, `materi_kikd`) VALUES (1, 8, 1, 3, 1, 'Memahami dan mengoperasikan bilangan bulat, pecahan, himpunan, dan persamaan linear satu variabel.');
INSERT INTO `cbt2_rapor_kikd` (`id_kikd`, `id_mapel_kelas`, `aspek`, `id_tp`, `id_smt`, `materi_kikd`) VALUES (2, 8, 2, 3, 1, 'Menyelesaikan masalah kontekstual berkaitan dengan operasi aljabar dan aritmetika sosial.');

DROP TABLE IF EXISTS `cbt2_rapor_nilai_harian`;
CREATE TABLE `cbt2_rapor_nilai_harian` (
  `id_nilai_harian` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `p1` longtext DEFAULT NULL,
  `p2` longtext DEFAULT NULL,
  `p3` longtext DEFAULT NULL,
  `p4` longtext DEFAULT NULL,
  `p5` longtext DEFAULT NULL,
  `p6` longtext DEFAULT NULL,
  `p7` longtext DEFAULT NULL,
  `p8` longtext DEFAULT NULL,
  `p_rata_rata` longtext DEFAULT NULL,
  `p_predikat` longtext DEFAULT NULL,
  `p_deskripsi` longtext DEFAULT NULL,
  `k1` longtext DEFAULT NULL,
  `k2` longtext DEFAULT NULL,
  `k3` longtext DEFAULT NULL,
  `k4` longtext DEFAULT NULL,
  `k5` longtext DEFAULT NULL,
  `k6` longtext DEFAULT NULL,
  `k7` longtext DEFAULT NULL,
  `k8` longtext DEFAULT NULL,
  `k_rata_rata` longtext DEFAULT NULL,
  `k_predikat` longtext DEFAULT NULL,
  `k_deskripsi` longtext DEFAULT NULL,
  `jml` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_nilai_harian` (`id_nilai_harian`, `id_siswa`, `id_mapel`, `id_kelas`, `id_tp`, `id_smt`, `p1`, `p2`, `p3`, `p4`, `p5`, `p6`, `p7`, `p8`, `p_rata_rata`, `p_predikat`, `p_deskripsi`, `k1`, `k2`, `k3`, `k4`, `k5`, `k6`, `k7`, `k8`, `k_rata_rata`, `k_predikat`, `k_deskripsi`, `jml`) VALUES (1, 1, 8, 1, 3, 1, '86', '88', '90', '', '', '', '', '', '88', 'B', 'Sangat baik dalam memahami operasi bilangan bulat dan himpunan.', '88', '90', '', '', '', '', '', '', '89', 'B', 'Terampil menyelesaikan soal pemecahan masalah aljabar.', 3);
INSERT INTO `cbt2_rapor_nilai_harian` (`id_nilai_harian`, `id_siswa`, `id_mapel`, `id_kelas`, `id_tp`, `id_smt`, `p1`, `p2`, `p3`, `p4`, `p5`, `p6`, `p7`, `p8`, `p_rata_rata`, `p_predikat`, `p_deskripsi`, `k1`, `k2`, `k3`, `k4`, `k5`, `k6`, `k7`, `k8`, `k_rata_rata`, `k_predikat`, `k_deskripsi`, `jml`) VALUES (2, 2, 8, 1, 3, 1, '92', '94', '95', '', '', '', '', '', '94', 'A', 'Sangat unggul pada seluruh kompetensi dasar Matematika.', '92', '96', '', '', '', '', '', '', '94', 'A', 'Sangat terampil mempresentasikan langkah penyelesaian.', 3);

DROP TABLE IF EXISTS `cbt2_rapor_nilai_pts`;
CREATE TABLE `cbt2_rapor_nilai_pts` (
  `id_nilai_pts` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `nilai` double DEFAULT NULL,
  `predikat` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_nilai_pts` (`id_nilai_pts`, `id_mapel`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `nilai`, `predikat`) VALUES (1, 8, 1, 1, 3, 1, 87, 'B');
INSERT INTO `cbt2_rapor_nilai_pts` (`id_nilai_pts`, `id_mapel`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `nilai`, `predikat`) VALUES (2, 8, 1, 2, 3, 1, 95, 'A');

DROP TABLE IF EXISTS `cbt2_rapor_nilai_akhir`;
CREATE TABLE `cbt2_rapor_nilai_akhir` (
  `id_nilai_akhir` double DEFAULT NULL,
  `id_mapel` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `nilai` double DEFAULT NULL,
  `akhir` double DEFAULT NULL,
  `predikat` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_nilai_akhir` (`id_nilai_akhir`, `id_mapel`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `nilai`, `akhir`, `predikat`) VALUES (1, 8, 1, 1, 3, 1, 88, 88, 'B');
INSERT INTO `cbt2_rapor_nilai_akhir` (`id_nilai_akhir`, `id_mapel`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `nilai`, `akhir`, `predikat`) VALUES (2, 8, 1, 2, 3, 1, 98, 96, 'A');

DROP TABLE IF EXISTS `cbt2_rapor_nilai_ekstra`;
CREATE TABLE `cbt2_rapor_nilai_ekstra` (
  `id_nilai_ekstra` double DEFAULT NULL,
  `id_ekstra` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `nilai` double DEFAULT NULL,
  `predikat` longtext DEFAULT NULL,
  `deskripsi` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_nilai_ekstra` (`id_nilai_ekstra`, `id_ekstra`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `nilai`, `predikat`, `deskripsi`) VALUES (1, 1, 1, 1, 3, 1, 90, 'A', 'Aktif dalam kegiatan kepramukaan dan baris-berbaris.');
INSERT INTO `cbt2_rapor_nilai_ekstra` (`id_nilai_ekstra`, `id_ekstra`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `nilai`, `predikat`, `deskripsi`) VALUES (2, 1, 1, 2, 3, 1, 92, 'A', 'Menunjukkan kepemimpinan yang baik sebagai ketua regu.');

DROP TABLE IF EXISTS `cbt2_rapor_data_sikap`;
CREATE TABLE `cbt2_rapor_data_sikap` (
  `id_sikap` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `jenis` double DEFAULT NULL,
  `kode` double DEFAULT NULL,
  `sikap` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_data_sikap` (`id_sikap`, `id_tp`, `id_smt`, `id_kelas`, `jenis`, `kode`, `sikap`) VALUES (1, 3, 1, 1, 1, 1, 'Berdoa sebelum dan sesudah melakukan kegiatan');
INSERT INTO `cbt2_rapor_data_sikap` (`id_sikap`, `id_tp`, `id_smt`, `id_kelas`, `jenis`, `kode`, `sikap`) VALUES (2, 3, 1, 1, 1, 2, 'Menjalankan ibadah sesuai agama yang dianut');
INSERT INTO `cbt2_rapor_data_sikap` (`id_sikap`, `id_tp`, `id_smt`, `id_kelas`, `jenis`, `kode`, `sikap`) VALUES (3, 3, 1, 1, 2, 1, 'Jujur, disiplin, dan bertanggung jawab');
INSERT INTO `cbt2_rapor_data_sikap` (`id_sikap`, `id_tp`, `id_smt`, `id_kelas`, `jenis`, `kode`, `sikap`) VALUES (4, 3, 1, 1, 2, 2, 'Santun dan peduli terhadap sesama');

DROP TABLE IF EXISTS `cbt2_rapor_nilai_sikap`;
CREATE TABLE `cbt2_rapor_nilai_sikap` (
  `id_nilai_sikap` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `jenis` double DEFAULT NULL,
  `nilai` longtext DEFAULT NULL,
  `deskripsi` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_nilai_sikap` (`id_nilai_sikap`, `id_siswa`, `id_kelas`, `id_tp`, `id_smt`, `jenis`, `nilai`, `deskripsi`) VALUES (1, 1, 1, 3, 1, 1, '{"predikat":"A","sl1":"1","sl2":"2","pb":"2"}', 'Selalu bersikap taat beribadah dan berdoa dengan khidmat.');
INSERT INTO `cbt2_rapor_nilai_sikap` (`id_nilai_sikap`, `id_siswa`, `id_kelas`, `id_tp`, `id_smt`, `jenis`, `nilai`, `deskripsi`) VALUES (2, 1, 1, 3, 1, 2, '{"predikat":"A","sl1":"1","sl2":"2","pb":"1"}', 'Sangat jujur, disiplin, dan santun dalam pergaulan di kelas.');

DROP TABLE IF EXISTS `cbt2_rapor_prestasi`;
CREATE TABLE `cbt2_rapor_prestasi` (
  `id_ranking` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `ranking` double DEFAULT NULL,
  `deskripsi` longtext DEFAULT NULL,
  `p1` longtext DEFAULT NULL,
  `p1_desk` longtext DEFAULT NULL,
  `p2` longtext DEFAULT NULL,
  `p2_desk` longtext DEFAULT NULL,
  `p3` longtext DEFAULT NULL,
  `p3_desk` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_prestasi` (`id_ranking`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `ranking`, `deskripsi`, `p1`, `p1_desk`, `p2`, `p2_desk`, `p3`, `p3_desk`) VALUES (1, 1, 2, 3, 1, 1, 'Peringkat 1 Kelas VII-A', 'Juara 1 Olimpiade Matematika Tingkat Kota', 'Bidang Akademik', '', '', '', '');
INSERT INTO `cbt2_rapor_prestasi` (`id_ranking`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `ranking`, `deskripsi`, `p1`, `p1_desk`, `p2`, `p2_desk`, `p3`, `p3_desk`) VALUES (2, 1, 1, 3, 1, 2, 'Peringkat 2 Kelas VII-A', 'Juara 2 Lomba Cerdas Cermat', 'Tingkat Kecamatan', '', '', '', '');

DROP TABLE IF EXISTS `cbt2_rapor_data_fisik`;
CREATE TABLE `cbt2_rapor_data_fisik` (
  `id_fisik` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `nama_fisik` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_data_fisik` (`id_fisik`, `id_kelas`, `id_tp`, `id_smt`, `nama_fisik`) VALUES (1, 1, 3, 1, 'Pemeriksaan Kesehatan Semester Ganjil');

DROP TABLE IF EXISTS `cbt2_rapor_fisik`;
CREATE TABLE `cbt2_rapor_fisik` (
  `id_fisik` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `kondisi` longtext DEFAULT NULL,
  `tinggi` double DEFAULT NULL,
  `berat` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_fisik` (`id_fisik`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `kondisi`, `tinggi`, `berat`) VALUES (1, 1, 1, 3, 1, '{"penglihatan":"Baik","pendengaran":"Baik","gigi":"Baik","lain":"Sehat"}', 158, 48);
INSERT INTO `cbt2_rapor_fisik` (`id_fisik`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `kondisi`, `tinggi`, `berat`) VALUES (2, 1, 2, 3, 1, '{"penglihatan":"Baik","pendengaran":"Baik","gigi":"Baik","lain":"Sehat"}', 154, 45);

DROP TABLE IF EXISTS `cbt2_rapor_data_catatan`;
CREATE TABLE `cbt2_rapor_data_catatan` (
  `id_catatan` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `jenis` double DEFAULT NULL,
  `kode` double DEFAULT NULL,
  `deskripsi` longtext DEFAULT NULL,
  `rank` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_data_catatan` (`id_catatan`, `id_tp`, `id_smt`, `id_kelas`, `jenis`, `kode`, `deskripsi`, `rank`) VALUES (1, 3, 1, 1, 1, 1, 'Pertahankan prestasi belajar dan tingkatkan keaktifan berorganisasi.', '1');

DROP TABLE IF EXISTS `cbt2_rapor_catatan_wali`;
CREATE TABLE `cbt2_rapor_catatan_wali` (
  `id_catatan_wali` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_kelas` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `nilai` longtext DEFAULT NULL,
  `deskripsi` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_catatan_wali` (`id_catatan_wali`, `id_tp`, `id_smt`, `id_kelas`, `id_siswa`, `nilai`, `deskripsi`) VALUES (1, 3, 1, 1, 1, '{"sakit":1,"izin":0,"alpa":0}', 'Pertahankan semangat belajar dan kedisiplinan yang sudah sangat baik.');
INSERT INTO `cbt2_rapor_catatan_wali` (`id_catatan_wali`, `id_tp`, `id_smt`, `id_kelas`, `id_siswa`, `nilai`, `deskripsi`) VALUES (2, 3, 1, 1, 2, '{"sakit":0,"izin":1,"alpa":0}', 'Prestasi akademik sangat membanggakan, terus kembangkan potensi diri.');

DROP TABLE IF EXISTS `cbt2_rapor_naik`;
CREATE TABLE `cbt2_rapor_naik` (
  `id_naik` double DEFAULT NULL,
  `id_tp` double DEFAULT NULL,
  `id_smt` double DEFAULT NULL,
  `id_siswa` double DEFAULT NULL,
  `naik` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_rapor_naik` (`id_naik`, `id_tp`, `id_smt`, `id_siswa`, `naik`) VALUES (1, 3, 1, 1, 1);
INSERT INTO `cbt2_rapor_naik` (`id_naik`, `id_tp`, `id_smt`, `id_siswa`, `naik`) VALUES (2, 3, 1, 2, 1);

DROP TABLE IF EXISTS `cbt2_master_hari_efektif`;
CREATE TABLE `cbt2_master_hari_efektif` (
  `id_hari_efektif` double DEFAULT NULL,
  `jml_hari_efektif` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_master_hari_efektif` (`id_hari_efektif`, `jml_hari_efektif`) VALUES (1, 112);

DROP TABLE IF EXISTS `cbt2_buku_induk`;
CREATE TABLE `cbt2_buku_induk` (
  `id_siswa` double DEFAULT NULL,
  `uid` longtext DEFAULT NULL,
  `nisn` longtext DEFAULT NULL,
  `nis` longtext DEFAULT NULL,
  `nama` longtext DEFAULT NULL,
  `jenis_kelamin` longtext DEFAULT NULL,
  `tempat_lahir` longtext DEFAULT NULL,
  `tanggal_lahir` longtext DEFAULT NULL,
  `agama` longtext DEFAULT NULL,
  `status_keluarga` longtext DEFAULT NULL,
  `anak_ke` double DEFAULT NULL,
  `alamat` longtext DEFAULT NULL,
  `hp` longtext DEFAULT NULL,
  `nama_ayah` longtext DEFAULT NULL,
  `nama_ibu` longtext DEFAULT NULL,
  `sekolah_asal` longtext DEFAULT NULL,
  `kelas_awal` double DEFAULT NULL,
  `tahun_masuk` longtext DEFAULT NULL,
  `tahun_lulus` longtext DEFAULT NULL,
  `no_ijazah` longtext DEFAULT NULL,
  `status` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_buku_induk` (`id_siswa`, `uid`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `agama`, `status_keluarga`, `anak_ke`, `alamat`, `hp`, `nama_ayah`, `nama_ibu`, `sekolah_asal`, `kelas_awal`, `tahun_masuk`, `tahun_lulus`, `no_ijazah`, `status`) VALUES (101, 'uid-alumni-1', '0061234901', '192007011', 'Raka Mahendra Putra', 'L', 'Bogor', '2006-04-12', 'Islam', '1', 1, 'Jl. Pahlawan No. 18, Bogor', '085712340001', 'Sutrisno', 'Mulyani', 'SDN 01 Cibinong', 7, '2019', '2022', 'DN-02/SMP/2022/00142', 2);
INSERT INTO `cbt2_buku_induk` (`id_siswa`, `uid`, `nisn`, `nis`, `nama`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `agama`, `status_keluarga`, `anak_ke`, `alamat`, `hp`, `nama_ayah`, `nama_ibu`, `sekolah_asal`, `kelas_awal`, `tahun_masuk`, `tahun_lulus`, `no_ijazah`, `status`) VALUES (102, 'uid-alumni-2', '0061234902', '192007012', 'Citra Kirana Dewi', 'P', 'Jakarta', '2006-09-05', 'Islam', '1', 2, 'Jl. Siliwangi No. 7, Bogor', '085712340002', 'Hendarto', 'Kartika', 'SDN 02 Cibinong', 7, '2019', '2022', 'DN-02/SMP/2022/00143', 2);

DROP TABLE IF EXISTS `cbt2_log`;
CREATE TABLE `cbt2_log` (
  `id_log` double DEFAULT NULL,
  `log_time` longtext DEFAULT NULL,
  `id_user` double DEFAULT NULL,
  `id_group` double DEFAULT NULL,
  `name_group` longtext DEFAULT NULL,
  `log_type` double DEFAULT NULL,
  `log_desc` longtext DEFAULT NULL,
  `address` longtext DEFAULT NULL,
  `agent` longtext DEFAULT NULL,
  `device` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

INSERT INTO `cbt2_log` (`id_log`, `log_time`, `id_user`, `id_group`, `name_group`, `log_type`, `log_desc`, `address`, `agent`, `device`) VALUES (2, '2026-12-23 05:27:03', 1, 1, 'admin', 1, 'Login berhasil (admin)', '127.0.0.1', 'curl/7.88.1', 'Browser');
INSERT INTO `cbt2_log` (`id_log`, `log_time`, `id_user`, `id_group`, `name_group`, `log_type`, `log_desc`, `address`, `agent`, `device`) VALUES (1, '2026-12-22 06:30:00', 1, 1, 'admin', 1, 'Inisialisasi database CBT2 v1.5.3', '127.0.0.1', 'System', 'Server');

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
