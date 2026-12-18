<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin', 'Mahasiswa', 'Dosen Koordinator', 'Verifikator', 'Pimpinan Prodi']);

$page_title = 'Dashboard';
$use_chartjs = true;

$activeRole = $_SESSION['active_role'];
$idMahasiswa = $_SESSION['id_mahasiswa'] ?? null;
$idDosen = $_SESSION['id_dosen'] ?? null;

// 1. Statistik Global
$statsGlobal = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM kompetisi) AS total_kompetisi,
        (SELECT COUNT(*) FROM kompetisi_mahasiswa) AS total_pendaftaran,
        (SELECT COUNT(*) FROM prestasi WHERE status_verifikasi = 'Terverifikasi') AS total_terverifikasi,
        (SELECT COUNT(*) FROM prestasi WHERE status_verifikasi IN ('Pending', 'Dalam Peninjauan', 'Perlu Revisi')) AS total_antrean"
)->fetch();

// Statistik Personal Mahasiswa (jika peran aktif Mahasiswa)
$statsMhs = [
    'diikuti'       => 0,
    'terverifikasi' => 0,
    'proses'        => 0,
];
$pendaftaranSaya = [];

if ($activeRole === 'Mahasiswa' && $idMahasiswa !== null) {
    $stmtMhsStat = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*) FROM kompetisi_mahasiswa WHERE id_mahasiswa = :id1) AS diikuti,
            (SELECT COUNT(*) FROM prestasi WHERE id_mahasiswa = :id2 AND status_verifikasi = 'Terverifikasi') AS terverifikasi,
            (SELECT COUNT(*) FROM prestasi WHERE id_mahasiswa = :id3 AND status_verifikasi IN ('Pending', 'Dalam Peninjauan', 'Perlu Revisi')) AS proses"
    );
    $stmtMhsStat->execute([
        ':id1' => $idMahasiswa,
        ':id2' => $idMahasiswa,
        ':id3' => $idMahasiswa,
    ]);
    $statsMhs = $stmtMhsStat->fetch() ?: $statsMhs;

    $stmtPendaftaran = $pdo->prepare(
        "SELECT k.nama_kompetisi, tk.nama_tingkat, sp.nama_status, km.tanggal_daftar
         FROM kompetisi_mahasiswa km
         INNER JOIN kompetisi k ON km.id_kompetisi = k.id_kompetisi
         INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
         INNER JOIN status_pendaftaran sp ON km.id_status = sp.id_status
         WHERE km.id_mahasiswa = :id_mhs
         ORDER BY km.tanggal_daftar DESC
         LIMIT 5"
    );
    $stmtPendaftaran->execute([':id_mhs' => $idMahasiswa]);
    $pendaftaranSaya = $stmtPendaftaran->fetchAll();
}

// 2. Query Agregat: Rekap Capaian per Tingkat Kompetisi (untuk Chart 1)
$rekapTingkat = $pdo->query(
    "SELECT
        tk.id_tingkat,
        tk.nama_tingkat,
        COUNT(DISTINCT k.id_kompetisi) AS total_kompetisi,
        COUNT(DISTINCT p.id_prestasi) AS total_prestasi,
        SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) AS total_terverifikasi,
        SUM(CASE WHEN p.status_verifikasi IN ('Pending', 'Dalam Peninjauan') THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN p.status_verifikasi IN ('Perlu Revisi', 'Ditolak') THEN 1 ELSE 0 END) AS total_revisi_ditolak,
        COALESCE(
            ROUND(
                (SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) * 100.0)
                / NULLIF(COUNT(DISTINCT p.id_prestasi), 0),
                1
            ),
            0.0
        ) AS persentase_terverifikasi
     FROM tingkat_kompetisi tk
     LEFT JOIN kompetisi k ON k.id_tingkat = tk.id_tingkat
     LEFT JOIN hasil_kompetisi hk ON hk.id_kompetisi = k.id_kompetisi
     LEFT JOIN prestasi p ON p.id_hasil = hk.id_hasil
     GROUP BY tk.id_tingkat, tk.nama_tingkat
     ORDER BY tk.id_tingkat ASC"
)->fetchAll();

// 3. Query Agregat: Prestasi per Periode Akademik (untuk Chart 2)
$rekapPeriode = $pdo->query(
    "SELECT
        CONCAT(pa.tahun_akademik, ' ', pa.semester) AS label_periode,
        COUNT(DISTINCT p.id_prestasi) AS total_prestasi,
        SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) AS total_terverifikasi
     FROM periode_akademik pa
     LEFT JOIN kompetisi k ON k.id_periode = pa.id_periode
     LEFT JOIN hasil_kompetisi hk ON hk.id_kompetisi = k.id_kompetisi
     LEFT JOIN prestasi p ON p.id_hasil = hk.id_hasil
     GROUP BY pa.id_periode, pa.tahun_akademik, pa.semester
     ORDER BY pa.tanggal_mulai ASC"
)->fetchAll();

// 4. Data Prestasi Terbaru
$prestasiTerbaru = $pdo->query(
    "SELECT
        p.id_prestasi,
        m.NIM,
        m.nama_lengkap AS nama_mahasiswa,
        k.nama_kompetisi,
        tk.nama_tingkat,
        hk.peringkat,
        p.nama_prestasi,
        p.tanggal_perolehan,
        p.status_verifikasi
     FROM prestasi p
     INNER JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
     INNER JOIN hasil_kompetisi hk ON p.id_hasil = hk.id_hasil
     INNER JOIN kompetisi k ON hk.id_kompetisi = k.id_kompetisi
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     ORDER BY p.tanggal_perolehan DESC, p.id_prestasi DESC
     LIMIT 6"
)->fetchAll();

// 5. Kompetisi & Dosen Koordinator Terbaru
$kompetisiTerbaru = $pdo->query(
    "SELECT
        k.id_kompetisi,
        k.nama_kompetisi,
        k.tanggal_mulai,
        k.tanggal_selesai,
        tk.nama_tingkat,
        py.nama_penyelenggara,
        GROUP_CONCAT(DISTINCT d.nama_lengkap SEPARATOR ', ') AS koordinator
     FROM kompetisi k
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     INNER JOIN penyelenggara py ON k.id_penyelenggara = py.id_penyelenggara
     LEFT JOIN kompetisi_dosen kd ON k.id_kompetisi = kd.id_kompetisi
     LEFT JOIN dosen d ON kd.id_dosen = d.id_dosen
     GROUP BY k.id_kompetisi, k.nama_kompetisi, k.tanggal_mulai, k.tanggal_selesai, tk.nama_tingkat, py.nama_penyelenggara
     ORDER BY k.tanggal_mulai DESC
     LIMIT 5"
)->fetchAll();

// Siapkan payload JSON untuk Chart.js
$chartTingkatLabels = array_map(static fn(array $r): string => (string)$r['nama_tingkat'], $rekapTingkat);
$chartTingkatVerified = array_map(static fn(array $r): int => (int)$r['total_terverifikasi'], $rekapTingkat);
$chartTingkatMenunggu = array_map(static fn(array $r): int => (int)$r['total_menunggu'] + (int)$r['total_revisi_ditolak'], $rekapTingkat);

$chartPeriodeLabels = array_map(static fn(array $r): string => (string)$r['label_periode'], $rekapPeriode);
$chartPeriodeTotal = array_map(static fn(array $r): int => (int)$r['total_prestasi'], $rekapPeriode);
$chartPeriodeVerified = array_map(static fn(array $r): int => (int)$r['total_terverifikasi'], $rekapPeriode);

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<!-- Banner Sambutan Singkat -->
<div class="mb-6 flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
    <div>
        <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-800">
            Program Studi Pendidikan Ilmu Komputer • UPI
        </p>
        <h2 class="mt-1 text-base font-bold text-slate-900 sm:text-lg">
            Halo, <?= e($_SESSION['nama_lengkap'] ?? $_SESSION['username']) ?>
        </h2>
        <p class="mt-0.5 text-xs text-slate-500">
            Anda masuk dengan peran aktif <span class="font-semibold text-slate-700"><?= e($activeRole) ?></span>.
            Pantau katalog kompetisi, progres keikutsertaan, dan capaian prestasi mahasiswa di sini.
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <?php if ($activeRole === 'Mahasiswa'): ?>
            <a href="<?= e(BASE_URL) ?>/modules/kompetisi/index.php"
               class="inline-flex items-center gap-2 rounded-lg bg-blue-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-800">
                <i data-lucide="trophy" class="h-4 w-4"></i>
                Lihat Kompetisi
            </a>
            <a href="<?= e(BASE_URL) ?>/modules/prestasi/ajukan.php"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="upload-cloud" class="h-4 w-4"></i>
                Ajukan Prestasi
            </a>
        <?php elseif (in_array($activeRole, ['Verifikator', 'Admin'], true)): ?>
            <a href="<?= e(BASE_URL) ?>/modules/verifikasi/index.php"
               class="inline-flex items-center gap-2 rounded-lg bg-blue-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-800">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                Antrean Verifikasi
            </a>
            <a href="<?= e(BASE_URL) ?>/modules/laporan/index.php"
               class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="bar-chart-3" class="h-4 w-4"></i>
                Buka Laporan
            </a>
        <?php else: ?>
            <a href="<?= e(BASE_URL) ?>/modules/kompetisi/monitoring.php"
               class="inline-flex items-center gap-2 rounded-lg bg-blue-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-800">
                <i data-lucide="activity" class="h-4 w-4"></i>
                Pantau Peserta
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- KPI Cards -->
<?php if ($activeRole === 'Mahasiswa' && $idMahasiswa !== null): ?>
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Total Kompetisi</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-800">
                    <i data-lucide="trophy" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900"><?= (int)$statsGlobal['total_kompetisi'] ?></p>
            <p class="mt-1 text-xs text-slate-500">Tersedia di sistem prodi</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Kompetisi Diikuti</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-800">
                    <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900"><?= (int)$statsMhs['diikuti'] ?></p>
            <p class="mt-1 text-xs text-slate-500">Riwayat pendaftaran Anda</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Prestasi Terverifikasi</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                    <i data-lucide="medal" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-emerald-700"><?= (int)$statsMhs['terverifikasi'] ?></p>
            <p class="mt-1 text-xs text-slate-500">Sah &amp; disetujui verifikator</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Menunggu / Revisi</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-800">
                    <i data-lucide="clock" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-amber-700"><?= (int)$statsMhs['proses'] ?></p>
            <p class="mt-1 text-xs text-slate-500">Perlu dipantau statusnya</p>
        </div>
    </div>
<?php else: ?>
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Total Kompetisi</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-800">
                    <i data-lucide="trophy" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900"><?= (int)$statsGlobal['total_kompetisi'] ?></p>
            <p class="mt-1 text-xs text-slate-500">Kompetisi terdata di prodi</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pendaftaran Peserta</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-800">
                    <i data-lucide="users" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-900"><?= (int)$statsGlobal['total_pendaftaran'] ?></p>
            <p class="mt-1 text-xs text-slate-500">Total keikutsertaan mahasiswa</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Prestasi Terverifikasi</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-800">
                    <i data-lucide="shield-check" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-emerald-700"><?= (int)$statsGlobal['total_terverifikasi'] ?></p>
            <p class="mt-1 text-xs text-slate-500">Prestasi valid terkonfirmasi</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Antrean Verifikasi</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-800">
                    <i data-lucide="hourglass" class="h-4 w-4"></i>
                </span>
            </div>
            <p class="mt-3 text-2xl font-bold text-amber-700"><?= (int)$statsGlobal['total_antrean'] ?></p>
            <p class="mt-1 text-xs text-slate-500">Pending, ditinjau, atau revisi</p>
        </div>
    </div>
<?php endif; ?>

<!-- Grafik Analitik Chart.js -->
<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Capaian Prestasi per Tingkat Kompetisi</h3>
                <p class="text-xs text-slate-500">Rekapitulasi total prestasi dan status verifikasi per tingkat</p>
            </div>
        </div>
        <div class="relative h-64">
            <canvas id="chartTingkat"></canvas>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Tren Prestasi per Periode Akademik</h3>
                <p class="text-xs text-slate-500">Perbandingan total pengajuan vs prestasi terverifikasi</p>
            </div>
        </div>
        <div class="relative h-64">
            <canvas id="chartPeriode"></canvas>
        </div>
    </div>
</div>

<!-- Tabel Ringkasan -->
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Prestasi Terbaru -->
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Prestasi Terbaru Mahasiswa Pilkom</h3>
                <p class="text-xs text-slate-500">Daftar capaian prestasi mahasiswa yang baru tercatat</p>
            </div>
            <a href="<?= e(BASE_URL) ?>/modules/prestasi/index.php" class="text-xs font-semibold text-blue-900 hover:underline">
                Lihat Semua
            </a>
        </div>

        <?php if (empty($prestasiTerbaru)): ?>
            <div class="p-8 text-center text-xs text-slate-500">
                Belum ada data prestasi yang tercatat.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mahasiswa</th>
                            <th class="px-4 py-3">Prestasi &amp; Kompetisi</th>
                            <th class="px-4 py-3">Tingkat</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <?php foreach ($prestasiTerbaru as $row): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900"><?= e($row['nama_mahasiswa']) ?></p>
                                    <p class="font-mono text-[11px] text-slate-500"><?= e($row['NIM']) ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900"><?= e($row['nama_prestasi']) ?></p>
                                    <p class="text-[11px] text-slate-500"><?= e($row['nama_kompetisi']) ?> • <?= e($row['peringkat']) ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-medium text-blue-800">
                                        <?= e($row['nama_tingkat']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                    <?= e(format_tanggal_id($row['tanggal_perolehan'])) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($row['status_verifikasi']) ?>">
                                        <?= e($row['status_verifikasi']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Kolom Kanan: Pendaftaran Saya (Mahasiswa) atau Kompetisi & Koordinator -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <?php if ($activeRole === 'Mahasiswa' && $idMahasiswa !== null): ?>
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Pendaftaran Terakhir Saya</h3>
                    <p class="text-xs text-slate-500">Status keikutsertaan kompetisi</p>
                </div>
                <a href="<?= e(BASE_URL) ?>/modules/kompetisi/pendaftaran.php" class="text-xs font-semibold text-blue-900 hover:underline">
                    Detail
                </a>
            </div>
            <div class="divide-y divide-slate-100 p-4">
                <?php if (empty($pendaftaranSaya)): ?>
                    <p class="py-6 text-center text-xs text-slate-500">Anda belum mendaftar kompetisi apa pun.</p>
                <?php else: ?>
                    <?php foreach ($pendaftaranSaya as $item): ?>
                        <div class="py-3 first:pt-0 last:pb-0">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-900"><?= e($item['nama_kompetisi']) ?></p>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold <?= status_badge_class($item['nama_status']) ?>">
                                    <?= e($item['nama_status']) ?>
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500">
                                <?= e($item['nama_tingkat']) ?> • Daftar: <?= e(format_tanggal_id($item['tanggal_daftar'])) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">Kompetisi &amp; Koordinator</h3>
                    <p class="text-xs text-slate-500">Jadwal kompetisi terkini</p>
                </div>
                <a href="<?= e(BASE_URL) ?>/modules/kompetisi/index.php" class="text-xs font-semibold text-blue-900 hover:underline">
                    Katalog
                </a>
            </div>
            <div class="divide-y divide-slate-100 p-4">
                <?php if (empty($kompetisiTerbaru)): ?>
                    <p class="py-6 text-center text-xs text-slate-500">Belum ada kompetisi terdaftar.</p>
                <?php else: ?>
                    <?php foreach ($kompetisiTerbaru as $komp): ?>
                        <div class="py-3 first:pt-0 last:pb-0">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-900"><?= e($komp['nama_kompetisi']) ?></p>
                                <span class="shrink-0 rounded-full bg-blue-50 px-2 py-0.5 font-mono text-[10px] font-medium text-blue-800">
                                    <?= e($komp['nama_tingkat']) ?>
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-500">
                                <?= e(format_tanggal_id($komp['tanggal_mulai'])) ?> – <?= e(format_tanggal_id($komp['tanggal_selesai'])) ?>
                            </p>
                            <p class="mt-1 text-[11px] text-slate-600">
                                Koordinator: <span class="font-medium"><?= e($komp['koordinator'] ?: 'Belum ditugaskan') ?></span>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    (function () {
        if (!window.Chart) return;

        Chart.defaults.font.family = '"Plus Jakarta Sans", Inter, system-ui, sans-serif';
        Chart.defaults.font.size = 11;
        Chart.defaults.color = '#64748b';

        const ctxTingkat = document.getElementById('chartTingkat');
        if (ctxTingkat) {
            new Chart(ctxTingkat, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chartTingkatLabels, JSON_UNESCAPED_UNICODE) ?>,
                    datasets: [
                        {
                            label: 'Terverifikasi',
                            data: <?= json_encode($chartTingkatVerified) ?>,
                            backgroundColor: '#1e3a8a',
                            borderRadius: 6,
                        },
                        {
                            label: 'Menunggu / Revisi',
                            data: <?= json_encode($chartTingkatMenunggu) ?>,
                            backgroundColor: '#f59e0b',
                            borderRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        }

        const ctxPeriode = document.getElementById('chartPeriode');
        if (ctxPeriode) {
            new Chart(ctxPeriode, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chartPeriodeLabels, JSON_UNESCAPED_UNICODE) ?>,
                    datasets: [
                        {
                            label: 'Total Prestasi',
                            data: <?= json_encode($chartPeriodeTotal) ?>,
                            backgroundColor: '#94a3b8',
                            borderRadius: 6,
                        },
                        {
                            label: 'Terverifikasi',
                            data: <?= json_encode($chartPeriodeVerified) ?>,
                            backgroundColor: '#059669',
                            borderRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        }
    })();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
