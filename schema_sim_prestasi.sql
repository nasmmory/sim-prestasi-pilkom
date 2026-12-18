-- Database DDL & DML Script
-- SIM Prestasi & Kompetisi Mahasiswa Pilkom
CREATE DATABASE IF NOT EXISTS db_sim_prestasi_pilkom;
USE db_sim_prestasi_pilkom;

-- 1. DDL: 24 Entitas Utama + 6 Tabel Asosiasi (Total 30 Tabel)
CREATE TABLE Pengguna (
    id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status_aktif ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    tanggal_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE Peran (
    id_peran INT AUTO_INCREMENT PRIMARY KEY,
    nama_peran VARCHAR(50) NOT NULL UNIQUE,
    deskripsi_kewenangan TEXT
) ENGINE=InnoDB;

CREATE TABLE Program_Studi (
    id_prodi INT AUTO_INCREMENT PRIMARY KEY,
    kode_prodi VARCHAR(20) NOT NULL UNIQUE,
    nama_prodi VARCHAR(100) NOT NULL,
    jenjang VARCHAR(10) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE Mahasiswa (
    id_mahasiswa INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT UNIQUE NULL,
    id_prodi INT NOT NULL,
    NIM VARCHAR(20) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    angkatan INT NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    status_mahasiswa ENUM('Aktif', 'Cuti', 'Lulus') DEFAULT 'Aktif',
    CONSTRAINT fk_mhs_pengguna FOREIGN KEY (id_pengguna) REFERENCES Pengguna(id_pengguna) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_mhs_prodi FOREIGN KEY (id_prodi) REFERENCES Program_Studi(id_prodi) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Dosen (
    id_dosen INT AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT UNIQUE NULL,
    id_prodi INT NOT NULL,
    NIP VARCHAR(30) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    nomor_telepon VARCHAR(20),
    CONSTRAINT fk_dosen_pengguna FOREIGN KEY (id_pengguna) REFERENCES Pengguna(id_pengguna) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_dosen_prodi FOREIGN KEY (id_prodi) REFERENCES Program_Studi(id_prodi) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Periode_Akademik (
    id_periode INT AUTO_INCREMENT PRIMARY KEY,
    tahun_akademik VARCHAR(20) NOT NULL,
    semester ENUM('Ganjil', 'Genap') NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE Kategori_Kompetisi (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT
) ENGINE=InnoDB;

CREATE TABLE Tingkat_Kompetisi (
    id_tingkat INT AUTO_INCREMENT PRIMARY KEY,
    nama_tingkat VARCHAR(50) NOT NULL,
    keterangan TEXT
) ENGINE=InnoDB;

CREATE TABLE Penyelenggara (
    id_penyelenggara INT AUTO_INCREMENT PRIMARY KEY,
    nama_penyelenggara VARCHAR(150) NOT NULL,
    jenis_penyelenggara VARCHAR(50),
    kontak VARCHAR(100)
) ENGINE=InnoDB;

CREATE TABLE Kompetisi (
    id_kompetisi INT AUTO_INCREMENT PRIMARY KEY,
    id_periode INT NOT NULL,
    id_tingkat INT NOT NULL,
    id_penyelenggara INT NOT NULL,
    nama_kompetisi VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    tautan_informasi VARCHAR(255),
    CONSTRAINT fk_komp_periode FOREIGN KEY (id_periode) REFERENCES Periode_Akademik(id_periode) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_komp_tingkat FOREIGN KEY (id_tingkat) REFERENCES Tingkat_Kompetisi(id_tingkat) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_komp_penyelenggara FOREIGN KEY (id_penyelenggara) REFERENCES Penyelenggara(id_penyelenggara) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Jadwal_Kompetisi (
    id_jadwal INT AUTO_INCREMENT PRIMARY KEY,
    id_kompetisi INT NOT NULL,
    tanggal_kegiatan DATE NOT NULL,
    waktu_mulai TIME,
    waktu_selesai TIME,
    keterangan VARCHAR(255),
    CONSTRAINT fk_jdwl_kompetisi FOREIGN KEY (id_kompetisi) REFERENCES Kompetisi(id_kompetisi) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Persyaratan (
    id_persyaratan INT AUTO_INCREMENT PRIMARY KEY,
    nama_persyaratan VARCHAR(150) NOT NULL,
    deskripsi_persyaratan TEXT
) ENGINE=InnoDB;

CREATE TABLE Status_Pendaftaran (
    id_status INT AUTO_INCREMENT PRIMARY KEY,
    nama_status VARCHAR(50) NOT NULL,
    keterangan TEXT
) ENGINE=InnoDB;

CREATE TABLE Tim (
    id_tim INT AUTO_INCREMENT PRIMARY KEY,
    id_kompetisi INT NOT NULL,
    id_ketua INT NOT NULL,
    nama_tim VARCHAR(100) NOT NULL,
    tanggal_dibentuk DATE NOT NULL,
    keterangan TEXT,
    CONSTRAINT fk_tim_komp FOREIGN KEY (id_kompetisi) REFERENCES Kompetisi(id_kompetisi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tim_kt FOREIGN KEY (id_ketua) REFERENCES Mahasiswa(id_mahasiswa) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Hasil_Kompetisi (
    id_hasil INT AUTO_INCREMENT PRIMARY KEY,
    id_kompetisi INT NOT NULL,
    id_tim INT NULL,
    id_mahasiswa INT NULL,
    peringkat VARCHAR(50) NOT NULL,
    keterangan_hasil TEXT,
    tanggal_pengumuman DATE NOT NULL,
    CONSTRAINT fk_hsl_komp FOREIGN KEY (id_kompetisi) REFERENCES Kompetisi(id_kompetisi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_hsl_tim FOREIGN KEY (id_tim) REFERENCES Tim(id_tim) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_hsl_mhs FOREIGN KEY (id_mahasiswa) REFERENCES Mahasiswa(id_mahasiswa) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Jenis_Prestasi (
    id_jenis_prestasi INT AUTO_INCREMENT PRIMARY KEY,
    nama_jenis VARCHAR(100) NOT NULL,
    deskripsi TEXT
) ENGINE=InnoDB;

CREATE TABLE Prestasi (
    id_prestasi INT AUTO_INCREMENT PRIMARY KEY,
    id_mahasiswa INT NOT NULL,
    id_hasil INT NOT NULL,
    id_jenis_prestasi INT NOT NULL,
    nama_prestasi VARCHAR(150) NOT NULL,
    tanggal_perolehan DATE NOT NULL,
    deskripsi TEXT,
    status_verifikasi VARCHAR(50) DEFAULT 'Pending',
    CONSTRAINT fk_prest_mhs FOREIGN KEY (id_mahasiswa) REFERENCES Mahasiswa(id_mahasiswa) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_prest_hsl FOREIGN KEY (id_hasil) REFERENCES Hasil_Kompetisi(id_hasil) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_prest_jns FOREIGN KEY (id_jenis_prestasi) REFERENCES Jenis_Prestasi(id_jenis_prestasi) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Jenis_Dokumen (
    id_jenis_dokumen INT AUTO_INCREMENT PRIMARY KEY,
    nama_jenis VARCHAR(100) NOT NULL,
    keterangan TEXT
) ENGINE=InnoDB;

CREATE TABLE Dokumen_Prestasi (
    id_dokumen INT AUTO_INCREMENT PRIMARY KEY,
    id_prestasi INT NOT NULL,
    id_jenis_dokumen INT NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    lokasi_file VARCHAR(255) NOT NULL,
    tanggal_unggah DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dok_prest FOREIGN KEY (id_prestasi) REFERENCES Prestasi(id_prestasi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_dok_jns FOREIGN KEY (id_jenis_dokumen) REFERENCES Jenis_Dokumen(id_jenis_dokumen) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Status_Verifikasi (
    id_status_verif INT AUTO_INCREMENT PRIMARY KEY,
    nama_status VARCHAR(50) NOT NULL,
    keterangan TEXT
) ENGINE=InnoDB;

CREATE TABLE Verifikasi_Prestasi (
    id_verifikasi INT AUTO_INCREMENT PRIMARY KEY,
    id_prestasi INT NOT NULL,
    id_pengguna_verifikator INT NOT NULL,
    id_status_verif INT NOT NULL,
    tanggal_verifikasi DATETIME DEFAULT CURRENT_TIMESTAMP,
    catatan_verifikator TEXT,
    CONSTRAINT fk_verif_prest FOREIGN KEY (id_prestasi) REFERENCES Prestasi(id_prestasi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_verif_pengguna FOREIGN KEY (id_pengguna_verifikator) REFERENCES Pengguna(id_pengguna) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_verif_stts FOREIGN KEY (id_status_verif) REFERENCES Status_Verifikasi(id_status_verif) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Media_Dokumentasi (
    id_media INT AUTO_INCREMENT PRIMARY KEY,
    id_kompetisi INT NULL,
    id_prestasi INT NULL,
    nama_file VARCHAR(255) NOT NULL,
    jenis_media VARCHAR(50) NOT NULL,
    tautan_media VARCHAR(255),
    tanggal_unggah DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_med_komp FOREIGN KEY (id_kompetisi) REFERENCES Kompetisi(id_kompetisi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_med_prest FOREIGN KEY (id_prestasi) REFERENCES Prestasi(id_prestasi) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Laporan_Prestasi (
    id_laporan INT AUTO_INCREMENT PRIMARY KEY,
    id_periode INT NOT NULL,
    periode_awal DATE NOT NULL,
    periode_akhir DATE NOT NULL,
    tanggal_cetak DATETIME DEFAULT CURRENT_TIMESTAMP,
    keterangan TEXT,
    CONSTRAINT fk_lap_periode FOREIGN KEY (id_periode) REFERENCES Periode_Akademik(id_periode) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Riwayat_Status_Pendaftaran (
    id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
    id_kompetisi_mahasiswa INT NULL,
    waktu_perubahan DATETIME DEFAULT CURRENT_TIMESTAMP,
    catatan_perubahan TEXT
) ENGINE=InnoDB;

CREATE TABLE Pengguna_Peran (
    id_pengguna INT NOT NULL,
    id_peran INT NOT NULL,
    PRIMARY KEY (id_pengguna, id_peran),
    CONSTRAINT fk_pp_usr FOREIGN KEY (id_pengguna) REFERENCES Pengguna(id_pengguna) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pp_prn FOREIGN KEY (id_peran) REFERENCES Peran(id_peran) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Kompetisi_Mahasiswa (
    id_kompetisi_mahasiswa INT AUTO_INCREMENT PRIMARY KEY,
    id_kompetisi INT NOT NULL,
    id_mahasiswa INT NOT NULL,
    id_status INT NOT NULL,
    tanggal_daftar DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_komp_mhs (id_kompetisi, id_mahasiswa),
    CONSTRAINT fk_km_k FOREIGN KEY (id_kompetisi) REFERENCES Kompetisi(id_kompetisi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_km_m FOREIGN KEY (id_mahasiswa) REFERENCES Mahasiswa(id_mahasiswa) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_km_s FOREIGN KEY (id_status) REFERENCES Status_Pendaftaran(id_status) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

ALTER TABLE Riwayat_Status_Pendaftaran 
ADD CONSTRAINT fk_rsp_km FOREIGN KEY (id_kompetisi_mahasiswa) REFERENCES Kompetisi_Mahasiswa(id_kompetisi_mahasiswa) ON DELETE CASCADE ON UPDATE CASCADE;

CREATE TABLE Tim_Mahasiswa (
    id_tim INT NOT NULL,
    id_mahasiswa INT NOT NULL,
    peran_anggota VARCHAR(50) DEFAULT 'Anggota',
    PRIMARY KEY (id_tim, id_mahasiswa),
    CONSTRAINT fk_tm_t FOREIGN KEY (id_tim) REFERENCES Tim(id_tim) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_tm_m FOREIGN KEY (id_mahasiswa) REFERENCES Mahasiswa(id_mahasiswa) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Kompetisi_Dosen (
    id_kompetisi INT NOT NULL,
    id_dosen INT NOT NULL,
    peran_pendamping VARCHAR(100) DEFAULT 'Pembimbing Utama',
    PRIMARY KEY (id_kompetisi, id_dosen),
    CONSTRAINT fk_kd_k FOREIGN KEY (id_kompetisi) REFERENCES Kompetisi(id_kompetisi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_kd_d FOREIGN KEY (id_dosen) REFERENCES Dosen(id_dosen) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Kompetisi_Kategori (
    id_kompetisi INT NOT NULL,
    id_kategori INT NOT NULL,
    PRIMARY KEY (id_kompetisi, id_kategori),
    CONSTRAINT fk_kk_k FOREIGN KEY (id_kompetisi) REFERENCES Kompetisi(id_kompetisi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_kk_kat FOREIGN KEY (id_kategori) REFERENCES Kategori_Kompetisi(id_kategori) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Kompetisi_Persyaratan (
    id_kompetisi INT NOT NULL,
    id_persyaratan INT NOT NULL,
    PRIMARY KEY (id_kompetisi, id_persyaratan),
    CONSTRAINT fk_kp_k FOREIGN KEY (id_kompetisi) REFERENCES Kompetisi(id_kompetisi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_kp_p FOREIGN KEY (id_persyaratan) REFERENCES Persyaratan(id_persyaratan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
