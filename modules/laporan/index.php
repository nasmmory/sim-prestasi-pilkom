<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin', 'Pimpinan Prodi', 'Dosen Koordinator']);

$page_title = 'Laporan & Analitik Prestasi';
$use_chartjs = true;
$activeRole = $_SESSION['active_role'];

// Simpan arsip Laporan_Prestasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $activeRole === 'Admin') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/laporan/index.php');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'save_laporan') {
            $idPeriode = (int)($_POST['id_periode'] ?? 0);
            $awal = (string)($_POST['periode_awal'] ?? '');
            $akhir = (string)($_POST['periode_akhir'] ?? '');
            $keterangan = trim((string)($_POST['keterangan'] ?? ''));

            if ($idPeriode <= 0 || $awal === '' || $akhir === '') {
                throw new RuntimeException('Periode akademik, tanggal awal, dan tanggal akhir wajib diisi.');
            }
            if ($akhir < $awal) {
                throw new RuntimeException('Tanggal akhir tidak boleh lebih awal dari tanggal awal.');
            }

            $pdo->prepare(
                'INSERT INTO laporan_prestasi (id_periode, periode_awal, periode_akhir, keterangan)
                 VALUES (?, ?, ?, ?)'
            )->execute([$idPeriode, $awal, $akhir, $keterangan]);

            set_flash('success', 'Rekam laporan prestasi berhasil diarsipkan ke tabel Laporan_Prestasi.');
        } elseif ($action === 'delete_laporan') {
            $idLap = (int)($_POST['id_laporan'] ?? 0);
            if ($idLap > 0) {
                $pdo->prepare('DELETE FROM laporan_prestasi WHERE id_laporan = ?')->execute([$idLap]);
                set_flash('success', 'Arsip laporan berhasil dihapus.');
            }
        }
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }

    redirect_to('/modules/laporan/index.php');
}

$filterPeriode = (int)($_GET['periode'] ?? 0);
$periodeList = $pdo->query('SELECT * FROM periode_akademik ORDER BY tanggal_mulai DESC')->fetchAll();

// LAPORAN 1 (JOIN + COUNT + SUM + ROUND): Rekap per Tingkat Kompetisi
$sqlTingkat = "SELECT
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
               LEFT JOIN kompetisi k
                    ON k.id_tingkat = tk.id_tingkat" . ($filterPeriode > 0 ? ' AND k.id_periode = :id_p' : '') . "
               LEFT JOIN hasil_kompetisi hk ON hk.id_kompetisi = k.id_kompetisi
               LEFT JOIN prestasi p ON p.id_hasil = hk.id_hasil
               GROUP BY tk.id_tingkat, tk.nama_tingkat
               ORDER BY tk.id_tingkat ASC";
$stTingkat = $pdo->prepare($sqlTingkat);
$stTingkat->execute($filterPeriode > 0 ? [':id_p' => $filterPeriode] : []);
$lapTingkat = $stTingkat->fetchAll();

// LAPORAN 2 (JOIN + COUNT + SUM + ROUND): Rekap per Program Studi & Angkatan
$sqlProdi = "SELECT
                ps.kode_prodi,
                ps.nama_prodi,
                m.angkatan,
                COUNT(DISTINCT m.id_mahasiswa) AS jml_mahasiswa_berprestasi,
                COUNT(DISTINCT p.id_prestasi) AS total_prestasi,
                SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) AS terverifikasi,
                COALESCE(ROUND((SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) * 100.0) / NULLIF(COUNT(DISTINCT p.id_prestasi), 0), 1), 0.0) AS rasio_valid
             FROM prestasi p
             INNER JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
             INNER JOIN program_studi ps ON m.id_prodi = ps.id_prodi
             INNER JOIN hasil_kompetisi hk ON p.id_hasil = hk.id_hasil
             INNER JOIN kompetisi k ON hk.id_kompetisi = k.id_kompetisi";
$paramsProdi = [];
if ($filterPeriode > 0) {
    $sqlProdi .= ' WHERE k.id_periode = ?';
    $paramsProdi[] = $filterPeriode;
}
$sqlProdi .= ' GROUP BY ps.id_prodi, ps.kode_prodi, ps.nama_prodi, m.angkatan
               ORDER BY total_prestasi DESC, m.angkatan DESC';
$stProdi = $pdo->prepare($sqlProdi);
$stProdi->execute($paramsProdi);
$lapProdi = $stProdi->fetchAll();

// LAPORAN 3 (JOIN + COUNT + SUM + ROUND): Produktivitas Kompetisi & Prestasi per Periode Akademik
$lapPeriode = $pdo->query(
    "SELECT
        pa.id_periode,
        CONCAT(pa.tahun_akademik, ' ', pa.semester) AS periode,
        COUNT(DISTINCT k.id_kompetisi) AS total_kompetisi,
        COUNT(DISTINCT km.id_kompetisi_mahasiswa) AS total_pendaftar,
        COUNT(DISTINCT p.id_prestasi) AS total_prestasi,
        SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) AS total_terverifikasi,
        COALESCE(ROUND((COUNT(DISTINCT p.id_prestasi) * 100.0) / NULLIF(COUNT(DISTINCT km.id_kompetisi_mahasiswa), 0), 1), 0.0) AS rasio_konversi
     FROM periode_akademik pa
     LEFT JOIN kompetisi k ON k.id_periode = pa.id_periode
     LEFT JOIN kompetisi_mahasiswa km ON km.id_kompetisi = k.id_kompetisi
     LEFT JOIN hasil_kompetisi hk ON hk.id_kompetisi = k.id_kompetisi
     LEFT JOIN prestasi p ON p.id_hasil = hk.id_hasil
     GROUP BY pa.id_periode, pa.tahun_akademik, pa.semester
     ORDER BY pa.tanggal_mulai ASC"
)->fetchAll();

// LAPORAN 4 (JOIN + COUNT + SUM): Kontribusi Dosen Koordinator
$sqlDosen = "SELECT
                d.NIP,
                d.nama_lengkap,
                COUNT(DISTINCT kd.id_kompetisi) AS jml_kompetisi_dikoordinasi,
                COUNT(DISTINCT p.id_prestasi) AS total_prestasi_terkait,
                SUM(CASE WHEN p.status_verifikasi = 'Terverifikasi' THEN 1 ELSE 0 END) AS prestasi_terverifikasi
             FROM dosen d
             LEFT JOIN kompetisi_dosen kd ON d.id_dosen = kd.id_dosen
             LEFT JOIN kompetisi k ON kd.id_kompetisi = k.id_kompetisi" . ($filterPeriode > 0 ? ' AND k.id_periode = ?' : '') . "
             LEFT JOIN hasil_kompetisi hk ON hk.id_kompetisi = k.id_kompetisi
             LEFT JOIN prestasi p ON p.id_hasil = hk.id_hasil
             GROUP BY d.id_dosen, d.NIP, d.nama_lengkap
             ORDER BY total_prestasi_terkait DESC, jml_kompetisi_dikoordinasi DESC";
$stDosen = $pdo->prepare($sqlDosen);
$stDosen->execute($filterPeriode > 0 ? [$filterPeriode] : []);
$lapDosen = $stDosen->fetchAll();

// Arsip Laporan_Prestasi
$arsipLaporan = $pdo->query(
    'SELECT lp.*, pa.tahun_akademik, pa.semester
     FROM laporan_prestasi lp
     INNER JOIN periode_akademik pa ON lp.id_periode = pa.id_periode
     ORDER BY lp.tanggal_cetak DESC'
)->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<style>
@media print {
    #app-sidebar, #sidebar-backdrop, header, footer, .no-print {
        display: none !important;
    }
    .lg\:pl-64 {
        padding-left: 0 !important;
    }
    body {
        background: #ffffff !important;
    }
}
</style>

<!-- Filter & Tombol Cetak -->
<div class="no-print mb-6 flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
    <div>
        <h2 class="text-base font-semibold text-slate-900">Laporan Analitik &amp; Rekapitulasi Prestasi</h2>
        <p class="mt-0.5 text-xs text-slate-500">
            Menyajikan 4 laporan relasional dengan <code class="rounded bg-blue-50 px-1 font-mono text-[11px] text-blue-800">JOIN</code> dan fungsi agregat (<code class="font-mono">COUNT</code>, <code class="font-mono">SUM</code>, <code class="font-mono">ROUND</code>).
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <form action="" method="GET" class="flex items-center gap-2 text-xs">
            <select name="periode" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                <option value="0">Semua Periode Akademik</option>
                <?php foreach ($periodeList as $p): ?>
                    <option value="<?= (int)$p['id_periode'] ?>" <?= $filterPeriode === (int)$p['id_periode'] ? 'selected' : '' ?>>
                        <?= e($p['tahun_akademik'] . ' ' . $p['semester']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-800">
            <i data-lucide="printer" class="h-4 w-4"></i>
            Cetak / PDF
        </button>
    </div>
</div>

<!-- Grafik Visualisasi -->
<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="text-sm font-semibold text-slate-900">Distribusi Prestasi per Tingkat Kompetisi</h3>
        <div class="mt-4 h-64">
            <canvas id="lapChartTingkat"></canvas>
        </div>
    </div>
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="text-sm font-semibold text-slate-900">Tren Peserta &amp; Prestasi per Periode Akademik</h3>
        <div class="mt-4 h-64">
            <canvas id="lapChartPeriode"></canvas>
        </div>
    </div>
</div>

<!-- Laporan 1 & 2 -->
<div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">1. Rekap Prestasi per Tingkat Kompetisi</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Tingkat</th>
                        <th class="px-4 py-3 text-right">Kompetisi</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Valid</th>
                        <th class="px-4 py-3 text-right">% Valid</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lapTingkat as $lt): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= e($lt['nama_tingkat']) ?></td>
                            <td class="px-4 py-3 text-right font-mono"><?= (int)$lt['total_kompetisi'] ?></td>
                            <td class="px-4 py-3 text-right font-mono font-semibold"><?= (int)$lt['total_prestasi'] ?></td>
                            <td class="px-4 py-3 text-right font-mono text-emerald-700"><?= (int)$lt['total_terverifikasi'] ?></td>
                            <td class="px-4 py-3 text-right font-mono"><?= e((string)$lt['persentase_terverifikasi']) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">2. Rekap Capaian per Prodi &amp; Angkatan</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Program Studi</th>
                        <th class="px-4 py-3">Angkatan</th>
                        <th class="px-4 py-3 text-right">Mhs</th>
                        <th class="px-4 py-3 text-right">Prestasi</th>
                        <th class="px-4 py-3 text-right">Valid (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($lapProdi)): ?>
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada data pada periode terpilih.</td></tr>
                    <?php else: ?>
                        <?php foreach ($lapProdi as $lp): ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-900"><?= e($lp['nama_prodi']) ?></td>
                                <td class="px-4 py-3 font-mono"><?= (int)$lp['angkatan'] ?></td>
                                <td class="px-4 py-3 text-right font-mono"><?= (int)$lp['jml_mahasiswa_berprestasi'] ?></td>
                                <td class="px-4 py-3 text-right font-mono font-semibold"><?= (int)$lp['total_prestasi'] ?></td>
                                <td class="px-4 py-3 text-right font-mono text-emerald-700"><?= (int)$lp['terverifikasi'] ?> (<?= e((string)$lp['rasio_valid']) ?>%)</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Laporan 3 & 4 -->
<div class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">3. Produktivitas Kompetisi per Periode Akademik</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3 text-right">Lomba</th>
                        <th class="px-4 py-3 text-right">Pendaftar</th>
                        <th class="px-4 py-3 text-right">Prestasi</th>
                        <th class="px-4 py-3 text-right">Konversi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lapPeriode as $lpd): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= e($lpd['periode']) ?></td>
                            <td class="px-4 py-3 text-right font-mono"><?= (int)$lpd['total_kompetisi'] ?></td>
                            <td class="px-4 py-3 text-right font-mono"><?= (int)$lpd['total_pendaftar'] ?></td>
                            <td class="px-4 py-3 text-right font-mono font-semibold"><?= (int)$lpd['total_prestasi'] ?></td>
                            <td class="px-4 py-3 text-right font-mono"><?= e((string)$lpd['rasio_konversi']) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">4. Kontribusi Dosen Koordinator</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Dosen</th>
                        <th class="px-4 py-3 text-right">Kompetisi</th>
                        <th class="px-4 py-3 text-right">Prestasi</th>
                        <th class="px-4 py-3 text-right">Terverifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($lapDosen as $ld): ?>
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900"><?= e($ld['nama_lengkap']) ?></p>
                                <p class="font-mono text-[10px] text-slate-500">NIP <?= e($ld['NIP']) ?></p>
                            </td>
                            <td class="px-4 py-3 text-right font-mono"><?= (int)$ld['jml_kompetisi_dikoordinasi'] ?></td>
                            <td class="px-4 py-3 text-right font-mono font-semibold"><?= (int)$ld['total_prestasi_terkait'] ?></td>
                            <td class="px-4 py-3 text-right font-mono text-emerald-700"><?= (int)$ld['prestasi_terverifikasi'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Arsip Laporan_Prestasi -->
<div class="no-print grid grid-cols-1 gap-6 xl:grid-cols-3">
    <?php if ($activeRole === 'Admin'): ?>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Catat Arsip Laporan Prestasi</h3>
            <p class="mt-1 text-xs text-slate-500">Simpan catatan periode laporan ke tabel <code class="rounded bg-blue-50 px-1 font-mono text-[11px] text-blue-800">Laporan_Prestasi</code>.</p>
            <form action="" method="POST" class="mt-4 space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_laporan">

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Periode Akademik *</label>
                    <select name="id_periode" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                        <?php foreach ($periodeList as $p): ?>
                            <option value="<?= (int)$p['id_periode'] ?>"><?= e($p['tahun_akademik'] . ' ' . $p['semester']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Periode Awal *</label>
                        <input type="date" name="periode_awal" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Periode Akhir *</label>
                        <input type="date" name="periode_akhir" required value="<?= date('Y-m-d') ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Keterangan</label>
                    <textarea name="keterangan" rows="2" placeholder="Misal: Laporan resmi capaian Pilkom untuk rapat prodi..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none"></textarea>
                </div>

                <button type="submit" class="w-full rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">
                    Simpan Arsip Laporan
                </button>
            </form>
        </div>
    <?php endif; ?>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm <?= $activeRole === 'Admin' ? 'xl:col-span-2' : 'xl:col-span-3' ?>">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">Riwayat Cetak &amp; Arsip Laporan (<?= count($arsipLaporan) ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Periode Akademik</th>
                        <th class="px-4 py-3">Rentang Tanggal</th>
                        <th class="px-4 py-3">Tanggal Cetak</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <?php if ($activeRole === 'Admin'): ?><th class="px-4 py-3 text-right">Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($arsipLaporan as $al): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= e($al['tahun_akademik'] . ' ' . $al['semester']) ?></td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-slate-600">
                                <?= e(format_tanggal_id($al['periode_awal'])) ?> – <?= e(format_tanggal_id($al['periode_akhir'])) ?>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600"><?= e(format_tanggal_id($al['tanggal_cetak'], true)) ?></td>
                            <td class="px-4 py-3 text-slate-700"><?= e($al['keterangan'] ?: '-') ?></td>
                            <?php if ($activeRole === 'Admin'): ?>
                                <td class="px-4 py-3 text-right">
                                    <form action="" method="POST" onsubmit="return confirm('Hapus arsip laporan ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_laporan">
                                        <input type="hidden" name="id_laporan" value="<?= (int)$al['id_laporan'] ?>">
                                        <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">Hapus</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        if (!window.Chart) return;
        Chart.defaults.font.family = '"Plus Jakarta Sans", Inter, system-ui, sans-serif';
        Chart.defaults.font.size = 11;

        const c1 = document.getElementById('lapChartTingkat');
        if (c1) {
            new Chart(c1, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_column($lapTingkat, 'nama_tingkat'), JSON_UNESCAPED_UNICODE) ?>,
                    datasets: [{
                        data: <?= json_encode(array_map('intval', array_column($lapTingkat, 'total_prestasi'))) ?>,
                        backgroundColor: ['#1e3a8a', '#2563eb', '#059669', '#f59e0b', '#dc2626']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }

        const c2 = document.getElementById('lapChartPeriode');
        if (c2) {
            new Chart(c2, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_column($lapPeriode, 'periode'), JSON_UNESCAPED_UNICODE) ?>,
                    datasets: [
                        {
                            label: 'Pendaftar Kompetisi',
                            data: <?= json_encode(array_map('intval', array_column($lapPeriode, 'total_pendaftar'))) ?>,
                            backgroundColor: '#94a3b8',
                            borderRadius: 6
                        },
                        {
                            label: 'Total Prestasi',
                            data: <?= json_encode(array_map('intval', array_column($lapPeriode, 'total_prestasi'))) ?>,
                            backgroundColor: '#1e3a8a',
                            borderRadius: 6
                        },
                        {
                            label: 'Terverifikasi',
                            data: <?= json_encode(array_map('intval', array_column($lapPeriode, 'total_terverifikasi'))) ?>,
                            backgroundColor: '#059669',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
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
