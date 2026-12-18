<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin', 'Dosen Koordinator']);

$page_title = 'Pemantauan Keikutsertaan';
$activeRole = $_SESSION['active_role'];
$idDosen = $_SESSION['id_dosen'] ?? null;

// Proses update status pendaftaran & catatan koordinasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/kompetisi/monitoring.php');
    }

    $idKm = (int)($_POST['id_kompetisi_mahasiswa'] ?? 0);
    $idStatusBaru = (int)($_POST['id_status'] ?? 0);
    $catatanKoord = trim((string)($_POST['catatan_koordinasi'] ?? ''));

    try {
        if ($idKm <= 0 || $idStatusBaru <= 0) {
            throw new RuntimeException('Data pendaftaran atau status tujuan tidak valid.');
        }

        $pdo->beginTransaction();

        // Update status (Trigger trg_after_update_status_pendaftaran mencatat perubahan status jika id_status berubah)
        $stCurr = $pdo->prepare('SELECT id_status FROM kompetisi_mahasiswa WHERE id_kompetisi_mahasiswa = ?');
        $stCurr->execute([$idKm]);
        $oldStatus = (int)$stCurr->fetchColumn();

        if ($oldStatus !== $idStatusBaru) {
            $pdo->prepare('UPDATE kompetisi_mahasiswa SET id_status = ? WHERE id_kompetisi_mahasiswa = ?')
                ->execute([$idStatusBaru, $idKm]);
        }

        if ($catatanKoord !== '') {
            $aktor = $_SESSION['nama_lengkap'] ?? $_SESSION['username'];
            $pdo->prepare('INSERT INTO riwayat_status_pendaftaran (id_kompetisi_mahasiswa, catatan_perubahan) VALUES (?, ?)')
                ->execute([$idKm, 'Catatan (' . $aktor . '): ' . $catatanKoord]);
        }

        $pdo->commit();
        set_flash('success', 'Status keikutsertaan dan catatan pemantauan berhasil diperbarui.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }
    redirect_to('/modules/kompetisi/monitoring.php');
}

// Filter
$filterKomp = (int)($_GET['kompetisi'] ?? 0);
$filterStatus = (int)($_GET['status'] ?? 0);
$onlyMine = ($activeRole === 'Dosen Koordinator' && $idDosen !== null && ((string)($_GET['scope'] ?? 'mine') === 'mine'));
$search = trim((string)($_GET['q'] ?? ''));

$kompetisiList = $pdo->query('SELECT id_kompetisi, nama_kompetisi FROM kompetisi ORDER BY tanggal_mulai DESC')->fetchAll();
$statusList = $pdo->query('SELECT id_status, nama_status FROM status_pendaftaran ORDER BY id_status ASC')->fetchAll();

$where = [];
$params = [];

if ($filterKomp > 0) {
    $where[] = 'km.id_kompetisi = :id_komp';
    $params[':id_komp'] = $filterKomp;
}
if ($filterStatus > 0) {
    $where[] = 'km.id_status = :id_stts';
    $params[':id_stts'] = $filterStatus;
}
if ($onlyMine) {
    $where[] = 'EXISTS (SELECT 1 FROM kompetisi_dosen kd WHERE kd.id_kompetisi = km.id_kompetisi AND kd.id_dosen = :id_dsn)';
    $params[':id_dsn'] = $idDosen;
}
if ($search !== '') {
    $where[] = '(m.nama_lengkap LIKE :q1 OR m.NIM LIKE :q2 OR k.nama_kompetisi LIKE :q3)';
    $like = '%' . $search . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}

$sql = "SELECT
            km.id_kompetisi_mahasiswa,
            km.id_kompetisi,
            km.id_status,
            km.tanggal_daftar,
            m.NIM,
            m.nama_lengkap,
            m.angkatan,
            k.nama_kompetisi,
            tk.nama_tingkat,
            sp.nama_status,
            GROUP_CONCAT(DISTINCT t.nama_tim SEPARATOR ', ') AS tim_list
        FROM kompetisi_mahasiswa km
        INNER JOIN mahasiswa m ON km.id_mahasiswa = m.id_mahasiswa
        INNER JOIN kompetisi k ON km.id_kompetisi = k.id_kompetisi
        INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
        INNER JOIN status_pendaftaran sp ON km.id_status = sp.id_status
        LEFT JOIN tim_mahasiswa tm ON tm.id_mahasiswa = km.id_mahasiswa
        LEFT JOIN tim t ON t.id_tim = tm.id_tim AND t.id_kompetisi = km.id_kompetisi";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' GROUP BY km.id_kompetisi_mahasiswa, km.id_kompetisi, km.id_status, km.tanggal_daftar,
                   m.NIM, m.nama_lengkap, m.angkatan, k.nama_kompetisi, tk.nama_tingkat, sp.nama_status
          ORDER BY km.tanggal_daftar DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pesertaList = $stmt->fetchAll();

// Ambil timeline riwayat untuk modal
$riwayatByKm = [];
if (!empty($pesertaList)) {
    $ids = array_map(static fn(array $r): int => (int)$r['id_kompetisi_mahasiswa'], $pesertaList);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stRw = $pdo->prepare(
        "SELECT id_kompetisi_mahasiswa, waktu_perubahan, catatan_perubahan
         FROM riwayat_status_pendaftaran
         WHERE id_kompetisi_mahasiswa IN ({$ph})
         ORDER BY waktu_perubahan DESC, id_riwayat DESC"
    );
    $stRw->execute($ids);
    foreach ($stRw->fetchAll() as $rw) {
        $riwayatByKm[(int)$rw['id_kompetisi_mahasiswa']][] = [
            'waktu'   => format_tanggal_id($rw['waktu_perubahan'], true),
            'catatan' => $rw['catatan_perubahan'],
        ];
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<!-- Filter -->
<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="text-sm font-semibold text-slate-900">Pemantauan Keikutsertaan &amp; Riwayat Status</h2>
    <p class="mt-0.5 text-xs text-slate-500">
        Perubahan status otomatis dicatat ke <code class="rounded bg-blue-50 px-1.5 py-0.5 font-mono text-[11px] text-blue-800">Riwayat_Status_Pendaftaran</code> melalui trigger database.
    </p>

    <form action="" method="GET" class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 text-xs sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Cari Mahasiswa / NIM</label>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="NIM atau nama..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
        </div>

        <div>
            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Kompetisi</label>
            <select name="kompetisi" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                <option value="0">Semua Kompetisi</option>
                <?php foreach ($kompetisiList as $k): ?>
                    <option value="<?= (int)$k['id_kompetisi'] ?>" <?= $filterKomp === (int)$k['id_kompetisi'] ? 'selected' : '' ?>>
                        <?= e($k['nama_kompetisi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                <option value="0">Semua Status</option>
                <?php foreach ($statusList as $s): ?>
                    <option value="<?= (int)$s['id_status'] ?>" <?= $filterStatus === (int)$s['id_status'] ? 'selected' : '' ?>>
                        <?= e($s['nama_status']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($activeRole === 'Dosen Koordinator' && $idDosen !== null): ?>
            <div>
                <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Cakupan</label>
                <select name="scope" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    <option value="mine" <?= $onlyMine ? 'selected' : '' ?>>Kompetisi Saya Koordinasikan</option>
                    <option value="all" <?= !$onlyMine ? 'selected' : '' ?>>Semua Kompetisi</option>
                </select>
            </div>
        <?php endif; ?>

        <div class="flex items-end gap-2">
            <button type="submit" class="rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">Terapkan</button>
            <a href="<?= e(BASE_URL) ?>/modules/kompetisi/monitoring.php" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>
</div>

<!-- Tabel Pemantauan -->
<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-200 px-5 py-4">
        <h3 class="text-sm font-semibold text-slate-900">Daftar Peserta Kompetisi (<?= count($pesertaList) ?>)</h3>
    </div>

    <?php if (empty($pesertaList)): ?>
        <div class="p-10 text-center text-xs text-slate-500">
            Tidak ada peserta pendaftaran yang sesuai dengan filter.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Kompetisi &amp; Tim</th>
                        <th class="px-4 py-3">Tanggal Daftar</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Pembaruan Status &amp; Catatan</th>
                        <th class="px-4 py-3 text-right">Timeline</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($pesertaList as $row): ?>
                        <?php
                        $kmId = (int)$row['id_kompetisi_mahasiswa'];
                        $rwItems = $riwayatByKm[$kmId] ?? [];
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-900"><?= e($row['nama_lengkap']) ?></p>
                                <p class="font-mono text-[11px] text-slate-500"><?= e($row['NIM']) ?> • Angk. <?= (int)$row['angkatan'] ?></p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900"><?= e($row['nama_kompetisi']) ?></p>
                                <p class="text-[11px] text-slate-500">
                                    <?= e($row['nama_tingkat']) ?><?= !empty($row['tim_list']) ? ' • Tim: ' . e($row['tim_list']) : '' ?>
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                <?= e(format_tanggal_id($row['tanggal_daftar'], true)) ?>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($row['nama_status']) ?>">
                                    <?= e($row['nama_status']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <form action="" method="POST" class="flex flex-wrap items-center gap-1.5">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id_kompetisi_mahasiswa" value="<?= $kmId ?>">
                                    <select name="id_status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs focus:border-blue-900 focus:outline-none">
                                        <?php foreach ($statusList as $s): ?>
                                            <option value="<?= (int)$s['id_status'] ?>" <?= (int)$row['id_status'] === (int)$s['id_status'] ? 'selected' : '' ?>>
                                                <?= e($s['nama_status']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="catatan_koordinasi" placeholder="Catatan opsional..."
                                           class="w-36 rounded-lg border border-slate-300 px-2 py-1 text-xs focus:border-blue-900 focus:outline-none">
                                    <button type="submit" class="rounded-lg bg-blue-900 px-2.5 py-1 font-semibold text-white hover:bg-blue-800">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <button type="button"
                                        data-title="<?= e($row['nama_lengkap'] . ' — ' . $row['nama_kompetisi']) ?>"
                                        data-riwayat="<?= e(json_encode($rwItems, JSON_UNESCAPED_UNICODE)) ?>"
                                        onclick="openTimelineModal(this)"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-100">
                                    <i data-lucide="history" class="h-3.5 w-3.5"></i>
                                    <?= count($rwItems) ?> Log
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Timeline Riwayat -->
<div id="timeline-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
    <div class="max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 bg-blue-950 px-5 py-4 text-white">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-200">Riwayat Status Pendaftaran</p>
                <h3 id="tl-title" class="mt-0.5 text-sm font-bold"></h3>
            </div>
            <button type="button" onclick="closeTimelineModal()" class="rounded-lg p-1 text-blue-200 hover:bg-blue-900">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <div id="tl-body" class="space-y-3 p-5 text-xs"></div>
        <div class="border-t border-slate-200 bg-slate-50 px-5 py-3 text-right">
            <button type="button" onclick="closeTimelineModal()" class="rounded-lg bg-blue-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function escapeHtmlTl(text) {
        const d = document.createElement('div');
        d.textContent = text ?? '';
        return d.innerHTML;
    }

    function openTimelineModal(btn) {
        const title = btn.getAttribute('data-title') || '';
        const items = JSON.parse(btn.getAttribute('data-riwayat') || '[]');
        document.getElementById('tl-title').textContent = title;

        const body = document.getElementById('tl-body');
        if (!items.length) {
            body.innerHTML = '<p class="text-center text-slate-500">Belum ada riwayat perubahan status.</p>';
        } else {
            body.innerHTML = '<ol class="relative space-y-4 border-l-2 border-blue-200 pl-4">' +
                items.map(item => `
                    <li class="relative">
                        <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-blue-900"></span>
                        <p class="font-mono text-[11px] text-blue-800">${escapeHtmlTl(item.waktu)}</p>
                        <p class="mt-0.5 text-slate-800">${escapeHtmlTl(item.catatan)}</p>
                    </li>
                `).join('') +
                '</ol>';
        }

        const modal = document.getElementById('timeline-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeTimelineModal() {
        const modal = document.getElementById('timeline-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.getElementById('timeline-modal')?.addEventListener('click', function (e) {
        if (e.target === this) closeTimelineModal();
    });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
