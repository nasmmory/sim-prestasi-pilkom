<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Verifikator', 'Admin']);

$page_title = 'Verifikasi Prestasi';

$statusVerifList = $pdo->query('SELECT id_status_verif, nama_status FROM status_verifikasi ORDER BY id_status_verif ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/verifikasi/index.php');
    }

    try {
        $idPrestasi = (int)($_POST['id_prestasi'] ?? 0);
        $idStatusVerif = (int)($_POST['id_status_verif'] ?? 0);
        $catatan = trim((string)($_POST['catatan_verifikator'] ?? ''));
        $idPenggunaVerifikator = (int)($_SESSION['user_id'] ?? 0);

        if ($idPrestasi <= 0 || $idStatusVerif <= 0 || $idPenggunaVerifikator <= 0) {
            throw new RuntimeException('Data prestasi, status verifikasi, dan akun verifikator wajib tersedia.');
        }

        // Insert ke Verifikasi_Prestasi (Trigger trg_after_insert_verifikasi_prestasi otomatis memperbarui Prestasi.status_verifikasi)
        $pdo->prepare(
            'INSERT INTO verifikasi_prestasi (id_prestasi, id_pengguna_verifikator, id_status_verif, catatan_verifikator)
             VALUES (?, ?, ?, ?)'
        )->execute([$idPrestasi, $idPenggunaVerifikator, $idStatusVerif, $catatan]);

        set_flash('success', 'Hasil verifikasi prestasi berhasil disimpan dan status otomatis disinkronkan.');
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }

    redirect_to('/modules/verifikasi/index.php');
}

// Ringkasan jumlah per status
$statusCounts = [];
foreach ($pdo->query('SELECT status_verifikasi, COUNT(*) AS jml FROM prestasi GROUP BY status_verifikasi')->fetchAll() as $sc) {
    $statusCounts[$sc['status_verifikasi']] = (int)$sc['jml'];
}

$filterStatus = trim((string)($_GET['status'] ?? 'antrean'));
$search = trim((string)($_GET['q'] ?? ''));

$where = [];
$params = [];

if ($filterStatus === 'antrean') {
    $where[] = "p.status_verifikasi IN ('Pending', 'Dalam Peninjauan', 'Perlu Revisi')";
} elseif ($filterStatus !== '' && $filterStatus !== 'semua') {
    $where[] = 'p.status_verifikasi = :st';
    $params[':st'] = $filterStatus;
}

if ($search !== '') {
    $where[] = '(m.nama_lengkap LIKE :q1 OR m.NIM LIKE :q2 OR p.nama_prestasi LIKE :q3)';
    $like = '%' . $search . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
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
            p.status_verifikasi,
            (SELECT vp.catatan_verifikator
             FROM verifikasi_prestasi vp
             WHERE vp.id_prestasi = p.id_prestasi
             ORDER BY vp.tanggal_verifikasi DESC, vp.id_verifikasi DESC
             LIMIT 1) AS catatan_terakhir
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
$sql .= " ORDER BY FIELD(p.status_verifikasi, 'Pending', 'Dalam Peninjauan', 'Perlu Revisi', 'Terverifikasi', 'Ditolak'), p.tanggal_perolehan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$antreanList = $stmt->fetchAll();

// Ambil dokumen per prestasi untuk tombol preview cepat
$dokByPrestasi = [];
if (!empty($antreanList)) {
    $pIds = array_map(static fn(array $r): int => (int)$r['id_prestasi'], $antreanList);
    $ph = implode(',', array_fill(0, count($pIds), '?'));
    $stDok = $pdo->prepare(
        "SELECT dp.id_prestasi, dp.nama_file, dp.lokasi_file, jd.nama_jenis
         FROM dokumen_prestasi dp
         INNER JOIN jenis_dokumen jd ON dp.id_jenis_dokumen = jd.id_jenis_dokumen
         WHERE dp.id_prestasi IN ({$ph})"
    );
    $stDok->execute($pIds);
    foreach ($stDok->fetchAll() as $d) {
        $rel = ltrim((string)$d['lokasi_file'], '/');
        $dokByPrestasi[(int)$d['id_prestasi']][] = [
            'nama'   => $d['nama_file'],
            'jenis'  => $d['nama_jenis'],
            'url'    => BASE_URL . '/' . $rel,
            'ext'    => strtolower(pathinfo($rel, PATHINFO_EXTENSION)),
            'exists' => is_file(dirname(__DIR__, 2) . '/' . $rel),
        ];
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<!-- Ringkasan Status -->
<div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
    <?php
    $summaryCards = [
        ['label' => 'Pending',          'key' => 'Pending',          'cls' => 'bg-amber-100 text-amber-800'],
        ['label' => 'Dalam Peninjauan', 'key' => 'Dalam Peninjauan', 'cls' => 'bg-amber-100 text-amber-800'],
        ['label' => 'Perlu Revisi',     'key' => 'Perlu Revisi',     'cls' => 'bg-red-100 text-red-800'],
        ['label' => 'Terverifikasi',    'key' => 'Terverifikasi',    'cls' => 'bg-emerald-100 text-emerald-800'],
        ['label' => 'Ditolak',          'key' => 'Ditolak',          'cls' => 'bg-red-100 text-red-800'],
    ];
    foreach ($summaryCards as $card):
    ?>
        <a href="?status=<?= urlencode($card['key']) ?>"
           class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-blue-300">
            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold <?= $card['cls'] ?>">
                <?= e($card['label']) ?>
            </span>
            <p class="mt-2 text-xl font-bold text-slate-900"><?= $statusCounts[$card['key']] ?? 0 ?></p>
        </a>
    <?php endforeach; ?>
</div>

<!-- Filter -->
<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Antrean Verifikasi Prestasi</h2>
            <p class="text-xs text-slate-500">
                Menyimpan verifikasi akan otomatis menyinkronkan status melalui trigger <code class="rounded bg-blue-50 px-1 font-mono text-[11px] text-blue-800">trg_after_insert_verifikasi_prestasi</code>.
            </p>
        </div>
        <form action="" method="GET" class="flex flex-wrap gap-2 text-xs">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari NIM, nama, prestasi..."
                   class="rounded-lg border border-slate-300 px-3 py-1.5 focus:border-blue-900 focus:outline-none">
            <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 focus:border-blue-900 focus:outline-none">
                <option value="antrean" <?= $filterStatus === 'antrean' ? 'selected' : '' ?>>Antrean Aktif (Pending/Tinjau/Revisi)</option>
                <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <?php foreach ($statusVerifList as $sv): ?>
                    <option value="<?= e($sv['nama_status']) ?>" <?= $filterStatus === $sv['nama_status'] ? 'selected' : '' ?>>
                        <?= e($sv['nama_status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="rounded-lg bg-blue-900 px-3.5 py-1.5 font-semibold text-white hover:bg-blue-800">Filter</button>
        </form>
    </div>
</div>

<!-- Daftar Antrean -->
<div class="space-y-4">
    <?php if (empty($antreanList)): ?>
        <div class="rounded-xl border border-slate-200 bg-white p-10 text-center text-xs text-slate-500 shadow-sm">
            Tidak ada pengajuan prestasi pada filter status ini.
        </div>
    <?php else: ?>
        <?php foreach ($antreanList as $row): ?>
            <?php
            $pid = (int)$row['id_prestasi'];
            $doks = $dokByPrestasi[$pid] ?? [];
            ?>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                    <!-- Info Prestasi & Dokumen -->
                    <div class="lg:col-span-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($row['status_verifikasi']) ?>">
                                <?= e($row['status_verifikasi']) ?>
                            </span>
                            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] text-blue-800">
                                <?= e($row['nama_tingkat']) ?>
                            </span>
                            <span class="text-xs text-slate-500"><?= e(format_tanggal_id($row['tanggal_perolehan'])) ?></span>
                        </div>

                        <h3 class="mt-2 text-sm font-bold text-slate-900"><?= e($row['nama_prestasi']) ?></h3>
                        <p class="mt-0.5 text-xs text-slate-600">
                            <span class="font-semibold text-slate-800"><?= e($row['nama_mahasiswa']) ?></span> (<?= e($row['NIM']) ?>) •
                            <?= e($row['nama_kompetisi']) ?> — <span class="font-medium"><?= e($row['peringkat']) ?></span>
                        </p>

                        <?php if (!empty($row['catatan_terakhir'])): ?>
                            <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                <span class="font-semibold">Catatan terakhir:</span> <?= e($row['catatan_terakhir']) ?>
                            </p>
                        <?php endif; ?>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <?php if (empty($doks)): ?>
                                <span class="text-xs text-red-600">Belum ada dokumen bukti.</span>
                            <?php else: ?>
                                <?php foreach ($doks as $d): ?>
                                    <button type="button"
                                            data-dok="<?= e(json_encode($d, JSON_UNESCAPED_UNICODE)) ?>"
                                            onclick="openVerifDoc(this)"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        <i data-lucide="file-text" class="h-3.5 w-3.5 text-blue-900"></i>
                                        <?= e($d['jenis'] . ': ' . $d['nama']) ?>
                                    </button>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <a href="<?= e(BASE_URL) ?>/modules/prestasi/detail.php?id=<?= $pid ?>"
                               class="text-xs font-semibold text-blue-900 hover:underline">
                                Buka Halaman Detail &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Form Keputusan Verifikasi -->
                    <form action="" method="POST" class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id_prestasi" value="<?= $pid ?>">

                        <div>
                            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dicatat sebagai verifikator</label>
                            <p class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-medium text-slate-700">
                                <?= e((string)($_SESSION['nama_lengkap'] ?? $_SESSION['username'] ?? 'Pengguna')) ?>
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tetapkan Status *</label>
                            <select name="id_status_verif" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 focus:border-blue-900 focus:outline-none">
                                <?php foreach ($statusVerifList as $sv): ?>
                                    <option value="<?= (int)$sv['id_status_verif'] ?>" <?= $row['status_verifikasi'] === $sv['nama_status'] ? 'selected' : '' ?>>
                                        <?= e($sv['nama_status']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Catatan Verifikator</label>
                            <textarea name="catatan_verifikator" rows="2" placeholder="Alasan verifikasi, revisi, atau penolakan..."
                                      class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 focus:border-blue-900 focus:outline-none"></textarea>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-blue-900 px-3 py-2 font-semibold text-white hover:bg-blue-800">
                            Simpan Verifikasi
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal Preview Dokumen -->
<div id="verif-doc-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 p-4 backdrop-blur-xs">
    <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 bg-blue-950 px-5 py-3.5 text-white">
            <h3 id="vd-title" class="truncate text-sm font-bold">Pratinjau Dokumen</h3>
            <button type="button" onclick="closeVerifDoc()" class="rounded-lg p-1 text-blue-200 hover:bg-blue-900">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <div id="vd-body" class="flex-1 overflow-auto bg-slate-100 p-4"></div>
        <div class="flex justify-end border-t border-slate-200 bg-white px-5 py-3">
            <button type="button" onclick="closeVerifDoc()" class="rounded-lg bg-blue-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function openVerifDoc(btn) {
        const d = JSON.parse(btn.getAttribute('data-dok') || '{}');
        document.getElementById('vd-title').textContent = (d.jenis ? d.jenis + ' — ' : '') + (d.nama || 'Dokumen');
        const body = document.getElementById('vd-body');

        if (!d.exists) {
            body.innerHTML = `
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-center text-xs text-amber-900">
                    <p class="font-semibold">Berkas fisik belum tersedia di server (data contoh seeder).</p>
                    <p class="mt-1">Silakan uji dengan mengunggah berkas nyata lewat akun Mahasiswa di menu Ajukan Prestasi.</p>
                </div>
            `;
        } else if (d.ext === 'pdf') {
            body.innerHTML = `<iframe src="${d.url}" class="h-[68vh] w-full rounded-lg border border-slate-200 bg-white"></iframe>`;
        } else if (['jpg', 'jpeg', 'png', 'webp'].includes(d.ext)) {
            body.innerHTML = `<img src="${d.url}" alt="${d.nama}" class="mx-auto max-h-[68vh] rounded-lg object-contain">`;
        } else {
            body.innerHTML = `<p class="text-center text-xs text-slate-600">Format berkas ini tidak dapat dipratinjau di browser.</p>`;
        }

        const modal = document.getElementById('verif-doc-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeVerifDoc() {
        const modal = document.getElementById('verif-doc-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.getElementById('vd-body').innerHTML = '';
    }

    document.getElementById('verif-doc-modal')?.addEventListener('click', function (e) {
        if (e.target === this) closeVerifDoc();
    });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
