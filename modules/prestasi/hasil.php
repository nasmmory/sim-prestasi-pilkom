<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Mahasiswa', 'Dosen Koordinator', 'Admin']);

$page_title = 'Hasil Kompetisi';
$activeRole = $_SESSION['active_role'];
$idMahasiswaSession = $_SESSION['id_mahasiswa'] ?? null;

if ($activeRole === 'Mahasiswa' && $idMahasiswaSession === null) {
    require_once __DIR__ . '/../../includes/header.php';
    require_once __DIR__ . '/../../includes/sidebar.php';
    echo '<div class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900">Akun Anda belum tertaut dengan profil Mahasiswa.</div>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/prestasi/hasil.php');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'create') {
            $idKompetisi = (int)($_POST['id_kompetisi'] ?? 0);
            $idTim = (int)($_POST['id_tim'] ?? 0);
            $idTimNullable = $idTim > 0 ? $idTim : null;
            $idMhs = ($activeRole === 'Mahasiswa')
                ? (int)$idMahasiswaSession
                : (int)($_POST['id_mahasiswa'] ?? 0);
            $peringkat = trim((string)($_POST['peringkat'] ?? ''));
            $tglPengumuman = (string)($_POST['tanggal_pengumuman'] ?? '');
            $ketHasil = trim((string)($_POST['keterangan_hasil'] ?? ''));

            if ($idKompetisi <= 0 || $idMhs <= 0 || $peringkat === '' || $tglPengumuman === '') {
                throw new RuntimeException('Kompetisi, mahasiswa, peringkat, dan tanggal pengumuman wajib diisi.');
            }

            $pdo->prepare(
                'INSERT INTO hasil_kompetisi (id_kompetisi, id_tim, id_mahasiswa, peringkat, keterangan_hasil, tanggal_pengumuman)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$idKompetisi, $idTimNullable, $idMhs, $peringkat, $ketHasil, $tglPengumuman]);

            set_flash('success', 'Hasil kompetisi berhasil dicatat. Mahasiswa kini dapat mengajukan klaim prestasi dari hasil ini.');
        } elseif ($action === 'delete') {
            $idHasil = (int)($_POST['id_hasil'] ?? 0);
            if ($idHasil > 0) {
                if ($activeRole === 'Mahasiswa') {
                    $st = $pdo->prepare('DELETE FROM hasil_kompetisi WHERE id_hasil = ? AND id_mahasiswa = ?');
                    $st->execute([$idHasil, $idMahasiswaSession]);
                } else {
                    $st = $pdo->prepare('DELETE FROM hasil_kompetisi WHERE id_hasil = ?');
                    $st->execute([$idHasil]);
                }
                set_flash('success', 'Data hasil kompetisi dihapus.');
            }
        }
    } catch (Throwable $e) {
        $msg = ($e instanceof PDOException && $e->getCode() === '23000')
            ? 'Hasil kompetisi tidak dapat dihapus karena sudah ditautkan ke pengajuan Prestasi.'
            : $e->getMessage();
        set_flash('error', $msg);
    }

    redirect_to('/modules/prestasi/hasil.php');
}

// Dropdown kompetisi
$kompetisiList = $pdo->query(
    'SELECT k.id_kompetisi, k.nama_kompetisi, tk.nama_tingkat
     FROM kompetisi k
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     ORDER BY k.tanggal_mulai DESC'
)->fetchAll();

// Dropdown tim (jika Mahasiswa, hanya tim miliknya/yang diikuti)
if ($activeRole === 'Mahasiswa' && $idMahasiswaSession !== null) {
    $stTim = $pdo->prepare(
        'SELECT DISTINCT t.id_tim, t.nama_tim, t.tanggal_dibentuk, k.nama_kompetisi
         FROM tim t
         INNER JOIN kompetisi k ON t.id_kompetisi = k.id_kompetisi
         LEFT JOIN tim_mahasiswa tm ON tm.id_tim = t.id_tim
         WHERE t.id_ketua = ? OR tm.id_mahasiswa = ?
         ORDER BY t.tanggal_dibentuk DESC'
    );
    $stTim->execute([$idMahasiswaSession, $idMahasiswaSession]);
    $timList = $stTim->fetchAll();
} else {
    $timList = $pdo->query(
        'SELECT t.id_tim, t.nama_tim, k.nama_kompetisi
         FROM tim t
         INNER JOIN kompetisi k ON t.id_kompetisi = k.id_kompetisi
         ORDER BY t.tanggal_dibentuk DESC'
    )->fetchAll();
}

$mahasiswaList = ($activeRole === 'Mahasiswa')
    ? []
    : $pdo->query('SELECT id_mahasiswa, NIM, nama_lengkap FROM mahasiswa ORDER BY angkatan DESC, nama_lengkap ASC')->fetchAll();

// Daftar hasil kompetisi
$sqlHasil = "SELECT
                hk.id_hasil,
                hk.id_mahasiswa,
                hk.peringkat,
                hk.keterangan_hasil,
                hk.tanggal_pengumuman,
                k.nama_kompetisi,
                tk.nama_tingkat,
                t.nama_tim,
                m.NIM,
                m.nama_lengkap AS nama_mahasiswa,
                (SELECT COUNT(*) FROM prestasi p WHERE p.id_hasil = hk.id_hasil) AS sudah_diajukan
             FROM hasil_kompetisi hk
             INNER JOIN kompetisi k ON hk.id_kompetisi = k.id_kompetisi
             INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
             LEFT JOIN tim t ON hk.id_tim = t.id_tim
             LEFT JOIN mahasiswa m ON hk.id_mahasiswa = m.id_mahasiswa";

$params = [];
if ($activeRole === 'Mahasiswa' && $idMahasiswaSession !== null) {
    $sqlHasil .= ' WHERE hk.id_mahasiswa = ?';
    $params[] = $idMahasiswaSession;
}
$sqlHasil .= ' ORDER BY hk.tanggal_pengumuman DESC, hk.id_hasil DESC';

$stHasil = $pdo->prepare($sqlHasil);
$stHasil->execute($params);
$hasilList = $stHasil->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Form Catat Hasil Kompetisi -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Catat Hasil Kompetisi</h2>
        <p class="mt-1 text-sm text-slate-500">Catat capaian peringkat sebelum mengajukan klaim prestasi.</p>

        <form action="" method="POST" class="mt-4 space-y-3.5 text-sm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Kompetisi *</label>
                <select name="id_kompetisi" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                    <option value="">-- Pilih Kompetisi --</option>
                    <?php foreach ($kompetisiList as $k): ?>
                        <option value="<?= (int)$k['id_kompetisi'] ?>">
                            <?= e($k['nama_kompetisi']) ?> (<?= e($k['nama_tingkat']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($activeRole !== 'Mahasiswa'): ?>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Mahasiswa *</label>
                    <select name="id_mahasiswa" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                        <option value="">-- Pilih Mahasiswa --</option>
                        <?php foreach ($mahasiswaList as $m): ?>
                            <option value="<?= (int)$m['id_mahasiswa'] ?>"><?= e($m['NIM'] . ' — ' . $m['nama_lengkap']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Tim (Opsional, jika beregu)</label>
                <select name="id_tim" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                    <option value="0">-- Individu / Tanpa Tim --</option>
                    <?php foreach ($timList as $t): ?>
                        <option value="<?= (int)$t['id_tim'] ?>"><?= e($t['nama_tim']) ?> (<?= e($t['nama_kompetisi']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Peringkat / Capaian *</label>
                <input type="text" name="peringkat" required placeholder="Misal: Juara 1 Nasional / Finalis / Best Paper"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Pengumuman *</label>
                <input type="date" name="tanggal_pengumuman" required value="<?= date('Y-m-d') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan Hasil</label>
                <textarea name="keterangan_hasil" rows="2" placeholder="Detail singkat penghargaan atau kategori..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none"></textarea>
            </div>

            <button type="submit" class="w-full rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                Simpan Hasil Kompetisi
            </button>
        </form>
    </div>

    <!-- Tabel Hasil Kompetisi -->
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Daftar Hasil Kompetisi (<?= count($hasilList) ?>)</h2>
        </div>

        <?php if (empty($hasilList)): ?>
            <div class="p-10 text-center text-xs text-slate-500">Belum ada hasil kompetisi yang tercatat.</div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mahasiswa / Tim</th>
                            <th class="px-4 py-3">Kompetisi &amp; Peringkat</th>
                            <th class="px-4 py-3">Pengumuman</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($hasilList as $h): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900"><?= e($h['nama_mahasiswa'] ?: '-') ?></p>
                                    <p class="font-mono text-[11px] text-slate-500">
                                        <?= e($h['NIM'] ?: '') ?><?= !empty($h['nama_tim']) ? ' • Tim: ' . e($h['nama_tim']) : '' ?>
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900"><?= e($h['nama_kompetisi']) ?></p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">
                                            <?= e($h['peringkat']) ?>
                                        </span>
                                        <span class="rounded-full bg-blue-50 px-2 py-0.5 font-mono text-[10px] text-blue-800">
                                            <?= e($h['nama_tingkat']) ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                    <?= e(format_tanggal_id($h['tanggal_pengumuman'])) ?>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <?php if ($activeRole === 'Mahasiswa' && (int)$h['sudah_diajukan'] === 0): ?>
                                        <a href="<?= e(BASE_URL) ?>/modules/prestasi/ajukan.php?id_hasil=<?= (int)$h['id_hasil'] ?>"
                                           class="inline-flex rounded-lg bg-blue-900 px-2.5 py-1 font-semibold text-white hover:bg-blue-800">
                                            Ajukan Prestasi
                                        </a>
                                    <?php elseif ((int)$h['sudah_diajukan'] > 0): ?>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">
                                            Sudah Diajukan
                                        </span>
                                    <?php endif; ?>

                                    <?php if ((int)$h['sudah_diajukan'] === 0): ?>
                                        <form action="" method="POST" class="inline" onsubmit="return confirm('Hapus hasil kompetisi ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_hasil" value="<?= (int)$h['id_hasil'] ?>">
                                            <button type="submit" class="ml-1 rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">
                                                Hapus
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
