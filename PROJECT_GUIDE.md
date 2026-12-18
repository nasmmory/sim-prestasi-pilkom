# PROJECT GUIDE: Sistem Informasi Manajemen Prestasi dan Kompetisi Mahasiswa Pendidikan Ilmu Komputer

## 1. Identitas Proyek & Konteks Akademik

- **Judul Sistem:** Sistem Informasi Manajemen Prestasi dan Kompetisi Mahasiswa Pendidikan Ilmu Komputer (`SIM-PRESTASI PILKOM`)
- **Penyusun:** Anas Abdillah (`2500087` — Kelas Pilkom 3A, `2026/2027`)
- **Dosen Pengampu:** Yogi Prasetyo, S.Kom., M.Kom.
- **Institusi:** Program Studi Pendidikan Ilmu Komputer, FPMIPA, Universitas Pendidikan Indonesia (UPI)
- **Latar Belakang & Tujuan:** Berdasarkan hasil wawancara dengan **Bu Nusuki**, Prodi Pendidikan Ilmu Komputer membutuhkan sistem berbasis basis data relasional yang terstruktur untuk mengelola informasi kompetisi mahasiswa secara terintegrasi—mulai dari pendataan dan publikasi kompetisi, pendaftaran peserta, pembentukan tim, penugasan dosen koordinator, pemantauan keikutsertaan, pencatatan hasil, pengajuan dan verifikasi prestasi, pengarsipan dokumentasi, hingga penyusunan rekapitulasi laporan prestasi bagi program studi.

### Kepatuhan Teknis Tugas Besar Basis Data (Sesuai Proposal)

1. **Minimal 30 Tabel Rancangan Sendiri:** Terdiri dari **24 entitas utama + 6 tabel asosiasi (total 30 tabel)** pada `schema_sim_prestasi.sql` (tabel bawaan framework seperti `migrations` dan `sessions` tidak digunakan/tidak dihitung).
2. **Primary Key & Foreign Key:** Setiap tabel memiliki Primary Key (`PK`) dan relasi antartabel dihubungkan menggunakan Foreign Key (`FK`).
3. **Kardinalitas Relasi:** Memuat relasi **1:1** (`Pengguna`–`Mahasiswa`, `Pengguna`–`Dosen`), **1:N**, dan **6 relasi M:N** (`Pengguna_Peran`, `Kompetisi_Mahasiswa`, `Tim_Mahasiswa`, `Kompetisi_Dosen`, `Kompetisi_Kategori`, `Kompetisi_Persyaratan`).
4. **Normalisasi:** Rancangan tabel ternormalisasi minimal sampai bentuk normal ketiga (**3NF**).
5. **Tipe Data & Constraint:** Kolom memakai tipe data dan constraint yang sesuai (`NOT NULL`, `UNIQUE`, `ENUM`, `DEFAULT`, dan aturan integritas referensial `ON DELETE` / `ON UPDATE`).
6. **Data Contoh (`seeder.sql` — Rencana):** Minimal **5 baris** pada setiap tabel master, dan minimal **20 baris** pada tabel transaksi (`Kompetisi_Mahasiswa`, `Riwayat_Status_Pendaftaran`, `Prestasi`, `Verifikasi_Prestasi`, `Dokumen_Prestasi`, dll.).
7. **Minimal 3 Laporan Analitik:** Menggunakan **`JOIN` dan fungsi agregat** (`COUNT`, `SUM`, `ROUND`, dll.).
8. **User MySQL Khusus (Non-Root):** Aplikasi terhubung ke database menggunakan user MySQL khusus, **bukan `root`** (misal `admin_prestasi`).
9. **Nilai Tambah DB (Opsional — Rencana):** Menggunakan **View**, **Trigger** (misal otomatisasi catatan ke `Riwayat_Status_Pendaftaran` dan pembaruan `Prestasi.status_verifikasi`), dan/atau **Stored Procedure**.

---

## 2. Peran Pengguna & Pemetaan 10 Proses Bisnis Proposal

### Aktor / Peran (`Peran` & `Pengguna_Peran`)
- **Admin / Pengelola Prodi:** Mengelola data master, pendataan & publikasi kompetisi, penugasan dosen koordinator, pemantauan, verifikasi (bila diperlukan), pengarsipan, dan penyusunan laporan prestasi prodi.
- **Mahasiswa (termasuk Ketua Tim):** Melihat katalog informasi kompetisi, mendaftar kompetisi, membentuk tim & mengelola anggota tim, mencatat hasil, mengajukan prestasi beserta dokumen pendukung & media dokumentasi.
- **Dosen Koordinator:** Memantau keikutsertaan peserta bimbingan/koordinasi, mencatat hasil kompetisi, serta mengarsipkan dokumentasi.
- **Verifikator (Dosen / Admin):** Memeriksa pengajuan prestasi dan dokumen bukti, menetapkan status verifikasi, serta menulis `catatan_verifikator` pada `Verifikasi_Prestasi`.

Riwayat verifikasi mencatat akun pengguna yang benar-benar sedang login saat keputusan disimpan, baik akun dosen maupun Admin; verifikator tidak dipilih manual dari daftar dosen.

### Pemetaan 10 Proses Bisnis ke Tabel & Modul

| No | Kegiatan Proses Bisnis (Proposal) | Pelaku Utama | Tabel Terkait (`schema_sim_prestasi.sql`) | Modul Aplikasi |
|---:|---|---|---|---|
| 1 | **Pendataan Kompetisi** | Admin / Pengelola Prodi | `Kompetisi`, `Penyelenggara`, `Periode_Akademik`, `Kategori_Kompetisi`, `Tingkat_Kompetisi`, `Jadwal_Kompetisi`, `Persyaratan`, `Kompetisi_Kategori`, `Kompetisi_Persyaratan` | `modules/kompetisi/kelola.php` |
| 2 | **Publikasi Informasi Kompetisi** | Admin / Pengelola Prodi | `Kompetisi`, `Jadwal_Kompetisi`, `Persyaratan`, `Penyelenggara`, `Tingkat_Kompetisi`, `Kategori_Kompetisi` | `modules/kompetisi/index.php` |
| 3 | **Pendaftaran Mahasiswa** | Mahasiswa | `Kompetisi_Mahasiswa`, `Status_Pendaftaran`, `Mahasiswa` | `modules/kompetisi/pendaftaran.php` |
| 4 | **Pembentukan Tim (Kompetisi Beregu)** | Mahasiswa / Ketua Tim | `Tim`, `Tim_Mahasiswa`, `Mahasiswa`, `Kompetisi` | `modules/tim/index.php` |
| 5 | **Penugasan Dosen Koordinator** | Admin / Pengelola Prodi | `Kompetisi_Dosen`, `Dosen`, `Kompetisi` | `modules/kompetisi/koordinator.php` |
| 6 | **Pemantauan Keikutsertaan** | Dosen Koordinator / Admin | `Kompetisi_Mahasiswa`, `Status_Pendaftaran`, `Riwayat_Status_Pendaftaran`, `Tim`, `Tim_Mahasiswa` | `modules/kompetisi/monitoring.php` |
| 7 | **Pencatatan Hasil Kompetisi** | Dosen Koordinator / Mahasiswa / Admin | `Hasil_Kompetisi`, `Kompetisi`, `Tim`, `Mahasiswa` | `modules/prestasi/hasil.php` |
| 8 | **Pengajuan dan Verifikasi Prestasi** | Mahasiswa / Admin / Verifikator | `Prestasi`, `Jenis_Prestasi`, `Dokumen_Prestasi`, `Jenis_Dokumen`, `Verifikasi_Prestasi`, `Status_Verifikasi` | `modules/prestasi/ajukan.php` & `modules/verifikasi/index.php` |
| 9 | **Pengarsipan Dokumentasi** | Mahasiswa / Dosen Koordinator / Admin | `Media_Dokumentasi`, `Dokumen_Prestasi`, `Kompetisi`, `Prestasi` | `modules/prestasi/dokumentasi.php` |
| 10 | **Penyusunan Laporan Prestasi** | Admin / Pengelola Prodi | `Laporan_Prestasi`, `Periode_Akademik`, `Prestasi`, `Hasil_Kompetisi`, `Mahasiswa`, `Kompetisi`, `Tingkat_Kompetisi` | `modules/laporan/index.php` |

---

## 3. Tech Stack & Konfigurasi Lingkungan

- **Backend:** PHP Native (PHP 8.x) tanpa framework berat (tidak memakai tabel `migrations`/`sessions` framework) dengan ekstensi **PDO** (`PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`, `PDO::ATTR_EMULATE_PREPARES => false`). Wajib menggunakan _Prepared Statements_ untuk seluruh query berparameter.
- **Database:** MySQL / MariaDB (`db_sim_prestasi_pilkom`, charset `utf8mb4`).
  - **Host:** `localhost`
  - **Database:** `db_sim_prestasi_pilkom`
  - **Skema Utama:** `schema_sim_prestasi.sql`
  - **User Non-Root:** `admin_prestasi` (dibuat khusus dengan hak akses ke `db_sim_prestasi_pilkom`, bukan `root`).
- **Frontend & UI Framework:**
  - **Tailwind CSS** (via CDN Play `https://cdn.tailwindcss.com` dengan konfigurasi warna & font kustom UPI).
  - **Tipografi:** Google Fonts **Plus Jakarta Sans** (fallback `Inter, system-ui, sans-serif`) dimuat di `includes/header.php`.
  - **Ikonografi:** **Lucide Icons** (via CDN `https://unpkg.com/lucide@latest`) atau SVG inline untuk ikon menu sidebar, kartu statistik, dan tombol aksi.
  - **Interaktivitas & Visualisasi Data:** **Vanilla JavaScript** (toggle sidebar mobile, modal preview dokumen, konfirmasi aksi) + **Chart.js** (via CDN `https://cdn.jsdelivr.net/npm/chart.js`) khusus di halaman Dashboard & Laporan untuk grafik capaian prestasi.
- **Base URL:** `http://localhost/sim-prestasi-pilkom`

---

## 4. Pedoman Desain UI/UX (Design System)

Seluruh halaman wajib mematuhi standar antarmuka berikut agar konsisten, bersih, dan nyaman dipakai oleh **Mahasiswa**, **Dosen Koordinator / Verifikator**, maupun **Admin / Pengelola Prodi**:

1. **Palet Warna (Identitas Akademik UPI - Clean & Trustworthy):**
   - **Primary / Brand:** Navy Blue (`bg-blue-950` untuk sidebar, `bg-blue-900` & `hover:bg-blue-800` untuk tombol utama dan header kartu).
   - **Accent:** Merah UPI (`bg-red-600` untuk badge logo & tombol logout/aksi destruktif).
   - **Surface & Background:** Slate terang (`bg-slate-50` untuk canvas halaman, `bg-white` untuk card/tabel dengan `border-slate-200` dan `shadow-sm`).
   - **Status Badges (Semantic Colors):**
     - `Disetujui` / `Terverifikasi` / `Diterima` / `Aktif` / `Juara`: `bg-emerald-100 text-emerald-800`
     - `Pending` / `Menunggu Verifikasi` / `Diproses` / `Terdaftar`: `bg-amber-100 text-amber-800`
     - `Ditolak` / `Perlu Revisi` / `Nonaktif` / `Batal`: `bg-red-100 text-red-800`
     - `Info / Tingkat / Kategori / NIM / NIP / Periode`: `bg-blue-50 text-blue-800 font-mono`

2. **Tipografi & Skala Adaptif:**
   - **Judul Halaman:** `text-lg sm:text-xl font-semibold text-slate-900`
   - **Judul Card / Section:** `text-sm font-semibold text-slate-800`
   - **Area Interaksi Mahasiswa (Katalog Kompetisi, Form Pendaftaran, Pembentukan Tim, Submit Prestasi):** `text-sm` agar nyaman dibaca dan diisi di desktop maupun HP.
   - **Tabel Data Padat (Admin, Monitoring, Verifikasi, Laporan):** `text-xs` dengan padding baris lega (`px-4 py-3`).
   - **Label Mikro / Uppercase:** `text-[10px] font-semibold uppercase tracking-wider text-slate-500`
   - **Sudut Membulat Konsisten:** `rounded-xl` untuk kontainer/card utama, `rounded-lg` untuk tombol & input form, `rounded-full` untuk badge status.

3. **Pola Komponen & Responsivitas:**
   - **Responsive Sidebar + Topbar Mobile:** Sidebar `bg-blue-950` fixed di desktop (`lg:w-64 lg:fixed lg:inset-y-0`) dan berubah menjadi *slide-over drawer* dengan tombol hamburger pada layar kecil/mobile.
   - **Card Grid untuk Katalog Kompetisi & Galeri Dokumentasi:** Daftar `Kompetisi` (menampilkan `Tingkat_Kompetisi`, `Kategori_Kompetisi`, `Penyelenggara`, tanggal mulai–selesai, serta status pendaftaran) dan `Media_Dokumentasi` ditampilkan menggunakan grid card responsif (`grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4`).
   - **Timeline Riwayat Status:** Perubahan pada `Riwayat_Status_Pendaftaran` dan catatan pada `Verifikasi_Prestasi` ditampilkan dalam daftar kronologis vertikal agar dosen koordinator dan mahasiswa mudah melacak histori.
   - **Modal Preview Dokumen:** File bukti pada `Dokumen_Prestasi` (sertifikat/piagam PDF atau gambar) harus dapat dipratinjau lewat modal sebelum diverifikasi.
   - **Grafik Analitik (`Chart.js`):** Dashboard dan halaman laporan menampilkan grafik ringkas (misalnya distribusi prestasi per `Tingkat_Kompetisi` atau tren per `Periode_Akademik`) dengan palet warna UPI.
   - **Empty State & Konfirmasi:** Setiap daftar atau tabel yang belum memiliki data wajib menampilkan pesan *empty state* yang jelas beserta tombol aksi (CTA). Aksi destruktif (`DELETE`) atau penolakan verifikasi wajib memakai konfirmasi.

4. **Layout Standar Halaman Terproteksi:**
   ```php
   require_once '../../config/database.php';
   require_once '../../includes/auth_check.php';
   cek_role(['Admin', 'Dosen Koordinator', 'Verifikator', 'Mahasiswa']);
   $page_title = 'Judul Halaman';
   // ... logika PHP & query PDO ...
   require_once '../../includes/header.php';
   require_once '../../includes/sidebar.php';
   // ... konten HTML Tailwind ...
   require_once '../../includes/footer.php';
   ```

5. **Prinsip UX:**
   - **Multi-Role Switcher:** Pengguna dengan >1 peran pada tabel `Pengguna_Peran` (misal dosen yang sekaligus menjadi Dosen Koordinator dan Verifikator, atau mahasiswa yang menjadi admin/pengelola) dapat berpindah peran aktif dari dropdown di sidebar tanpa logout.
   - **Transparansi Status & Riwayat:** Setiap perubahan status pendaftaran di `Kompetisi_Mahasiswa` otomatis mencatat log perubahan di `Riwayat_Status_Pendaftaran`.
   - **Feedback Instan:** Tampilkan banner notifikasi sukses (`bg-emerald-50 border-emerald-300 text-emerald-800`) atau error (`bg-red-50 border-red-300 text-red-800`) di atas konten setelah form disubmit.

---

## 5. Arsitektur Struktur Folder

```text
sim-prestasi-pilkom/
├── config/
│   └── database.php              # [SELESAI] Koneksi PDO MySQL user non-root (admin_prestasi -> db_sim_prestasi_pilkom)
├── database/
│   ├── seeder.sql                # [SELESAI] Data contoh (min. 5 baris master, min. 20 baris transaksi)
│   ├── automation.sql            # [SELESAI] User non-root, View, Trigger & Stored Procedure
│   └── migrate_verifikasi_pengguna.sql # [SELESAI] Migrasi Verifikasi_Prestasi ke id_pengguna_verifikator
├── includes/
│   ├── auth_check.php            # [SELESAI] Session check & fungsi cek_role()
│   ├── functions.php             # [SELESAI] BASE_URL, helper tanggal/upload, flash message & helper riwayat status
│   ├── header.php                # [SELESAI] HTML head, Google Fonts (Plus Jakarta Sans), Tailwind config & Lucide Icons
│   ├── sidebar.php               # [SELESAI] Navigasi responsif per peran aktif & switch_role
│   └── footer.php                # [SELESAI] Penutup layout, inisialisasi Lucide & script toggle drawer mobile
├── modules/
│   ├── auth/
│   │   ├── login.php             # [SELESAI] Autentikasi Pengguna & load Pengguna_Peran
│   │   ├── logout.php            # [SELESAI] Hapus session
│   │   └── switch_role.php       # [SELESAI] Pindah peran aktif
│   ├── dashboard/
│   │   └── index.php             # [SELESAI] Ringkasan statistik kompetisi, pendaftaran, prestasi & verifikasi
│   ├── kompetisi/
│   │   ├── index.php             # [SELESAI] Publikasi/katalog card kompetisi, detail jadwal & persyaratan
│   │   ├── kelola.php            # [SELESAI] Pendataan CRUD Kompetisi, Jadwal, Kategori & Persyaratan
│   │   ├── pendaftaran.php       # [SELESAI] Pendaftaran mahasiswa (Kompetisi_Mahasiswa)
│   │   ├── koordinator.php       # [SELESAI] Penugasan Dosen Koordinator (Kompetisi_Dosen)
│   │   └── monitoring.php        # [SELESAI] Pemantauan keikutsertaan & Riwayat_Status_Pendaftaran
│   ├── tim/
│   │   └── index.php             # [SELESAI] Pembentukan Tim & pengelolaan anggota (Tim_Mahasiswa)
│   ├── prestasi/
│   │   ├── index.php             # [SELESAI] Daftar prestasi mahasiswa & status verifikasi
│   │   ├── hasil.php             # [SELESAI] Pencatatan Hasil_Kompetisi (individu maupun tim)
│   │   ├── ajukan.php            # [SELESAI] Pengajuan Prestasi & unggah Dokumen_Prestasi
│   │   ├── dokumentasi.php       # [SELESAI] Pengarsipan & galeri Media_Dokumentasi
│   │   └── detail.php            # [SELESAI] Detail prestasi, modal preview dokumen & catatan verifikator
│   ├── verifikasi/
│   │   └── index.php             # [SELESAI] Antrean & proses Verifikasi_Prestasi oleh Verifikator/Admin
│   ├── laporan/
│   │   └── index.php             # [SELESAI] Penyusunan Laporan_Prestasi & 3+ laporan analitik JOIN + agregat
│   └── master/
│       ├── users.php             # [SELESAI] CRUD Pengguna, Mahasiswa, Dosen & Pengguna_Peran
│       └── referensi.php         # [SELESAI] CRUD Periode_Akademik, Program_Studi, Penyelenggara, Kategori, Tingkat, Jenis & Status
├── uploads/
│   ├── dokumen/                  # [SELESAI] Direktori penyimpanan file Dokumen_Prestasi
│   └── media/                    # [SELESAI] Direktori penyimpanan file Media_Dokumentasi
├── index.php                     # [SELESAI] Redirect ke dashboard / login
├── README.md                     # [SELESAI] Dokumentasi akses, kewenangan ACC & akun demo
├── schema_sim_prestasi.sql       # [SELESAI] Skema DDL 30 tabel (24 entitas + 6 asosiasi) db_sim_prestasi_pilkom
└── PROJECT_GUIDE.md              # [SELESAI] Dokumen panduan proyek (diselaraskan dengan Proposal Tugas Besar)
```
