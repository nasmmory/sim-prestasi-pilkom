<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Mahasiswa']);

$page_title = 'Pendaftaran Kompetisi Saya';
$idMahasiswa = $_SESSION['id_mahasiswa'] ?? null;
$preselectKompetisi = (int)($_GET['id_kompetisi'] ?? 0);

if ($idMahasiswa === null) {
    require_once __DIR__ . '/../../includes/header.php';
    require_once __DIR__ . '/../../includes/sidebar.php';
    ?>
    <div class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900">
        Akun Anda belum tertaut dengan data profil Mahasiswa. Hubungi admin program studi untuk menautkan NIM Anda.
    </div>
    <?php
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/kompetisi/pendaftaran.php');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'daftar') {
            $idKompetisi = (int)($_POST['id_kompetisi'] ?? 0);
            $catatan = trim((string)($_POST['catatan'] ?? ''));

            if ($idKompetisi <= 0) {
                throw new RuntimeException('Pilih kompetisi yang ingin diikuti.');
            }

            // Ambil id_status 'Menunggu Persetujuan'
            $stWait = $pdo->query("SELECT id_status FROM status_pendaftaran WHERE nama_status = 'Menunggu Persetujuan' LIMIT 1")->fetchColumn();
            $idStatusAwal = $stWait ? (int)$stWait : 1;

            // Cek apakah sudah pernah terdaftar
            $cek = $pdo->prepare('SELECT id_kompetisi_mahasiswa, id_status FROM kompetisi_mahasiswa WHERE id_kompetisi = ? AND id_mahasiswa = ? LIMIT 1');
            $cek->execute([$idKompetisi, $idMahasiswa]);
            $existing = $cek->fetch();

            $pdo->beginTransaction();

            if ($existing) {
                $stCancel = $pdo->query("SELECT id_status FROM status_pendaftaran WHERE nama_status = 'Dibatalkan' LIMIT 1")->fetchColumn();
                if ((int)$existing['id_status'] !== (int)$stCancel) {
                    throw new RuntimeException('Anda sudah terdaftar pada kompetisi ini.');
                }
                // Re-aktivasi pendaftaran yang sebelumnya dibatalkan (trigger mencatat riwayat otomatis)
                $pdo->prepare('UPDATE kompetisi_mahasiswa SET id_status = ?, tanggal_daftar = NOW() WHERE id_kompetisi_mahasiswa = ?')
                    ->execute([$idStatusAwal, (int)$existing['id_kompetisi_mahasiswa']]);
                if ($catatan !== '') {
                    $pdo->prepare('INSERT INTO riwayat_status_pendaftaran (id_kompetisi_mahasiswa, catatan_perubahan) VALUES (?, ?)')
                        ->execute([(int)$existing['id_kompetisi_mahasiswa'], 'Catatan mahasiswa: ' . $catatan]);
                }
            } else {
                $ins = $pdo->prepare('INSERT INTO kompetisi_mahasiswa (id_kompetisi, id_mahasiswa, id_status) VALUES (?, ?, ?)');
                $ins->execute([$idKompetisi, $idMahasiswa, $idStatusAwal]);
                $idKm = (int)$pdo->lastInsertId();

                $note = 'Pendaftaran dikirim oleh mahasiswa.' . ($catatan !== '' ? ' Catatan: ' . $catatan : '');
                $pdo->prepare('INSERT INTO riwayat_status_pendaftaran (id_kompetisi_mahasiswa, catatan_perubahan) VALUES (?, ?)')
                    ->execute([$idKm, $note]);
            }

            $pdo->commit();
            set_flash('success', 'Pendaftaran kompetisi berhasil dikirim dan menunggu peninjauan koordinator/admin.');
            redirect_to('/modules/kompetisi/pendaftaran.php');
        }

        if ($action === 'batalkan') {
            $idKm = (int)($_POST['id_kompetisi_mahasiswa'] ?? 0);
            $stCancel = $pdo->query("SELECT id_status FROM status_pendaftaran WHERE nama_status = 'Dibatalkan' LIMIT 1")->fetchColumn();
            if (!$stCancel || $idKm <= 0) {
                throw new RuntimeException('Status pembatalan tidak ditemukan.');
            }

            // Update milik mahasiswa sendiri (Trigger trg_after_update_status_pendaftaran mencatat ke Riwayat_Status_Pendaftaran)
            $upd = $pdo->prepare(
                "UPDATE kompetisi_mahasiswa km
                 INNER JOIN status_pendaftaran sp ON km.id_status = sp.id_status
                 SET km.id_status = ?
                 WHERE km.id_kompetisi_mahasiswa = ? AND km.id_mahasiswa = ?
                   AND sp.nama_status IN ('Menunggu Persetujuan', 'Terdaftar')"
            );
            $upd->execute([(int)$stCancel, $idKm, $idMahasiswa]);

            if ($upd->rowCount() > 0) {
                set_flash('success', 'Pendaftaran kompetisi berhasil dibatalkan.');
            } else {
                set_flash('error', 'Pendaftaran tidak dapat dibatalkan pada status saat ini.');
            }
            redirect_to('/modules/kompetisi/pendaftaran.php');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
        redirect_to('/modules/kompetisi/pendaftaran.php');
    }
}

// Daftar kompetisi untuk pilihan daftar (kecualikan yang aktif terdaftar)
$kompetisiOptions = $pdo->prepare(
    "SELECT k.id_kompetisi, k.nama_kompetisi, tk.nama_tingkat, k.tanggal_mulai, k.tanggal_selesai
     FROM kompetisi k
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     WHERE NOT EXISTS (
         SELECT 1 FROM kompetisi_mahasiswa km
         INNER JOIN status_pendaftaran sp ON km.id_status = sp.id_status
         WHERE km.id_kompetisi = k.id_kompetisi
           AND km.id_mahasiswa = ?
           AND sp.nama_status <> 'Dibatalkan'
     )
     ORDER BY k.tanggal_mulai DESC"
);
$kompetisiOptions->execute([$idMahasiswa]);
$availableKompetisi = $kompetisiOptions->fetchAll();

// Daftar pendaftaran milik mahasiswa
$stmtList = $pdo->prepare(
    "SELECT
        km.id_kompetisi_mahasiswa,
        km.id_kompetisi,
        km.tanggal_daftar,
        k.nama_kompetisi,
        k.tanggal_mulai,
        k.tanggal_selesai,
        tk.nama_tingkat,
        py.nama_penyelenggara,
        sp.nama_status,
        t.nama_tim
     FROM kompetisi_mahasiswa km
     INNER JOIN kompetisi k ON km.id_kompetisi = k.id_kompetisi
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     INNER JOIN penyelenggara py ON k.id_penyelenggara = py.id_penyelenggara
     INNER JOIN status_pendaftaran sp ON km.id_status = sp.id_status
     LEFT JOIN tim_mahasiswa tm ON tm.id_mahasiswa = km.id_mahasiswa
     LEFT JOIN tim t ON t.id_tim = tm.id_tim AND t.id_kompetisi = km.id_kompetisi
     WHERE km.id_mahasiswa = ?
     ORDER BY km.tanggal_daftar DESC"
);
$stmtList->execute([$idMahasiswa]);
$pendaftaranList = $stmtList->fetchAll();

// Ambil riwayat per pendaftaran
$riwayatByKm = [];
if (!empty($pendaftaranList)) {
    $kmIds = array_map(static fn(array $r): int => (int)$r['id_kompetisi_mahasiswa'], $pendaftaranList);
    $ph = implode(',', array_fill(0, count($kmIds), '?'));
    $stRw = $pdo->prepare(
        "SELECT id_kompetisi_mahasiswa, waktu_perubahan, catatan_perubahan
         FROM riwayat_status_pendaftaran
         WHERE id_kompetisi_mahasiswa IN ({$ph})
         ORDER BY waktu_perubahan DESC, id_riwayat DESC"
    );
    $stRw->execute($kmIds);
    foreach ($stRw->fetchAll() as $rw) {
        $riwayatByKm[(int)$rw['id_kompetisi_mahasiswa']][] = $rw;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Form Daftar Kompetisi -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Daftar Kompetisi Baru</h2>
        <p class="mt-1 text-sm text-slate-500">Pilih kompetisi yang ingin diikuti, lalu lengkapi tim jika beregu.</p>

        <?php if (empty($availableKompetisi)): ?>
            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                Anda sudah mendaftar pada seluruh kompetisi yang tersedia saat ini.
            </div>
        <?php else: ?>
            <form action="" method="POST" class="mt-4 space-y-4 text-sm">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="daftar">

                <div>
                    <label for="id_kompetisi" class="mb-1.5 block text-xs font-semibold text-slate-700">Pilih Kompetisi *</label>
                    <select id="id_kompetisi" name="id_kompetisi" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-blue-900 focus:outline-none">
                        <option value="">-- Pilih Kompetisi --</option>
                        <?php foreach ($availableKompetisi as $ak): ?>
                            <option value="<?= (int)$ak['id_kompetisi'] ?>" <?= $preselectKompetisi === (int)$ak['id_kompetisi'] ? 'selected' : '' ?>>
                                <?= e($ak['nama_kompetisi']) ?> (<?= e($ak['nama_tingkat']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="catatan" class="mb-1.5 block text-xs font-semibold text-slate-700">Catatan Tambahan (Opsional)</label>
                    <textarea id="catatan" name="catatan" rows="3" placeholder="Misal: Rencana ikut kategori Web App bersama tim..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-900 focus:outline-none"></textarea>
                </div>

                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    <i data-lucide="send" class="h-4 w-4"></i>
                    Kirim Pendaftaran
                </button>
            </form>
        <?php endif; ?>

        <div class="mt-5 border-t border-slate-100 pt-4">
            <p class="text-xs text-slate-500">Ikut kompetisi beregu?</p>
            <a href="<?= e(BASE_URL) ?>/modules/tim/index.php"
               class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-blue-900 hover:underline">
                <i data-lucide="users" class="h-3.5 w-3.5"></i>
                Kelola Tim &amp; Anggota Kompetisi
            </a>
        </div>
    </div>

    <!-- Daftar Pendaftaran Mahasiswa -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Pendaftaran Kompetisi Anda (<?= count($pendaftaranList) ?>)</h2>
        </div>

        <?php if (empty($pendaftaranList)): ?>
            <div class="p-10 text-center">
                <p class="text-sm font-medium text-slate-700">Belum ada pendaftaran kompetisi.</p>
                <p class="mt-1 text-xs text-slate-500">Silakan pilih kompetisi pada formulir di samping atau lewat Katalog Kompetisi.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-100 p-5">
                <?php foreach ($pendaftaranList as $p): ?>
                    <?php
                    $kmId = (int)$p['id_kompetisi_mahasiswa'];
                    $rws = $riwayatByKm[$kmId] ?? [];
                    $canCancel = in_array($p['nama_status'], ['Menunggu Persetujuan', 'Terdaftar'], true);
                    ?>
                    <div class="py-4 first:pt-0 last:pb-0">
                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-medium text-blue-800">
                                        <?= e($p['nama_tingkat']) ?>
                                    </span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($p['nama_status']) ?>">
                                        <?= e($p['nama_status']) ?>
                                    </span>
                                    <?php if (!empty($p['nama_tim'])): ?>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-700">
                                            Tim: <?= e($p['nama_tim']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="mt-2 text-sm font-semibold text-slate-900"><?= e($p['nama_kompetisi']) ?></h3>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    <?= e($p['nama_penyelenggara']) ?> • Daftar: <?= e(format_tanggal_id($p['tanggal_daftar'], true)) ?>
                                </p>
                            </div>

                            <?php if ($canCancel): ?>
                                <form action="" method="POST" onsubmit="return confirm('Batalkan pendaftaran pada kompetisi ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="batalkan">
                                    <input type="hidden" name="id_kompetisi_mahasiswa" value="<?= $kmId ?>">
                                    <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                        Batalkan
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($rws)): ?>
                            <div class="mt-3 rounded-lg border border-slate-100 bg-slate-50 p-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Riwayat Status Pendaftaran</p>
                                <ul class="mt-2 space-y-1.5">
                                    <?php foreach ($rws as $rw): ?>
                                        <li class="flex flex-col justify-between gap-1 text-xs sm:flex-row">
                                            <span class="text-slate-700">• <?= e($rw['catatan_perubahan']) ?></span>
                                            <span class="shrink-0 font-mono text-[11px] text-slate-400"><?= e(format_tanggal_id($rw['waktu_perubahan'], true)) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
