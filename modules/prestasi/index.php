<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Mahasiswa', 'Dosen Koordinator', 'Admin', 'Pimpinan Prodi']);

$page_title = 'Daftar Prestasi Mahasiswa';
$activeRole = $_SESSION['active_role'];
$idMahasiswaSession = $_SESSION['id_mahasiswa'] ?? null;

// Filter
$search = trim((string)($_GET['q'] ?? ''));
$filterStatus = trim((string)($_GET['status'] ?? ''));
$filterTingkat = (int)($_GET['tingkat'] ?? 0);
$filterPeriode = (int)($_GET['periode'] ?? 0);
$scope = (string)($_GET['scope'] ?? (($activeRole === 'Mahasiswa') ? 'mine' : 'all'));

$tingkatList = $pdo->query('SELECT id_tingkat, nama_tingkat FROM tingkat_kompetisi ORDER BY id_tingkat ASC')->fetchAll();
$periodeList = $pdo->query('SELECT id_periode, tahun_akademik, semester FROM periode_akademik ORDER BY tanggal_mulai DESC')->fetchAll();
$statusList = $pdo->query('SELECT nama_status FROM status_verifikasi ORDER BY id_status_verif ASC')->fetchAll(PDO::FETCH_COLUMN);

$where = [];
$params = [];

if ($activeRole === 'Mahasiswa' && $idMahasiswaSession !== null) {
    if ($scope === 'mine') {
        $where[] = 'p.id_mahasiswa = :id_mhs';
        $params[':id_mhs'] = $idMahasiswaSession;
    } else {
        $where[] = "p.status_verifikasi = 'Terverifikasi'";
    }
}

if ($search !== '') {
    $where[] = '(m.nama_lengkap LIKE :q1 OR m.NIM LIKE :q2 OR p.nama_prestasi LIKE :q3 OR k.nama_kompetisi LIKE :q4)';
    $like = '%' . $search . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if ($filterStatus !== '') {
    $where[] = 'p.status_verifikasi = :stts';
    $params[':stts'] = $filterStatus;
}
if ($filterTingkat > 0) {
    $where[] = 'tk.id_tingkat = :tkt';
    $params[':tkt'] = $filterTingkat;
}
if ($filterPeriode > 0) {
    $where[] = 'pa.id_periode = :prd';
    $params[':prd'] = $filterPeriode;
}

$sql = 'SELECT
            p.id_prestasi,
            m.id_mahasiswa,
            m.NIM,
            m.nama_lengkap AS nama_mahasiswa,
            m.angkatan,
            ps.kode_prodi,
            ps.nama_prodi,
            pa.id_periode,
            pa.tahun_akademik,
            pa.semester,
            k.id_kompetisi,
            k.nama_kompetisi,
            tk.id_tingkat,
            tk.nama_tingkat,
            py.nama_penyelenggara,
            t.nama_tim,
            hk.peringkat,
            jp.nama_jenis AS jenis_prestasi,
            p.nama_prestasi,
            p.tanggal_perolehan,
            p.status_verifikasi
        FROM prestasi p
        INNER JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
        INNER JOIN program_studi ps ON m.id_prodi = ps.id_prodi
        INNER JOIN hasil_kompetisi hk ON p.id_hasil = hk.id_hasil
        INNER JOIN kompetisi k ON hk.id_kompetisi = k.id_kompetisi
        INNER JOIN periode_akademik pa ON k.id_periode = pa.id_periode
        INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
        INNER JOIN penyelenggara py ON k.id_penyelenggara = py.id_penyelenggara
        INNER JOIN jenis_prestasi jp ON p.id_jenis_prestasi = jp.id_jenis_prestasi
        LEFT JOIN tim t ON hk.id_tim = t.id_tim';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.tanggal_perolehan DESC, p.id_prestasi DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$prestasiList = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<!-- Filter & Header -->
<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Rekapitulasi Prestasi Mahasiswa</h2>
            <p class="mt-0.5 text-xs text-slate-500">
                Daftar capaian prestasi mahasiswa Program Studi Pendidikan Ilmu Komputer.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($activeRole === 'Mahasiswa'): ?>
                <a href="<?= e(BASE_URL) ?>/modules/prestasi/ajukan.php"
                   class="inline-flex items-center gap-2 rounded-lg bg-blue-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                    <i data-lucide="upload-cloud" class="h-4 w-4"></i>
                    Ajukan Prestasi
                </a>
            <?php endif; ?>
        </div>
    </div>

    <form action="" method="GET" class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 text-xs sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2">
            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pencarian</label>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="NIM, nama, judul prestasi, atau lomba..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
        </div>

        <?php if ($activeRole === 'Mahasiswa'): ?>
            <div>
                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tampilan</label>
                <select name="scope" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    <option value="mine" <?= $scope === 'mine' ? 'selected' : '' ?>>Prestasi Saya</option>
                    <option value="prodi" <?= $scope === 'prodi' ? 'selected' : '' ?>>Terverifikasi Prodi</option>
                </select>
            </div>
        <?php endif; ?>

        <div>
            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tingkat</label>
            <select name="tingkat" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                <option value="0">Semua Tingkat</option>
                <?php foreach ($tingkatList as $t): ?>
                    <option value="<?= (int)$t['id_tingkat'] ?>" <?= $filterTingkat === (int)$t['id_tingkat'] ? 'selected' : '' ?>>
                        <?= e($t['nama_tingkat']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Periode</label>
            <select name="periode" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                <option value="0">Semua Periode</option>
                <?php foreach ($periodeList as $p): ?>
                    <option value="<?= (int)$p['id_periode'] ?>" <?= $filterPeriode === (int)$p['id_periode'] ? 'selected' : '' ?>>
                        <?= e($p['tahun_akademik'] . ' ' . $p['semester']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <div class="flex-1">
                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    <option value="">Semua</option>
                    <?php foreach ($statusList as $stName): ?>
                        <option value="<?= e($stName) ?>" <?= $filterStatus === $stName ? 'selected' : '' ?>>
                            <?= e($stName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-blue-900 px-3.5 py-2 font-semibold text-white hover:bg-blue-800">Filter</button>
        </div>
    </form>
</div>

<!-- Tabel Daftar Prestasi -->
<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-5 py-4">
        <h3 class="text-sm font-semibold text-slate-900">Data Prestasi (<?= count($prestasiList) ?>)</h3>
    </div>

    <?php if (empty($prestasiList)): ?>
        <div class="p-10 text-center text-sm text-slate-500">
            Belum ada data prestasi yang sesuai dengan filter.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Prestasi &amp; Kompetisi</th>
                        <th class="px-4 py-3">Tingkat &amp; Periode</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($prestasiList as $row): ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900"><?= e($row['nama_mahasiswa']) ?></p>
                                <p class="font-mono text-[11px] text-slate-500"><?= e($row['NIM']) ?> • <?= e($row['kode_prodi']) ?></p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900"><?= e($row['nama_prestasi']) ?></p>
                                <p class="text-[11px] text-slate-600">
                                    <?= e($row['nama_kompetisi']) ?> • <span class="font-medium"><?= e($row['peringkat']) ?></span>
                                    <?= !empty($row['nama_tim']) ? ' (Tim ' . e($row['nama_tim']) . ')' : '' ?>
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-medium text-blue-800">
                                    <?= e($row['nama_tingkat']) ?>
                                </span>
                                <p class="mt-1 text-[11px] text-slate-500"><?= e($row['tahun_akademik'] . ' ' . $row['semester']) ?></p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                <?= e(format_tanggal_id($row['tanggal_perolehan'])) ?>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($row['status_verifikasi']) ?>">
                                    <?= e($row['status_verifikasi']) ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="<?= e(BASE_URL) ?>/modules/prestasi/detail.php?id=<?= (int)$row['id_prestasi'] ?>"
                                   class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
