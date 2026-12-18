-- Seeder Script (Data Contoh Lengkap 30 Tabel)
-- SIM-PRESTASI PILKOM (db_sim_prestasi_pilkom)
-- Password seluruh akun demo: Pilkom2026!

USE db_sim_prestasi_pilkom;

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE Kompetisi_Persyaratan;
TRUNCATE TABLE Kompetisi_Kategori;
TRUNCATE TABLE Kompetisi_Dosen;
TRUNCATE TABLE Tim_Mahasiswa;
TRUNCATE TABLE Riwayat_Status_Pendaftaran;
TRUNCATE TABLE Kompetisi_Mahasiswa;
TRUNCATE TABLE Pengguna_Peran;
TRUNCATE TABLE Laporan_Prestasi;
TRUNCATE TABLE Media_Dokumentasi;
TRUNCATE TABLE Verifikasi_Prestasi;
TRUNCATE TABLE Dokumen_Prestasi;
TRUNCATE TABLE Prestasi;
TRUNCATE TABLE Hasil_Kompetisi;
TRUNCATE TABLE Tim;
TRUNCATE TABLE Jadwal_Kompetisi;
TRUNCATE TABLE Kompetisi;
TRUNCATE TABLE Dosen;
TRUNCATE TABLE Mahasiswa;
TRUNCATE TABLE Pengguna;
TRUNCATE TABLE Status_Verifikasi;
TRUNCATE TABLE Jenis_Dokumen;
TRUNCATE TABLE Jenis_Prestasi;
TRUNCATE TABLE Status_Pendaftaran;
TRUNCATE TABLE Persyaratan;
TRUNCATE TABLE Penyelenggara;
TRUNCATE TABLE Tingkat_Kompetisi;
TRUNCATE TABLE Kategori_Kompetisi;
TRUNCATE TABLE Periode_Akademik;
TRUNCATE TABLE Program_Studi;
TRUNCATE TABLE Peran;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Peran (5 baris)
INSERT INTO Peran (id_peran, nama_peran, deskripsi_kewenangan) VALUES
(1, 'Admin', 'Pengelola penuh program studi, data master, kompetisi, penugasan koordinator, dan laporan prestasi.'),
(2, 'Mahasiswa', 'Mendaftar kompetisi, membentuk tim, mencatat hasil, mengajukan prestasi, dan mengarsipkan dokumentasi.'),
(3, 'Dosen Koordinator', 'Memantau keikutsertaan mahasiswa bimbingan, mencatat hasil kompetisi, dan mengarsipkan dokumentasi.'),
(4, 'Verifikator', 'Memeriksa keabsahan dokumen prestasi dan menetapkan status verifikasi beserta catatan.'),
(5, 'Pimpinan Prodi', 'Melihat ringkasan capaian prestasi dan laporan rekapitulasi program studi.');

-- 2. Program_Studi (5 baris)
INSERT INTO Program_Studi (id_prodi, kode_prodi, nama_prodi, jenjang) VALUES
(1, 'PILKOM', 'Pendidikan Ilmu Komputer', 'S1'),
(2, 'ILKOM', 'Ilmu Komputer', 'S1'),
(3, 'PMAT', 'Pendidikan Matematika', 'S1'),
(4, 'PFIS', 'Pendidikan Fisika', 'S1'),
(5, 'PBIO', 'Pendidikan Biologi', 'S1');

-- 3. Periode_Akademik (5 baris)
INSERT INTO Periode_Akademik (id_periode, tahun_akademik, semester, tanggal_mulai, tanggal_selesai) VALUES
(1, '2024/2025', 'Ganjil', '2024-09-01', '2025-01-31'),
(2, '2024/2025', 'Genap', '2025-02-01', '2025-07-31'),
(3, '2025/2026', 'Ganjil', '2025-09-01', '2026-01-31'),
(4, '2025/2026', 'Genap', '2026-02-01', '2026-07-31'),
(5, '2026/2027', 'Ganjil', '2026-09-01', '2027-01-31');

-- 4. Kategori_Kompetisi (6 baris)
INSERT INTO Kategori_Kompetisi (id_kategori, nama_kategori, deskripsi) VALUES
(1, 'Pemrograman & Algoritma', 'Kompetisi pemecahan masalah algoritmik dan competitive programming.'),
(2, 'Pengembangan Perangkat Lunak & UI/UX', 'Rancang bangun aplikasi web/mobile, desain antarmuka, dan pengalaman pengguna.'),
(3, 'Data Science & Kecerdasan Buatan', 'Analisis data, machine learning, dan penerapan AI untuk solusi nyata.'),
(4, 'Karya Tulis Ilmiah & Inovasi Pembelajaran', 'Penulisan artikel ilmiah, media ajar digital, dan microteaching inovatif.'),
(5, 'Keamanan Siber (CTF)', 'Capture The Flag, forensik digital, kriptografi, dan keamanan jaringan.'),
(6, 'Pengembangan Game & Multimedia', 'Perancangan gim edukasi, animasi, dan multimedia interaktif.');

-- 5. Tingkat_Kompetisi (5 baris)
INSERT INTO Tingkat_Kompetisi (id_tingkat, nama_tingkat, keterangan) VALUES
(1, 'Kampus / Internal', 'Kompetisi tingkat universitas, fakultas, atau himpunan mahasiswa.'),
(2, 'Regional / Provinsi', 'Kompetisi tingkat wilayah Jawa Barat atau antardaerah.'),
(3, 'Nasional', 'Kompetisi tingkat nasional yang diikuti perguruan tinggi se-Indonesia.'),
(4, 'Regional Internasional', 'Kompetisi kawasan ASEAN atau Asia-Pasifik.'),
(5, 'Internasional', 'Kompetisi berskala global lintas negara.');

-- 6. Penyelenggara (6 baris)
INSERT INTO Penyelenggara (id_penyelenggara, nama_penyelenggara, jenis_penyelenggara, kontak) VALUES
(1, 'Balai Pengembangan Talenta Indonesia (Kemendikbudristek)', 'Pemerintah / Nasional', 'puspresnas@kemdikbud.go.id'),
(2, 'Universitas Pendidikan Indonesia (UPI)', 'Perguruan Tinggi', 'kemahasiswaan@upi.edu'),
(3, 'Fasilkom Universitas Indonesia', 'Perguruan Tinggi', 'compfest@cs.ui.ac.id'),
(4, 'ICPC Asia Pacific Foundation', 'Organisasi Internasional', 'support@icpc.global'),
(5, 'Badan Siber dan Sandi Negara (BSSN)', 'Lembaga Pemerintah', 'cyberjawara@bssn.go.id'),
(6, 'Asosiasi Pendidikan Ilmu Komputer Indonesia', 'Asosiasi Akademik', 'sekretariat@apiki.or.id');

-- 7. Persyaratan (6 baris)
INSERT INTO Persyaratan (id_persyaratan, nama_persyaratan, deskripsi_persyaratan) VALUES
(1, 'Kartu Tanda Mahasiswa (KTM) Aktif', 'Scan/foto KTM mahasiswa aktif semester berjalan.'),
(2, 'Surat Rekomendasi Program Studi', 'Surat pengantar resmi yang ditandatangani Ketua Prodi Pendidikan Ilmu Komputer.'),
(3, 'Proposal / Abstrak Karya', 'Dokumen ringkasan ide atau rancangan sistem dalam format PDF.'),
(4, 'Transkrip Nilai Sementara', 'Rekap nilai akademik terbaru yang disahkan pembimbing akademik.'),
(5, 'Pakta Integritas Orisinalitas Karya', 'Surat pernyataan keaslian karya yang belum pernah menjuarai lomba sejenis.'),
(6, 'Daftar Anggota Tim & Dosen Pendamping', 'Formulir susunan ketua, anggota tim, dan dosen koordinator.');

-- 8. Status_Pendaftaran (5 baris)
INSERT INTO Status_Pendaftaran (id_status, nama_status, keterangan) VALUES
(1, 'Menunggu Persetujuan', 'Pendaftaran baru masuk dan menunggu peninjauan koordinator/admin.'),
(2, 'Terdaftar', 'Peserta telah resmi terdaftar dan memenuhi syarat awal kompetisi.'),
(3, 'Lolos Seleksi', 'Peserta lolos tahap penyisihan menuju babak semifinal/final.'),
(4, 'Selesai Mengikuti', 'Peserta telah menuntaskan seluruh rangkaian kompetisi.'),
(5, 'Dibatalkan', 'Pendaftaran dibatalkan oleh peserta atau tidak memenuhi syarat.');

-- 9. Jenis_Prestasi (5 baris)
INSERT INTO Jenis_Prestasi (id_jenis_prestasi, nama_jenis, deskripsi) VALUES
(1, 'Juara Kompetisi Akademik', 'Peringkat 1, 2, atau 3 pada lomba bidang keilmuan dan teknologi.'),
(2, 'Juara Kompetisi Non-Akademik', 'Capaian kejuaraan bidang seni, olahraga, atau kepemimpinan.'),
(3, 'Finalis / Harapan', 'Capaian finalis nasional/internasional atau juara harapan.'),
(4, 'Best Paper / Best Innovation', 'Penghargaan kategori naskah terbaik atau inovasi teknologi terbaik.'),
(5, 'Honorable Mention', 'Penghargaan apresiasi khusus dari dewan juri kompetisi.');

-- 10. Jenis_Dokumen (5 baris)
INSERT INTO Jenis_Dokumen (id_jenis_dokumen, nama_jenis, keterangan) VALUES
(1, 'Sertifikat Kejuaraan', 'Sertifikat resmi pemenang/peserta dari penyelenggara.'),
(2, 'Piagam Penghargaan', 'Piagam atau surat penghargaan resmi.'),
(3, 'SK / Pengumuman Resmi Juara', 'Salinan surat keputusan atau berita acara penetapan pemenang.'),
(4, 'Surat Tugas Dosen & Mahasiswa', 'Surat tugas resmi keberangkatan atau keikutsertaan dari fakultas/prodi.'),
(5, 'Laporan / Karya Akhir Lomba', 'Naskah atau dokumentasi teknis karya yang dilombakan.');

-- 11. Status_Verifikasi (5 baris)
INSERT INTO Status_Verifikasi (id_status_verif, nama_status, keterangan) VALUES
(1, 'Pending', 'Pengajuan prestasi baru masuk dan belum diperiksa verifikator.'),
(2, 'Dalam Peninjauan', 'Dokumen dan klaim prestasi sedang diperiksa oleh verifikator.'),
(3, 'Terverifikasi', 'Prestasi dan bukti pendukung dinyatakan valid dan sah.'),
(4, 'Perlu Revisi', 'Bukti kurang lengkap atau ada ketidaksesuaian data yang perlu diperbaiki mahasiswa.'),
(5, 'Ditolak', 'Pengajuan prestasi tidak memenuhi syarat atau bukti tidak valid.');

-- 12. Pengguna (16 baris) - Password semua: Pilkom2026!
INSERT INTO Pengguna (id_pengguna, username, email, password_hash, status_aktif) VALUES
(1,  'admin.pilkom',    'admin.pilkom@upi.edu',      '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(2,  'yogi.prasetyo',   'yogi.prasetyo@upi.edu',     '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(3,  'nusuki.pilkom',   'nusuki@upi.edu',            '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(4,  'asep.wahyudin',   'asep.wahyudin@upi.edu',     '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(5,  'erlend.surya',    'erlend.surya@upi.edu',      '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(6,  'anas.abdillah',   'anas.abdillah@upi.edu',     '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(7,  'rizky.pratama',   'rizky.pratama@upi.edu',     '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(8,  'nadia.putri',     'nadia.putri@upi.edu',       '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(9,  'fajar.nugraha',   'fajar.nugraha@upi.edu',     '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(10, 'siti.rahmawati',  'siti.rahmawati@upi.edu',    '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(11, 'bagas.setiawan',  'bagas.setiawan@upi.edu',    '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(12, 'dinda.kartika',   'dinda.kartika@upi.edu',     '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(13, 'ilham.maulana',   'ilham.maulana@upi.edu',     '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(14, 'zahra.amalia',    'zahra.amalia@upi.edu',      '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(15, 'dimas.wijaya',    'dimas.wijaya@upi.edu',      '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Aktif'),
(16, 'rina.melati',     'rina.melati@upi.edu',       '$2y$10$rVXM8.e2QbS4se3Qy0x2fO0bqhSR.tk3gvJrm0KJcvI7YGfqoHWkm', 'Nonaktif');

-- 13. Pengguna_Peran (multi-role demo)
INSERT INTO Pengguna_Peran (id_pengguna, id_peran) VALUES
(1, 1), (1, 4),          -- Admin juga bisa Verifikator
(2, 3), (2, 4),          -- Pak Yogi: Dosen Koordinator + Verifikator
(3, 3), (3, 4), (3, 5),  -- Bu Nusuki: Dosen Koordinator + Verifikator + Pimpinan Prodi
(4, 3), (4, 4),
(5, 3),
(6, 2),                 -- Anas Abdillah: Mahasiswa (Pilkom 3A)
(7, 2),
(8, 2),
(9, 2),
(10, 2),
(11, 2),
(12, 2),
(13, 2),
(14, 2),
(15, 2),
(16, 2);

-- 14. Dosen (5 baris)
INSERT INTO Dosen (id_dosen, id_pengguna, id_prodi, NIP, nama_lengkap, email, nomor_telepon) VALUES
(1, 2, 1, '199104122020121004', 'Yogi Prasetyo, S.Kom., M.Kom.', 'yogi.prasetyo@upi.edu', '081234560001'),
(2, 3, 1, '198608192014042001', 'Nusuki Syariati Fathimah, S.Pd., M.Pd.', 'nusuki@upi.edu', '081234560002'),
(3, 4, 1, '198205102008121003', 'Asep Wahyudin, S.Kom., M.T.', 'asep.wahyudin@upi.edu', '081234560003'),
(4, 5, 1, '198911252019031009', 'Erlend Surya Pratama, M.Kom.', 'erlend.surya@upi.edu', '081234560004'),
(5, NULL, 2, '198503172012121002', 'Dr. Rasim, M.T.', 'rasim@upi.edu', '081234560005');

-- 15. Mahasiswa (11 baris)
INSERT INTO Mahasiswa (id_mahasiswa, id_pengguna, id_prodi, NIM, nama_lengkap, angkatan, email, status_mahasiswa) VALUES
(1,  6,  1, '2500087', 'Anas Abdillah',       2025, 'anas.abdillah@upi.edu',  'Aktif'),
(2,  7,  1, '2500112', 'Rizky Pratama',       2025, 'rizky.pratama@upi.edu',  'Aktif'),
(3,  8,  1, '2500145', 'Nadia Putri Aulia',   2025, 'nadia.putri@upi.edu',    'Aktif'),
(4,  9,  1, '2401021', 'Fajar Nugraha',       2024, 'fajar.nugraha@upi.edu',  'Aktif'),
(5,  10, 1, '2401055', 'Siti Rahmawati',      2024, 'siti.rahmawati@upi.edu', 'Aktif'),
(6,  11, 1, '2401089', 'Bagas Setiawan',      2024, 'bagas.setiawan@upi.edu', 'Aktif'),
(7,  12, 1, '2302014', 'Dinda Kartika Sari',  2023, 'dinda.kartika@upi.edu',  'Aktif'),
(8,  13, 1, '2302048', 'Ilham Maulana',       2023, 'ilham.maulana@upi.edu',  'Aktif'),
(9,  14, 1, '2500190', 'Zahra Amalia',        2025, 'zahra.amalia@upi.edu',   'Aktif'),
(10, 15, 2, '2403011', 'Dimas Wijaya',        2024, 'dimas.wijaya@upi.edu',   'Aktif'),
(11, 16, 1, '2200501', 'Rina Melati',         2022, 'rina.melati@upi.edu',    'Lulus');

-- 16. Kompetisi (8 baris)
INSERT INTO Kompetisi (id_kompetisi, id_periode, id_tingkat, id_penyelenggara, nama_kompetisi, deskripsi, tanggal_mulai, tanggal_selesai, tautan_informasi) VALUES
(1, 3, 3, 1, 'GEMASTIK XVIII 2025 - Divisi Pemrograman', 'Pagelaran Mahasiswa Nasional Bidang Teknologi Informasi dan Komunikasi cabang pemrograman kompetitif.', '2025-09-10', '2025-11-15', 'https://gemastik.kemdikbud.go.id'),
(2, 3, 3, 1, 'LIDM 2025 - Inovasi Teknologi Digital Pendidikan', 'Lomba Inovasi Digital Mahasiswa kategori pengembangan media pembelajaran berbasis web/AI.', '2025-09-20', '2025-11-28', 'https://lidm.kemdikbud.go.id'),
(3, 4, 3, 3, 'COMPFEST 17 - Software Engineering Academy', 'Kompetisi rancang bangun aplikasi berdampak sosial tingkat nasional oleh Fasilkom UI.', '2026-03-01', '2026-06-20', 'https://compfest.id'),
(4, 4, 1, 2, 'UPI Hackathon & Innovation Day 2026', 'Kompetisi pengembangan prototipe solusi kampus cerdas antar mahasiswa UPI.', '2026-04-05', '2026-04-20', 'https://kemahasiswaan.upi.edu'),
(5, 4, 4, 4, 'ICPC Asia Jakarta Regional Contest 2026', 'Kompetisi pemrograman kompetitif tingkat regional Asia-Pasifik.', '2026-05-10', '2026-07-12', 'https://icpc.global'),
(6, 5, 3, 5, 'Cyber Jawara National CTF 2026', 'Kompetisi keamanan siber nasional kategori mahasiswa dan profesional.', '2026-09-15', '2026-11-22', 'https://cyberjawara.bssn.go.id'),
(7, 5, 2, 6, 'Lomba Media Pembelajaran Pilkom Se-Jawa Barat', 'Kompetisi pembuatan media ajar informatika inovatif tingkat provinsi.', '2026-10-01', '2026-11-30', 'https://apiki.or.id'),
(8, 5, 5, 4, 'Global EdTech AI Challenge 2026', 'Kompetisi internasional penerapan kecerdasan buatan untuk pendidikan inklusif.', '2026-10-15', '2026-12-10', 'https://edtech-ai.org');

-- 17. Kompetisi_Kategori
INSERT INTO Kompetisi_Kategori (id_kompetisi, id_kategori) VALUES
(1, 1),
(2, 4), (2, 6),
(3, 2), (3, 3),
(4, 2), (4, 3),
(5, 1),
(6, 5),
(7, 4), (7, 6),
(8, 3), (8, 4);

-- 18. Kompetisi_Persyaratan
INSERT INTO Kompetisi_Persyaratan (id_kompetisi, id_persyaratan) VALUES
(1, 1), (1, 2), (1, 6),
(2, 1), (2, 2), (2, 3), (2, 5),
(3, 1), (3, 3), (3, 6),
(4, 1), (4, 3),
(5, 1), (5, 2), (5, 4),
(6, 1), (6, 2),
(7, 1), (7, 3), (7, 5),
(8, 1), (8, 2), (8, 3), (8, 4);

-- 19. Kompetisi_Dosen
INSERT INTO Kompetisi_Dosen (id_kompetisi, id_dosen, peran_pendamping) VALUES
(1, 1, 'Dosen Koordinator Utama'),
(1, 3, 'Pembimbing Algoritma'),
(2, 2, 'Dosen Koordinator Utama'),
(3, 1, 'Dosen Koordinator Utama'),
(4, 2, 'Dosen Koordinator Utama'),
(5, 3, 'Coach ICPC'),
(6, 4, 'Dosen Koordinator Keamanan Siber'),
(7, 2, 'Dosen Koordinator Media'),
(8, 1, 'Dosen Pembimbing AI');

-- 20. Jadwal_Kompetisi (20 baris)
INSERT INTO Jadwal_Kompetisi (id_jadwal, id_kompetisi, tanggal_kegiatan, waktu_mulai, waktu_selesai, keterangan) VALUES
(1,  1, '2025-09-10', '08:00:00', '23:59:00', 'Pembukaan pendaftaran tim GEMASTIK'),
(2,  1, '2025-10-05', '09:00:00', '14:00:00', 'Babak penyisihan daring pemrograman'),
(3,  1, '2025-11-14', '08:30:00', '16:00:00', 'Final nasional & penganugerahan'),
(4,  2, '2025-09-20', '08:00:00', '23:59:00', 'Unggah proposal & video prototipe LIDM'),
(5,  2, '2025-11-27', '09:00:00', '17:00:00', 'Presentasi finalis di hadapan dewan juri'),
(6,  3, '2026-03-01', '09:00:00', '21:00:00', 'Pendaftaran dan pengumpulan proposal produk'),
(7,  3, '2026-05-15', '13:00:00', '17:00:00', 'Demo day & mentoring intensif'),
(8,  3, '2026-06-20', '09:00:00', '16:00:00', 'Final pitch COMPFEST 17'),
(9,  4, '2026-04-05', '08:00:00', '17:00:00', 'Technical meeting UPI Hackathon'),
(10, 4, '2026-04-19', '08:00:00', '20:00:00', 'Coding sprint & penjurian di FPMIPA'),
(11, 5, '2026-05-10', '09:00:00', '12:00:00', 'Registrasi tim regional Asia Jakarta'),
(12, 5, '2026-07-11', '09:00:00', '14:00:00', 'Warm-up & main contest 5 jam'),
(13, 6, '2026-09-15', '08:00:00', '23:59:00', 'Pendaftaran CTF Cyber Jawara'),
(14, 6, '2026-10-18', '09:00:00', '21:00:00', 'Babak kualifikasi Jeopardy CTF'),
(15, 6, '2026-11-21', '08:00:00', '17:00:00', 'Final Attack-Defense CTF'),
(16, 7, '2026-10-01', '08:00:00', '17:00:00', 'Pendaftaran & submit media ajar'),
(17, 7, '2026-11-29', '09:00:00', '15:00:00', 'Pameran & uji coba media pembelajaran'),
(18, 8, '2026-10-15', '08:00:00', '23:59:00', 'Submission paper & prototipe EdTech AI'),
(19, 8, '2026-11-25', '19:00:00', '21:00:00', 'Pengumuman shortlist internasional'),
(20, 8, '2026-12-10', '14:00:00', '18:00:00', 'International online grand final');

-- 21. Tim (8 baris)
INSERT INTO Tim (id_tim, id_kompetisi, id_ketua, nama_tim, tanggal_dibentuk, keterangan) VALUES
(1, 1, 1, 'Pilkom AlgoStrike',    '2025-09-12', 'Tim pemrograman kompetitif angkatan 2025'),
(2, 2, 3, 'EduTech Nusantara',    '2025-09-22', 'Tim pengembangan media ajar interaktif LIDM'),
(3, 3, 4, 'Isola DevSquad',       '2026-03-04', 'Tim rekayasa perangkat lunak COMPFEST'),
(4, 4, 1, 'Pilkom SmartCampus',   '2026-04-06', 'Tim prototipe kampus cerdas UPI'),
(5, 5, 7, 'UPI RecursiveForce',   '2026-05-12', 'Tim ICPC Regional Jakarta'),
(6, 6, 8, 'BumiSiliwangiSec',     '2026-09-17', 'Tim CTF keamanan siber Pilkom'),
(7, 7, 2, 'MediaKreatif Pilkom',  '2026-10-03', 'Tim media pembelajaran se-Jawa Barat'),
(8, 8, 1, 'AksaraAI Edu',         '2026-10-18', 'Tim inovasi AI pendidikan internasional');

-- 22. Tim_Mahasiswa (22 baris)
INSERT INTO Tim_Mahasiswa (id_tim, id_mahasiswa, peran_anggota) VALUES
(1, 1, 'Ketua'), (1, 2, 'Anggota'), (1, 9, 'Anggota'),
(2, 3, 'Ketua'), (2, 1, 'Anggota'), (2, 5, 'Anggota'),
(3, 4, 'Ketua'), (3, 5, 'Anggota'), (3, 6, 'Anggota'),
(4, 1, 'Ketua'), (4, 3, 'Anggota'), (4, 2, 'Anggota'),
(5, 7, 'Ketua'), (5, 8, 'Anggota'), (5, 4, 'Anggota'),
(6, 8, 'Ketua'), (6, 6, 'Anggota'), (6, 10, 'Anggota'),
(7, 2, 'Ketua'), (7, 9, 'Anggota'),
(8, 1, 'Ketua'), (8, 3, 'Anggota');

-- 23. Kompetisi_Mahasiswa (22 baris transaksi)
INSERT INTO Kompetisi_Mahasiswa (id_kompetisi_mahasiswa, id_kompetisi, id_mahasiswa, id_status, tanggal_daftar) VALUES
(1,  1, 1, 4, '2025-09-12 10:15:00'),
(2,  1, 2, 4, '2025-09-12 10:18:00'),
(3,  1, 9, 4, '2025-09-12 10:25:00'),
(4,  2, 3, 4, '2025-09-22 14:00:00'),
(5,  2, 1, 4, '2025-09-22 14:05:00'),
(6,  2, 5, 4, '2025-09-22 14:12:00'),
(7,  3, 4, 4, '2026-03-04 09:30:00'),
(8,  3, 5, 4, '2026-03-04 09:35:00'),
(9,  3, 6, 4, '2026-03-04 09:40:00'),
(10, 4, 1, 4, '2026-04-06 11:00:00'),
(11, 4, 2, 4, '2026-04-06 11:05:00'),
(12, 4, 3, 4, '2026-04-06 11:10:00'),
(13, 5, 7, 4, '2026-05-12 13:20:00'),
(14, 5, 8, 4, '2026-05-12 13:25:00'),
(15, 5, 4, 4, '2026-05-12 13:30:00'),
(16, 6, 8, 4, '2026-09-17 15:00:00'),
(17, 6, 6, 4, '2026-09-17 15:05:00'),
(18, 7, 2, 4, '2026-10-03 08:45:00'),
(19, 7, 9, 4, '2026-10-03 08:50:00'),
(20, 8, 1, 3, '2026-10-18 16:00:00'),
(21, 8, 3, 3, '2026-10-18 16:05:00'),
(22, 6, 10, 2, '2026-09-18 09:00:00');

-- 24. Riwayat_Status_Pendaftaran (22 baris)
INSERT INTO Riwayat_Status_Pendaftaran (id_riwayat, id_kompetisi_mahasiswa, waktu_perubahan, catatan_perubahan) VALUES
(1,  1,  '2025-09-12 10:15:00', 'Pendaftaran awal tim Pilkom AlgoStrike disetujui.'),
(2,  1,  '2025-11-15 17:00:00', 'Kompetisi selesai diikuti hingga babak final.'),
(3,  2,  '2025-09-12 10:18:00', 'Terdaftar sebagai anggota tim Pilkom AlgoStrike.'),
(4,  3,  '2025-09-12 10:25:00', 'Terdaftar sebagai anggota tim Pilkom AlgoStrike.'),
(5,  4,  '2025-09-22 14:00:00', 'Berkas LIDM diverifikasi koordinator.'),
(6,  4,  '2025-11-28 16:30:00', 'Selesai mengikuti babak final LIDM 2025.'),
(7,  5,  '2025-09-22 14:05:00', 'Terdaftar pada tim EduTech Nusantara.'),
(8,  6,  '2025-09-22 14:12:00', 'Terdaftar pada tim EduTech Nusantara.'),
(9,  7,  '2026-03-04 09:30:00', 'Proposal COMPFEST dinyatakan lolos seleksi tahap awal.'),
(10, 7,  '2026-06-20 17:00:00', 'Menyelesaikan grand final COMPFEST 17.'),
(11, 8,  '2026-03-04 09:35:00', 'Status diperbarui menjadi Selesai Mengikuti.'),
(12, 9,  '2026-03-04 09:40:00', 'Status diperbarui menjadi Selesai Mengikuti.'),
(13, 10, '2026-04-06 11:00:00', 'Pendaftaran UPI Hackathon terverifikasi.'),
(14, 11, '2026-04-20 18:00:00', 'Menyelesaikan UPI Hackathon 2026.'),
(15, 12, '2026-04-20 18:00:00', 'Menyelesaikan UPI Hackathon 2026.'),
(16, 13, '2026-05-12 13:20:00', 'Registrasi ICPC Asia Jakarta disetujui prodi.'),
(17, 14, '2026-07-12 16:00:00', 'Menyelesaikan kontes regional ICPC.'),
(18, 16, '2026-09-17 15:00:00', 'Tim CTF BumiSiliwangiSec lolos ke babak final.'),
(19, 17, '2026-11-22 18:00:00', 'Menyelesaikan final Cyber Jawara 2026.'),
(20, 18, '2026-10-03 08:45:00', 'Media pembelajaran terdaftar di panitia APIKI.'),
(21, 20, '2026-11-25 21:00:00', 'Lolos seleksi shortlist Global EdTech AI Challenge.'),
(22, 21, '2026-11-25 21:00:00', 'Lolos seleksi shortlist Global EdTech AI Challenge.');

-- 25. Hasil_Kompetisi (20 baris)
INSERT INTO Hasil_Kompetisi (id_hasil, id_kompetisi, id_tim, id_mahasiswa, peringkat, keterangan_hasil, tanggal_pengumuman) VALUES
(1,  1, 1, 1, 'Juara 2 Nasional',      'Meraih Medali Perak cabang Pemrograman GEMASTIK',       '2025-11-15'),
(2,  1, 1, 2, 'Juara 2 Nasional',      'Anggota tim peraih Medali Perak GEMASTIK',             '2025-11-15'),
(3,  1, 1, 9, 'Juara 2 Nasional',      'Anggota tim peraih Medali Perak GEMASTIK',             '2025-11-15'),
(4,  2, 2, 3, 'Juara 1 Nasional',      'Terbaik divisi Inovasi Teknologi Digital Pendidikan',  '2025-11-28'),
(5,  2, 2, 1, 'Juara 1 Nasional',      'Anggota tim Juara 1 LIDM 2025',                        '2025-11-28'),
(6,  2, 2, 5, 'Juara 1 Nasional',      'Anggota tim Juara 1 LIDM 2025',                        '2025-11-28'),
(7,  3, 3, 4, 'Juara 3 Nasional',      'Peringkat 3 Software Engineering Academy COMPFEST 17',   '2026-06-20'),
(8,  3, 3, 5, 'Juara 3 Nasional',      'Anggota tim Peringkat 3 COMPFEST 17',                  '2026-06-20'),
(9,  3, 3, 6, 'Juara 3 Nasional',      'Anggota tim Peringkat 3 COMPFEST 17',                  '2026-06-20'),
(10, 4, 4, 1, 'Juara 1 Kampus',        'Juara Utama UPI Hackathon & Innovation Day 2026',      '2026-04-20'),
(11, 4, 4, 2, 'Juara 1 Kampus',        'Anggota tim Juara 1 UPI Hackathon 2026',               '2026-04-20'),
(12, 4, 4, 3, 'Juara 1 Kampus',        'Anggota tim Juara 1 UPI Hackathon 2026',               '2026-04-20'),
(13, 5, 5, 7, 'Honorable Mention',     'Menyelesaikan 5 soal pada ICPC Asia Jakarta Regional',  '2026-07-12'),
(14, 5, 5, 8, 'Honorable Mention',     'Anggota tim Honorable Mention ICPC Asia Jakarta',      '2026-07-12'),
(15, 5, 5, 4, 'Honorable Mention',     'Anggota tim Honorable Mention ICPC Asia Jakarta',      '2026-07-12'),
(16, 6, 6, 8, 'Finalis Nasional',      'Peringkat 6 Besar Final Cyber Jawara CTF',             '2026-11-22'),
(17, 6, 6, 6, 'Finalis Nasional',      'Anggota tim Finalis Cyber Jawara CTF',                 '2026-11-22'),
(18, 7, 7, 2, 'Juara 2 Provinsi',      'Juara 2 Lomba Media Pembelajaran Se-Jawa Barat',       '2026-11-30'),
(19, 7, 7, 9, 'Juara 2 Provinsi',      'Anggota tim Juara 2 Media Pembelajaran Se-Jawa Barat', '2026-11-30'),
(20, 8, 8, 1, 'Best Innovation Award', 'Penghargaan Best EdTech AI Prototype Global',          '2026-12-10');

-- 26. Prestasi (20 baris)
INSERT INTO Prestasi (id_prestasi, id_mahasiswa, id_hasil, id_jenis_prestasi, nama_prestasi, tanggal_perolehan, deskripsi, status_verifikasi) VALUES
(1,  1, 1,  1, 'Medali Perak GEMASTIK XVIII Pemrograman',            '2025-11-15', 'Prestasi nasional cabang pemrograman kompetitif.', 'Terverifikasi'),
(2,  2, 2,  1, 'Medali Perak GEMASTIK XVIII Pemrograman',            '2025-11-15', 'Anggota tim peraih medali perak GEMASTIK XVIII.',  'Terverifikasi'),
(3,  9, 3,  1, 'Medali Perak GEMASTIK XVIII Pemrograman',            '2025-11-15', 'Anggota tim peraih medali perak GEMASTIK XVIII.',  'Terverifikasi'),
(4,  3, 4,  1, 'Juara 1 LIDM Inovasi Teknologi Digital Pendidikan',  '2025-11-28', 'Aplikasi pembelajaran adaptif berbasis gamifikasi.','Terverifikasi'),
(5,  1, 5,  1, 'Juara 1 LIDM Inovasi Teknologi Digital Pendidikan',  '2025-11-28', 'Pengembang backend sistem pembelajaran LIDM.',     'Terverifikasi'),
(6,  5, 6,  1, 'Juara 1 LIDM Inovasi Teknologi Digital Pendidikan',  '2025-11-28', 'Desainer UI/UX dan aset pembelajaran LIDM.',     'Terverifikasi'),
(7,  4, 7,  1, 'Juara 3 Software Engineering Academy COMPFEST 17',   '2026-06-20', 'Sistem manajemen inklusi pendidikan berbasis web.', 'Terverifikasi'),
(8,  5, 8,  1, 'Juara 3 Software Engineering Academy COMPFEST 17',   '2026-06-20', 'Kontributor desain antarmuka COMPFEST 17.',        'Terverifikasi'),
(9,  6, 9,  1, 'Juara 3 Software Engineering Academy COMPFEST 17',   '2026-06-20', 'Pengembang API layanan COMPFEST 17.',             'Terverifikasi'),
(10, 1, 10, 1, 'Juara 1 UPI Hackathon & Innovation Day 2026',        '2026-04-20', 'Prototipe smart attendance berbasis QR dinamis.',  'Terverifikasi'),
(11, 2, 11, 1, 'Juara 1 UPI Hackathon & Innovation Day 2026',        '2026-04-20', 'Pengembang frontend prototipe UPI Hackathon.',     'Terverifikasi'),
(12, 3, 12, 1, 'Juara 1 UPI Hackathon & Innovation Day 2026',        '2026-04-20', 'Perancang konsep bisnis & pitch deck Hackathon.',  'Terverifikasi'),
(13, 7, 13, 5, 'Honorable Mention ICPC Asia Jakarta Regional 2026',  '2026-07-12', 'Capaian penyelesaian 5 problem tingkat Asia.',     'Terverifikasi'),
(14, 8, 14, 5, 'Honorable Mention ICPC Asia Jakarta Regional 2026',  '2026-07-12', 'Anggota tim ICPC Asia Jakarta Regional 2026.',     'Terverifikasi'),
(15, 4, 15, 5, 'Honorable Mention ICPC Asia Jakarta Regional 2026',  '2026-07-12', 'Anggota tim ICPC Asia Jakarta Regional 2026.',     'Dalam Peninjauan'),
(16, 8, 16, 3, 'Finalis Nasional Cyber Jawara CTF 2026',             '2026-11-22', 'Top 6 Nasional kategori keamanan siber.',          'Terverifikasi'),
(17, 6, 17, 3, 'Finalis Nasional Cyber Jawara CTF 2026',             '2026-11-22', 'Anggota tim Top 6 Nasional Cyber Jawara.',         'Perlu Revisi'),
(18, 2, 18, 1, 'Juara 2 Media Pembelajaran Pilkom Se-Jawa Barat',    '2026-11-30', 'Media interaktif simulasi struktur data.',         'Pending'),
(19, 9, 19, 1, 'Juara 2 Media Pembelajaran Pilkom Se-Jawa Barat',    '2026-11-30', 'Media interaktif simulasi struktur data.',         'Pending'),
(20, 1, 20, 4, 'Best Innovation Award Global EdTech AI Challenge',   '2026-12-10', 'Asisten tutor AI untuk pembelajaran algoritma.',   'Pending');

-- 27. Dokumen_Prestasi (20 baris)
INSERT INTO Dokumen_Prestasi (id_dokumen, id_prestasi, id_jenis_dokumen, nama_file, lokasi_file, tanggal_unggah) VALUES
(1,  1,  1, 'sertifikat_gemastik_anas.pdf',      'uploads/dokumen/sertifikat_gemastik_anas.pdf',      '2025-11-18 09:00:00'),
(2,  2,  1, 'sertifikat_gemastik_rizky.pdf',     'uploads/dokumen/sertifikat_gemastik_rizky.pdf',     '2025-11-18 09:10:00'),
(3,  3,  1, 'sertifikat_gemastik_zahra.pdf',     'uploads/dokumen/sertifikat_gemastik_zahra.pdf',     '2025-11-18 09:15:00'),
(4,  4,  1, 'sertifikat_lidm_nadia.pdf',         'uploads/dokumen/sertifikat_lidm_nadia.pdf',         '2025-12-01 10:00:00'),
(5,  5,  1, 'sertifikat_lidm_anas.pdf',          'uploads/dokumen/sertifikat_lidm_anas.pdf',          '2025-12-01 10:05:00'),
(6,  6,  1, 'sertifikat_lidm_siti.pdf',          'uploads/dokumen/sertifikat_lidm_siti.pdf',          '2025-12-01 10:10:00'),
(7,  7,  1, 'sertifikat_compfest_fajar.pdf',     'uploads/dokumen/sertifikat_compfest_fajar.pdf',     '2026-06-23 11:00:00'),
(8,  8,  1, 'sertifikat_compfest_siti.pdf',      'uploads/dokumen/sertifikat_compfest_siti.pdf',      '2026-06-23 11:05:00'),
(9,  9,  1, 'sertifikat_compfest_bagas.pdf',     'uploads/dokumen/sertifikat_compfest_bagas.pdf',     '2026-06-23 11:10:00'),
(10, 10, 2, 'piagam_hackathon_anas.pdf',         'uploads/dokumen/piagam_hackathon_anas.pdf',         '2026-04-22 13:00:00'),
(11, 11, 2, 'piagam_hackathon_rizky.pdf',        'uploads/dokumen/piagam_hackathon_rizky.pdf',        '2026-04-22 13:05:00'),
(12, 12, 2, 'piagam_hackathon_nadia.pdf',        'uploads/dokumen/piagam_hackathon_nadia.pdf',        '2026-04-22 13:10:00'),
(13, 13, 1, 'sertifikat_icpc_dinda.pdf',         'uploads/dokumen/sertifikat_icpc_dinda.pdf',         '2026-07-15 14:00:00'),
(14, 14, 1, 'sertifikat_icpc_ilham.pdf',         'uploads/dokumen/sertifikat_icpc_ilham.pdf',         '2026-07-15 14:05:00'),
(15, 15, 3, 'sk_icpc_fajar.pdf',                 'uploads/dokumen/sk_icpc_fajar.pdf',                 '2026-07-15 14:10:00'),
(16, 16, 1, 'sertifikat_cyberjawara_ilham.pdf',  'uploads/dokumen/sertifikat_cyberjawara_ilham.pdf',  '2026-11-24 15:00:00'),
(17, 17, 4, 'surat_tugas_cyberjawara_bagas.pdf', 'uploads/dokumen/surat_tugas_cyberjawara_bagas.pdf', '2026-11-24 15:10:00'),
(18, 18, 1, 'sertifikat_apiki_rizky.pdf',        'uploads/dokumen/sertifikat_apiki_rizky.pdf',        '2026-12-02 09:30:00'),
(19, 19, 1, 'sertifikat_apiki_zahra.pdf',        'uploads/dokumen/sertifikat_apiki_zahra.pdf',        '2026-12-02 09:35:00'),
(20, 20, 3, 'pengumuman_edtech_ai_anas.pdf',     'uploads/dokumen/pengumuman_edtech_ai_anas.pdf',     '2026-12-12 10:00:00');

-- 28. Verifikasi_Prestasi (20 baris) - Memicu trigger sinkronisasi jika di-insert setelah trigger aktif
INSERT INTO Verifikasi_Prestasi (id_verifikasi, id_prestasi, id_pengguna_verifikator, id_status_verif, tanggal_verifikasi, catatan_verifikator) VALUES
(1,  1,  2, 3, '2025-11-19 10:00:00', 'Sertifikat resmi Kemendikbudristek valid.'),
(2,  2,  2, 3, '2025-11-19 10:05:00', 'Tervalidasi sesuai daftar anggota tim.'),
(3,  3,  2, 3, '2025-11-19 10:10:00', 'Tervalidasi sesuai daftar anggota tim.'),
(4,  4,  3, 3, '2025-12-02 09:00:00', 'Sertifikat Juara 1 LIDM lengkap dan sah.'),
(5,  5,  3, 3, '2025-12-02 09:05:00', 'Dokumen sah sesuai SK panitia LIDM.'),
(6,  6,  3, 3, '2025-12-02 09:10:00', 'Dokumen sah sesuai SK panitia LIDM.'),
(7,  7,  2, 3, '2026-06-24 11:00:00', 'Bukti sertifikat COMPFEST UI terkonfirmasi.'),
(8,  8,  2, 3, '2026-06-24 11:05:00', 'Bukti sertifikat COMPFEST UI terkonfirmasi.'),
(9,  9,  2, 3, '2026-06-24 11:10:00', 'Bukti sertifikat COMPFEST UI terkonfirmasi.'),
(10, 10, 3, 3, '2026-04-23 14:00:00', 'Piagam resmi Kemahasiswaan UPI sesuai.'),
(11, 11, 3, 3, '2026-04-23 14:05:00', 'Piagam resmi Kemahasiswaan UPI sesuai.'),
(12, 12, 3, 3, '2026-04-23 14:10:00', 'Piagam resmi Kemahasiswaan UPI sesuai.'),
(13, 13, 4, 3, '2026-07-16 09:30:00', 'Sertifikat ICPC resmi terverifikasi di icpc.global.'),
(14, 14, 4, 3, '2026-07-16 09:35:00', 'Sertifikat ICPC resmi terverifikasi.'),
(15, 15, 4, 2, '2026-07-16 09:40:00', 'Sedang mencocokkan nama pada portal resmi ICPC.'),
(16, 16, 2, 3, '2026-11-25 16:00:00', 'Sertifikat finalis Cyber Jawara BSSN valid.'),
(17, 17, 2, 4, '2026-11-25 16:10:00', 'Mohon unggah sertifikat finalis resmi, bukan hanya surat tugas.'),
(18, 18, 3, 1, '2026-12-02 10:00:00', 'Masuk antrean verifikasi prodi.'),
(19, 19, 3, 1, '2026-12-02 10:05:00', 'Masuk antrean verifikasi prodi.'),
(20, 20, 2, 1, '2026-12-12 11:00:00', 'Menunggu lampiran sertifikat final dari panitia global.');

-- 29. Media_Dokumentasi (20 baris)
INSERT INTO Media_Dokumentasi (id_media, id_kompetisi, id_prestasi, nama_file, jenis_media, tautan_media, tanggal_unggah) VALUES
(1,  1, 1,    'gemastik_podium_2025.jpg',     'Foto',  'uploads/media/gemastik_podium_2025.jpg',     '2025-11-16 10:00:00'),
(2,  1, 2,    'gemastik_tim_coding.jpg',      'Foto',  'uploads/media/gemastik_tim_coding.jpg',      '2025-11-16 10:05:00'),
(3,  1, NULL, 'aftermovie_gemastik.mp4',      'Video', 'https://youtu.be/demo-gemastik-2025',        '2025-11-17 09:00:00'),
(4,  2, 4,    'lidm_juara1_panggung.jpg',     'Foto',  'uploads/media/lidm_juara1_panggung.jpg',     '2025-11-29 11:00:00'),
(5,  2, 5,    'lidm_presentasi_juri.jpg',     'Foto',  'uploads/media/lidm_presentasi_juri.jpg',     '2025-11-29 11:10:00'),
(6,  2, 6,    'lidm_demo_produk.mp4',         'Video', 'https://youtu.be/demo-lidm-edutech',         '2025-11-30 14:00:00'),
(7,  3, 7,    'compfest_final_ui.jpg',        'Foto',  'uploads/media/compfest_final_ui.jpg',        '2026-06-21 09:00:00'),
(8,  3, 8,    'compfest_pitching.jpg',        'Foto',  'uploads/media/compfest_pitching.jpg',        '2026-06-21 09:15:00'),
(9,  4, 10,   'hackathon_upi_juara1.jpg',     'Foto',  'uploads/media/hackathon_upi_juara1.jpg',     '2026-04-21 08:30:00'),
(10, 4, 11,   'hackathon_sprint_fpmipa.jpg',  'Foto',  'uploads/media/hackathon_sprint_fpmipa.jpg',  '2026-04-21 08:45:00'),
(11, 4, NULL, 'liputan_upi_hackathon.html',   'Tautan','https://berita.upi.edu/hackathon-2026',      '2026-04-22 10:00:00'),
(12, 5, 13,   'icpc_jakarta_tim.jpg',         'Foto',  'uploads/media/icpc_jakarta_tim.jpg',         '2026-07-13 13:00:00'),
(13, 5, 14,   'icpc_scoreboard.png',          'Foto',  'uploads/media/icpc_scoreboard.png',          '2026-07-13 13:10:00'),
(14, 6, 16,   'cyberjawara_finalist.jpg',     'Foto',  'uploads/media/cyberjawara_finalist.jpg',     '2026-11-23 15:00:00'),
(15, 6, NULL, 'cyberjawara_writeup.pdf',      'Tautan','https://github.com/pilkom-upi/ctf-writeup', '2026-11-24 12:00:00'),
(16, 7, 18,   'apiki_pameran_media.jpg',      'Foto',  'uploads/media/apiki_pameran_media.jpg',      '2026-12-01 09:00:00'),
(17, 7, 19,   'apiki_penyerahan_piala.jpg',   'Foto',  'uploads/media/apiki_penyerahan_piala.jpg',   '2026-12-01 09:10:00'),
(18, 8, 20,   'edtech_ai_pitch_global.png',   'Foto',  'uploads/media/edtech_ai_pitch_global.png',   '2026-12-11 16:00:00'),
(19, 8, NULL, 'demo_aksara_ai.mp4',           'Video', 'https://youtu.be/demo-aksara-ai-2026',       '2026-12-11 16:30:00'),
(20, 3, 9,    'compfest_trophy_squad.jpg',    'Foto',  'uploads/media/compfest_trophy_squad.jpg',    '2026-06-21 10:00:00');

-- 30. Laporan_Prestasi (5 baris)
INSERT INTO Laporan_Prestasi (id_laporan, id_periode, periode_awal, periode_akhir, tanggal_cetak, keterangan) VALUES
(1, 1, '2024-09-01', '2025-01-31', '2025-02-05 09:00:00', 'Rekap awal pendataan prestasi Semester Ganjil 2024/2025'),
(2, 2, '2025-02-01', '2025-07-31', '2025-08-04 10:00:00', 'Rekap akhir Semester Genap 2024/2025'),
(3, 3, '2025-09-01', '2026-01-31', '2026-02-03 11:00:00', 'Rekap capaian GEMASTIK XVIII & LIDM 2025'),
(4, 4, '2026-02-01', '2026-07-31', '2026-08-05 14:00:00', 'Rekap capaian COMPFEST, UPI Hackathon & ICPC 2026'),
(5, 5, '2026-09-01', '2026-12-16', '2026-12-16 13:00:00', 'Laporan sementara prestasi Semester Ganjil 2026/2027');
