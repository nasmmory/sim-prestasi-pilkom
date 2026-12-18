# SIM-PRESTASI PILKOM

**Sistem Informasi Manajemen Prestasi dan Kompetisi Mahasiswa**  
Program Studi Pendidikan Ilmu Komputer, FPMIPA, Universitas Pendidikan Indonesia (UPI).

---

## Cara Membuka di Laragon

1. Pastikan layanan **Apache** dan **MySQL** di Laragon aktif (**Start All**).
2. Buka browser dan akses:
   - `http://localhost/sim-prestasi-pilkom`

---

## Siapa yang Bisa ACC (Menyetujui / Memverifikasi)?

Di sistem ini terdapat dua jenis persetujuan (ACC) sesuai alur proses bisnis:

### 1. ACC / Persetujuan Pendaftaran Kompetisi
- **Halaman:** `modules/kompetisi/monitoring.php` (*Pemantauan Peserta*)
- **Peran yang Bisa ACC:** **`Admin`** dan **`Dosen Koordinator`**
- **Kewenangan:** Mengubah status pendaftaran mahasiswa (`Menunggu Persetujuan` → `Terdaftar`, `Lolos Seleksi`, `Selesai Mengikuti`, atau `Dibatalkan`) beserta catatan koordinasi. Setiap perubahan status otomatis tercatat pada `Riwayat_Status_Pendaftaran`.

### 2. ACC / Verifikasi Prestasi Mahasiswa
- **Halaman:** `modules/verifikasi/index.php` (*Verifikasi Prestasi*)
- **Peran yang Bisa ACC:** **`Verifikator`** dan **`Admin`**
- **Kewenangan:** Memeriksa dokumen bukti (`Dokumen_Prestasi`), menetapkan status (`Dalam Peninjauan`, `Terverifikasi`, `Perlu Revisi`, atau `Ditolak`), dan menulis catatan verifikator.
- **Pencatatan Identitas Verifikator:** Sistem otomatis mencatat identitas akun yang sedang login (`id_pengguna_verifikator` pada `Verifikasi_Prestasi`). Jadi ketika `admin.pilkom` memverifikasi, riwayat tercatat atas nama `admin.pilkom` sendiri (tanpa memilih nama dosen lain).

> **Catatan untuk Dosen Multi-Peran:**  
> Akun dosen (`yogi.prasetyo`, `nusuki.pilkom`, `asep.wahyudin`) secara default masuk sebagai **`Dosen Koordinator`**. Untuk melakukan **ACC / Verifikasi Prestasi**, ganti **Peran Aktif** pada dropdown di sidebar kiri menjadi **`Verifikator`**, maka menu **Verifikasi Prestasi** akan muncul.

### Ringkasan Kewenangan per Peran

| Peran | Daftar Lomba & Bentuk Tim | Ajukan Prestasi | ACC Pendaftaran Kompetisi | ACC / Verifikasi Prestasi | Kelola Master & Laporan |
|---|:---:|:---:|:---:|:---:|:---:|
| **Admin** | - | - | Ya | Ya | Ya |
| **Dosen Koordinator** | - | - | Ya | *Ganti ke Verifikator* | Lihat Laporan |
| **Verifikator** | - | - | - | Ya | - |
| **Mahasiswa** | Ya | Ya | - | - | - |
| **Pimpinan Prodi** | - | - | - | - | Lihat Laporan |

---

## Daftar Akun Demo Pengujian

Seluruh akun demo menggunakan kata sandi yang sama: **`Pilkom2026!`**

| Username | Nama / Keterangan | Peran Terdaftar (`Pengguna_Peran`) | Peran Default Saat Login | Bisa ACC Pendaftaran? | Bisa ACC Prestasi? |
|---|---|---|---|---|---|
| `admin.pilkom` | Pengelola Prodi / Admin | `Admin`, `Verifikator` | `Admin` | Ya | Ya |
| `yogi.prasetyo` | Yogi Prasetyo, S.Kom., M.Kom. | `Dosen Koordinator`, `Verifikator` | `Dosen Koordinator` | Ya | Ya (ganti peran ke `Verifikator`) |
| `nusuki.pilkom` | Nusuki Syariati Fathimah, S.Pd., M.Pd. | `Dosen Koordinator`, `Verifikator`, `Pimpinan Prodi` | `Dosen Koordinator` | Ya | Ya (ganti peran ke `Verifikator`) |
| `asep.wahyudin` | Asep Wahyudin, S.Kom., M.T. | `Dosen Koordinator`, `Verifikator` | `Dosen Koordinator` | Ya | Ya (ganti peran ke `Verifikator`) |
| `erlend.surya` | Erlend Surya Pratama, M.Kom. | `Dosen Koordinator` | `Dosen Koordinator` | Ya | Tidak |
| `anas.abdillah` | Anas Abdillah (NIM `2500087`) | `Mahasiswa` | `Mahasiswa` | Tidak | Tidak |
| `rizky.pratama` | Rizky Pratama (NIM `2500112`) | `Mahasiswa` | `Mahasiswa` | Tidak | Tidak |
| `nadia.putri` | Nadia Putri Aulia (NIM `2500145`) | `Mahasiswa` | `Mahasiswa` | Tidak | Tidak |

> **Catatan:** Keempat username dosen di atas (`yogi.prasetyo`, `nusuki.pilkom`, `asep.wahyudin`, `erlend.surya`) adalah seluruh akun dosen yang memiliki akses login di data contoh. Satu data dosen lainnya (`Dr. Rasim, M.T.`) sengaja belum ditautkan ke akun `Pengguna` (`id_pengguna = NULL`) sebagai contoh data master dosen tanpa akun login (dapat ditautkan kapan saja oleh Admin melalui menu **Pengguna & Civitas**).

---

## Berkas Basis Data

- `schema_sim_prestasi.sql` — DDL 30 tabel `db_sim_prestasi_pilkom` (24 entitas utama + 6 tabel asosiasi).
- `database/automation.sql` — User MySQL non-root (`admin_prestasi`), View (`v_rekap_prestasi_mahasiswa`), 2 Trigger, dan Stored Procedure (`sp_rekap_capaian_periode`).
- `database/seeder.sql` — Data contoh lengkap untuk 30 tabel.
- `database/migrate_verifikasi_pengguna.sql` — Skrip migrasi satu kali bagi database lama untuk mengubah `Verifikasi_Prestasi.id_verifikator` (FK ke `Dosen`) menjadi `id_pengguna_verifikator` (FK ke `Pengguna`).
