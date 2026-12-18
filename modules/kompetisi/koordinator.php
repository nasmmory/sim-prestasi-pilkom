<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin']);

$page_title = 'Penugasan Dosen Koordinator';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/kompetisi/koordinator.php');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'assign') {
            $idKompetisi = (int)($_POST['id_kompetisi'] ?? 0);
            $idDosen = (int)($_POST['id_dosen'] ?? 0);
            $peran = trim((string)($_POST['peran_pendamping'] ?? 'Dosen Koordinator Utama'));

            if ($idKompetisi <= 0 || $idDosen <= 0 || $peran === '') {
                throw new RuntimeException('Kompetisi, dosen, dan peran pendamping wajib diisi.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO kompetisi_dosen (id_kompetisi, id_dosen, peran_pendamping)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE peran_pendamping = VALUES(peran_pendamping)'
            );
            $stmt->execute([$idKompetisi, $idDosen, $peran]);

            set_flash('success', 'Penugasan dosen koordinator berhasil disimpan.');
        } elseif ($action === 'delete') {
            $idKompetisi = (int)($_POST['id_kompetisi'] ?? 0);
            $idDosen = (int)($_POST['id_dosen'] ?? 0);

            if ($idKompetisi > 0 && $idDosen > 0) {
                $pdo->prepare('DELETE FROM kompetisi_dosen WHERE id_kompetisi = ? AND id_dosen = ?')
                    ->execute([$idKompetisi, $idDosen]);
                set_flash('success', 'Penugasan dosen koordinator berhasil dihapus.');
            }
        }
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }

    redirect_to('/modules/kompetisi/koordinator.php');
}

$filterKomp = (int)($_GET['kompetisi'] ?? 0);

$kompetisiList = $pdo->query(
    'SELECT k.id_kompetisi, k.nama_kompetisi, tk.nama_tingkat
     FROM kompetisi k
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     ORDER BY k.tanggal_mulai DESC'
)->fetchAll();

$dosenList = $pdo->query(
    'SELECT d.id_dosen, d.NIP, d.nama_lengkap, ps.kode_prodi
     FROM dosen d
     INNER JOIN program_studi ps ON d.id_prodi = ps.id_prodi
     ORDER BY d.nama_lengkap ASC'
)->fetchAll();

$sql = "SELECT
            kd.id_kompetisi,
            kd.id_dosen,
            kd.peran_pendamping,
            k.nama_kompetisi,
            tk.nama_tingkat,
            d.NIP,
            d.nama_lengkap AS nama_dosen,
            d.email AS email_dosen
        FROM kompetisi_dosen kd
        INNER JOIN kompetisi k ON kd.id_kompetisi = k.id_kompetisi
        INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
        INNER JOIN dosen d ON kd.id_dosen = d.id_dosen";

$params = [];
if ($filterKomp > 0) {
    $sql .= ' WHERE kd.id_kompetisi = ?';
    $params[] = $filterKomp;
}
$sql .= ' ORDER BY k.tanggal_mulai DESC, d.nama_lengkap ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$penugasanList = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Form Penugasan -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900">Tugaskan Dosen Koordinator</h2>
        <p class="mt-1 text-xs text-slate-500">
            Hubungkan dosen dengan kompetisi pada tabel M:N <code class="rounded bg-blue-50 px-1 font-mono text-[11px] text-blue-800">Kompetisi_Dosen</code>.
        </p>

        <form action="" method="POST" class="mt-4 space-y-3.5 text-xs">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="assign">

            <div>
                <label class="mb-1 block font-semibold text-slate-700">Kompetisi *</label>
                <select name="id_kompetisi" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    <option value="">-- Pilih Kompetisi --</option>
                    <?php foreach ($kompetisiList as $k): ?>
                        <option value="<?= (int)$k['id_kompetisi'] ?>">
                            <?= e($k['nama_kompetisi']) ?> (<?= e($k['nama_tingkat']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="mb-1 block font-semibold text-slate-700">Dosen *</label>
                <select name="id_dosen" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    <option value="">-- Pilih Dosen --</option>
                    <?php foreach ($dosenList as $d): ?>
                        <option value="<?= (int)$d['id_dosen'] ?>">
                            <?= e($d['nama_lengkap']) ?> (<?= e($d['kode_prodi']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="mb-1 block font-semibold text-slate-700">Peran Pendamping *</label>
                <input type="text" name="peran_pendamping" required value="Dosen Koordinator Utama"
                       placeholder="Misal: Dosen Koordinator Utama / Coach / Pembimbing"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
            </div>

            <button type="submit" class="w-full rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">
                Simpan Penugasan
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Penugasan -->
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center">
            <h2 class="text-sm font-semibold text-slate-900">Daftar Penugasan Dosen (<?= count($penugasanList) ?>)</h2>
            <form action="" method="GET" class="flex items-center gap-2 text-xs">
                <select name="kompetisi" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2.5 py-1.5 focus:border-blue-900 focus:outline-none">
                    <option value="0">Semua Kompetisi</option>
                    <?php foreach ($kompetisiList as $k): ?>
                        <option value="<?= (int)$k['id_kompetisi'] ?>" <?= $filterKomp === (int)$k['id_kompetisi'] ? 'selected' : '' ?>>
                            <?= e($k['nama_kompetisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if (empty($penugasanList)): ?>
            <div class="p-10 text-center text-xs text-slate-500">Belum ada penugasan dosen koordinator.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Kompetisi</th>
                            <th class="px-4 py-3">Dosen</th>
                            <th class="px-4 py-3">Peran Pendamping</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($penugasanList as $row): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900"><?= e($row['nama_kompetisi']) ?></p>
                                    <span class="mt-0.5 inline-flex rounded-full bg-blue-50 px-2 py-0.5 font-mono text-[10px] text-blue-800">
                                        <?= e($row['nama_tingkat']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900"><?= e($row['nama_dosen']) ?></p>
                                    <p class="font-mono text-[11px] text-slate-500">NIP <?= e($row['NIP']) ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <form action="" method="POST" class="flex items-center gap-1.5">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="assign">
                                        <input type="hidden" name="id_kompetisi" value="<?= (int)$row['id_kompetisi'] ?>">
                                        <input type="hidden" name="id_dosen" value="<?= (int)$row['id_dosen'] ?>">
                                        <input type="text" name="peran_pendamping" value="<?= e($row['peran_pendamping']) ?>"
                                               class="w-44 rounded-lg border border-slate-300 px-2 py-1 text-xs focus:border-blue-900 focus:outline-none">
                                        <button type="submit" class="rounded-lg border border-slate-200 px-2 py-1 font-semibold text-slate-700 hover:bg-slate-100">
                                            Ubah
                                        </button>
                                    </form>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <form action="" method="POST" onsubmit="return confirm('Hapus penugasan dosen ini dari kompetisi?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_kompetisi" value="<?= (int)$row['id_kompetisi'] ?>">
                                        <input type="hidden" name="id_dosen" value="<?= (int)$row['id_dosen'] ?>">
                                        <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
