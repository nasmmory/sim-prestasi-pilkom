<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Mahasiswa', 'Admin']);

$page_title = 'Tim Kompetisi';
$activeRole = $_SESSION['active_role'];
$idMahasiswaSession = $_SESSION['id_mahasiswa'] ?? null;

if ($activeRole === 'Mahasiswa' && $idMahasiswaSession === null) {
    require_once __DIR__ . '/../../includes/header.php';
    require_once __DIR__ . '/../../includes/sidebar.php';
    ?>
    <div class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900">
        Akun Anda belum tertaut dengan profil Mahasiswa. Hubungi pengelola prodi untuk menautkan NIM Anda.
    </div>
    <?php
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

/**
 * Cek apakah pengguna saat ini boleh mengelola tim tertentu (Admin atau Ketua Tim).
 */
function can_manage_team(PDO $pdo, int $idTim, string $role, ?int $idMhs): bool
{
    if ($role === 'Admin') {
        return true;
    }
    if ($idMhs === null) {
        return false;
    }
    $st = $pdo->prepare('SELECT id_ketua FROM tim WHERE id_tim = ? LIMIT 1');
    $st->execute([$idTim]);
    return (int)$st->fetchColumn() === $idMhs;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/tim/index.php');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'create_team') {
            $idKompetisi = (int)($_POST['id_kompetisi'] ?? 0);
            $namaTim = trim((string)($_POST['nama_tim'] ?? ''));
            $tglDibentuk = (string)($_POST['tanggal_dibentuk'] ?? date('Y-m-d'));
            $keterangan = trim((string)($_POST['keterangan'] ?? ''));
            $idKetua = ($activeRole === 'Admin')
                ? (int)($_POST['id_ketua'] ?? 0)
                : (int)$idMahasiswaSession;

            if ($idKompetisi <= 0 || $namaTim === '' || $idKetua <= 0) {
                throw new RuntimeException('Kompetisi, nama tim, dan ketua tim wajib diisi.');
            }

            $pdo->beginTransaction();

            $ins = $pdo->prepare(
                'INSERT INTO tim (id_kompetisi, id_ketua, nama_tim, tanggal_dibentuk, keterangan)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $ins->execute([$idKompetisi, $idKetua, $namaTim, $tglDibentuk, $keterangan]);
            $idTimBaru = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO tim_mahasiswa (id_tim, id_mahasiswa, peran_anggota) VALUES (?, ?, ?)')
                ->execute([$idTimBaru, $idKetua, 'Ketua']);

            $pdo->commit();
            set_flash('success', 'Tim "' . $namaTim . '" berhasil dibentuk dan ketua otomatis tercatat.');
        } elseif ($action === 'add_member') {
            $idTim = (int)($_POST['id_tim'] ?? 0);
            $idAnggota = (int)($_POST['id_mahasiswa'] ?? 0);
            $peranAnggota = trim((string)($_POST['peran_anggota'] ?? 'Anggota')) ?: 'Anggota';

            if (!can_manage_team($pdo, $idTim, $activeRole, $idMahasiswaSession)) {
                throw new RuntimeException('Hanya Ketua Tim atau Admin yang dapat menambah anggota.');
            }
            if ($idTim <= 0 || $idAnggota <= 0) {
                throw new RuntimeException('Pilih mahasiswa yang akan ditambahkan ke tim.');
            }

            $pdo->prepare(
                'INSERT INTO tim_mahasiswa (id_tim, id_mahasiswa, peran_anggota)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE peran_anggota = VALUES(peran_anggota)'
            )->execute([$idTim, $idAnggota, $peranAnggota]);

            set_flash('success', 'Anggota tim berhasil ditambahkan / diperbarui.');
        } elseif ($action === 'remove_member') {
            $idTim = (int)($_POST['id_tim'] ?? 0);
            $idAnggota = (int)($_POST['id_mahasiswa'] ?? 0);

            if (!can_manage_team($pdo, $idTim, $activeRole, $idMahasiswaSession)) {
                throw new RuntimeException('Hanya Ketua Tim atau Admin yang dapat menghapus anggota.');
            }

            $stKetua = $pdo->prepare('SELECT id_ketua FROM tim WHERE id_tim = ?');
            $stKetua->execute([$idTim]);
            if ((int)$stKetua->fetchColumn() === $idAnggota) {
                throw new RuntimeException('Ketua tim tidak dapat dihapus dari anggota tim.');
            }

            $pdo->prepare('DELETE FROM tim_mahasiswa WHERE id_tim = ? AND id_mahasiswa = ?')
                ->execute([$idTim, $idAnggota]);

            set_flash('success', 'Anggota berhasil dikeluarkan dari tim.');
        } elseif ($action === 'delete_team') {
            $idTim = (int)($_POST['id_tim'] ?? 0);
            if (!can_manage_team($pdo, $idTim, $activeRole, $idMahasiswaSession)) {
                throw new RuntimeException('Anda tidak memiliki hak untuk menghapus tim ini.');
            }
            $pdo->prepare('DELETE FROM tim WHERE id_tim = ?')->execute([$idTim]);
            set_flash('success', 'Tim berhasil dihapus.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }

    redirect_to('/modules/tim/index.php');
}

// Data dropdown
$kompetisiList = $pdo->query(
    'SELECT k.id_kompetisi, k.nama_kompetisi, tk.nama_tingkat
     FROM kompetisi k
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     ORDER BY k.tanggal_mulai DESC'
)->fetchAll();

$mahasiswaList = $pdo->query(
    "SELECT id_mahasiswa, NIM, nama_lengkap, angkatan
     FROM mahasiswa
     WHERE status_mahasiswa = 'Aktif'
     ORDER BY angkatan DESC, nama_lengkap ASC"
)->fetchAll();

// Query daftar tim
$filterKomp = (int)($_GET['kompetisi'] ?? 0);
$where = [];
$params = [];

if ($activeRole === 'Mahasiswa' && $idMahasiswaSession !== null) {
    $where[] = '(t.id_ketua = :id_m1 OR EXISTS (SELECT 1 FROM tim_mahasiswa tm2 WHERE tm2.id_tim = t.id_tim AND tm2.id_mahasiswa = :id_m2))';
    $params[':id_m1'] = $idMahasiswaSession;
    $params[':id_m2'] = $idMahasiswaSession;
}
if ($filterKomp > 0) {
    $where[] = 't.id_kompetisi = :id_komp';
    $params[':id_komp'] = $filterKomp;
}

$sqlTim = "SELECT
               t.id_tim,
               t.id_kompetisi,
               t.id_ketua,
               t.nama_tim,
               t.tanggal_dibentuk,
               t.keterangan,
               k.nama_kompetisi,
               tk.nama_tingkat,
               mk.NIM AS nim_ketua,
               mk.nama_lengkap AS nama_ketua
           FROM tim t
           INNER JOIN kompetisi k ON t.id_kompetisi = k.id_kompetisi
           INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
           INNER JOIN mahasiswa mk ON t.id_ketua = mk.id_mahasiswa";

if (!empty($where)) {
    $sqlTim .= ' WHERE ' . implode(' AND ', $where);
}
$sqlTim .= ' ORDER BY t.tanggal_dibentuk DESC, t.id_tim DESC';

$stmtTim = $pdo->prepare($sqlTim);
$stmtTim->execute($params);
$timList = $stmtTim->fetchAll();

// Ambil anggota per tim
$anggotaByTim = [];
if (!empty($timList)) {
    $timIds = array_map(static fn(array $r): int => (int)$r['id_tim'], $timList);
    $ph = implode(',', array_fill(0, count($timIds), '?'));
    $stAng = $pdo->prepare(
        "SELECT tm.id_tim, tm.id_mahasiswa, tm.peran_anggota, m.NIM, m.nama_lengkap, m.angkatan
         FROM tim_mahasiswa tm
         INNER JOIN mahasiswa m ON tm.id_mahasiswa = m.id_mahasiswa
         WHERE tm.id_tim IN ({$ph})
         ORDER BY FIELD(tm.peran_anggota, 'Ketua') DESC, m.nama_lengkap ASC"
    );
    $stAng->execute($timIds);
    foreach ($stAng->fetchAll() as $ang) {
        $anggotaByTim[(int)$ang['id_tim']][] = $ang;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Form Bentuk Tim -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Bentuk Tim Kompetisi</h2>
        <p class="mt-1 text-sm text-slate-500">Untuk lomba beregu. Ketua tim otomatis masuk ke daftar anggota tim.</p>

        <form action="" method="POST" class="mt-4 space-y-4 text-sm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_team">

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

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Tim *</label>
                <input type="text" name="nama_tim" required placeholder="Contoh: Pilkom DevSquad"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
            </div>

            <?php if ($activeRole === 'Admin'): ?>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Ketua Tim *</label>
                    <select name="id_ketua" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                        <option value="">-- Pilih Ketua Tim --</option>
                        <?php foreach ($mahasiswaList as $m): ?>
                            <option value="<?= (int)$m['id_mahasiswa'] ?>">
                                <?= e($m['NIM'] . ' — ' . $m['nama_lengkap']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Dibentuk *</label>
                <input type="date" name="tanggal_dibentuk" required value="<?= date('Y-m-d') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan</label>
                <textarea name="keterangan" rows="2" placeholder="Catatan singkat bidang/topik tim..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none"></textarea>
            </div>

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                <i data-lucide="users" class="h-4 w-4"></i>
                Buat Tim
            </button>
        </form>
    </div>

    <!-- Daftar Tim & Anggota -->
    <div class="space-y-4 xl:col-span-2">
        <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm sm:flex-row sm:items-center">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    <?= $activeRole === 'Admin' ? 'Semua Tim Kompetisi' : 'Tim yang Anda Ikuti' ?> (<?= count($timList) ?>)
                </h2>
            </div>
            <form action="" method="GET">
                <select name="kompetisi" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-blue-900 focus:outline-none">
                    <option value="0">Semua Kompetisi</option>
                    <?php foreach ($kompetisiList as $k): ?>
                        <option value="<?= (int)$k['id_kompetisi'] ?>" <?= $filterKomp === (int)$k['id_kompetisi'] ? 'selected' : '' ?>>
                            <?= e($k['nama_kompetisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <?php if (empty($timList)): ?>
            <div class="rounded-xl border border-slate-200 bg-white p-10 text-center shadow-sm">
                <p class="text-sm font-semibold text-slate-700">Belum ada tim kompetisi.</p>
                <p class="mt-1 text-xs text-slate-500">Gunakan formulir di samping untuk membentuk tim baru.</p>
            </div>
        <?php else: ?>
            <?php foreach ($timList as $t): ?>
                <?php
                $timId = (int)$t['id_tim'];
                $members = $anggotaByTim[$timId] ?? [];
                $isManager = ($activeRole === 'Admin') || ($idMahasiswaSession !== null && (int)$t['id_ketua'] === $idMahasiswaSession);
                ?>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col justify-between gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-start">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-medium text-blue-800">
                                    <?= e($t['nama_tingkat']) ?>
                                </span>
                                <span class="text-xs text-slate-500">Dibentuk: <?= e(format_tanggal_id($t['tanggal_dibentuk'])) ?></span>
                            </div>
                            <h3 class="mt-2 text-base font-bold text-slate-900"><?= e($t['nama_tim']) ?></h3>
                            <p class="text-xs font-medium text-slate-600"><?= e($t['nama_kompetisi']) ?></p>
                            <?php if (!empty($t['keterangan'])): ?>
                                <p class="mt-1 text-xs text-slate-500"><?= e($t['keterangan']) ?></p>
                            <?php endif; ?>
                        </div>

                        <?php if ($isManager): ?>
                            <form action="" method="POST" onsubmit="return confirm('Hapus tim ini beserta daftar anggotanya?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete_team">
                                <input type="hidden" name="id_tim" value="<?= $timId ?>">
                                <button type="submit" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
                                    Hapus Tim
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <!-- Daftar Anggota -->
                    <div class="mt-4">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                            Anggota Tim (<?= count($members) ?>)
                        </p>
                        <div class="mt-2 divide-y divide-slate-100 rounded-lg border border-slate-200">
                            <?php foreach ($members as $m): ?>
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-xs">
                                    <div>
                                        <span class="font-semibold text-slate-900"><?= e($m['nama_lengkap']) ?></span>
                                        <span class="ml-1.5 font-mono text-[11px] text-slate-500"><?= e($m['NIM']) ?></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $m['peran_anggota'] === 'Ketua' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' ?>">
                                            <?= e($m['peran_anggota']) ?>
                                        </span>
                                        <?php if ($isManager && (int)$m['id_mahasiswa'] !== (int)$t['id_ketua']): ?>
                                            <form action="" method="POST" onsubmit="return confirm('Keluarkan anggota ini dari tim?');">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="action" value="remove_member">
                                                <input type="hidden" name="id_tim" value="<?= $timId ?>">
                                                <input type="hidden" name="id_mahasiswa" value="<?= (int)$m['id_mahasiswa'] ?>">
                                                <button type="submit" class="rounded px-2 py-0.5 text-[11px] font-semibold text-red-600 hover:bg-red-50">
                                                    Keluarkan
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Form Tambah Anggota -->
                    <?php if ($isManager): ?>
                        <form action="" method="POST" class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 text-xs">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="add_member">
                            <input type="hidden" name="id_tim" value="<?= $timId ?>">
                            <select name="id_mahasiswa" required class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 focus:border-blue-900 focus:outline-none">
                                <option value="">+ Tambah Anggota Mahasiswa...</option>
                                <?php foreach ($mahasiswaList as $m): ?>
                                    <option value="<?= (int)$m['id_mahasiswa'] ?>">
                                        <?= e($m['NIM'] . ' — ' . $m['nama_lengkap']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="peran_anggota" value="Anggota" placeholder="Peran (Anggota / UI/UX)"
                                   class="w-36 rounded-lg border border-slate-300 px-2.5 py-1.5 focus:border-blue-900 focus:outline-none">
                            <button type="submit" class="rounded-lg bg-blue-900 px-3 py-1.5 font-semibold text-white hover:bg-blue-800">
                                Simpan Anggota
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
