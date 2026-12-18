<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Mahasiswa']);

$page_title = 'Ajukan Prestasi & Unggah Bukti';
$idMahasiswa = $_SESSION['id_mahasiswa'] ?? null;
$preselectHasil = (int)($_GET['id_hasil'] ?? 0);

if ($idMahasiswa === null) {
    require_once __DIR__ . '/../../includes/header.php';
    require_once __DIR__ . '/../../includes/sidebar.php';
    echo '<div class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900">Akun Anda belum tertaut dengan profil Mahasiswa.</div>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/prestasi/ajukan.php');
    }

    try {
        $idHasil = (int)($_POST['id_hasil'] ?? 0);
        $idJenisPrestasi = (int)($_POST['id_jenis_prestasi'] ?? 0);
        $namaPrestasi = trim((string)($_POST['nama_prestasi'] ?? ''));
        $tanggalPerolehan = (string)($_POST['tanggal_perolehan'] ?? '');
        $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));
        $idJenisDokumen = (int)($_POST['id_jenis_dokumen'] ?? 0);

        if ($idHasil <= 0 || $idJenisPrestasi <= 0 || $namaPrestasi === '' || $tanggalPerolehan === '' || $idJenisDokumen <= 0) {
            throw new RuntimeException('Harap lengkapi seluruh kolom wajib pengajuan prestasi.');
        }

        // Pastikan hasil kompetisi milik mahasiswa ini
        $cekHasil = $pdo->prepare('SELECT id_hasil FROM hasil_kompetisi WHERE id_hasil = ? AND id_mahasiswa = ? LIMIT 1');
        $cekHasil->execute([$idHasil, $idMahasiswa]);
        if (!$cekHasil->fetch()) {
            throw new RuntimeException('Hasil kompetisi tidak valid atau bukan milik Anda.');
        }

        // Validasi & simpan dokumen bukti ke uploads/dokumen/
        if (empty($_FILES['dokumen_bukti']) || ($_FILES['dokumen_bukti']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Dokumen bukti pendukung (PDF/JPG/PNG) wajib diunggah.');
        }

        $uploaded = handle_secure_upload($_FILES['dokumen_bukti'], 'dokumen', ['pdf', 'jpg', 'jpeg', 'png'], 5242880);

        $pdo->beginTransaction();

        $insPrest = $pdo->prepare(
            "INSERT INTO prestasi (id_mahasiswa, id_hasil, id_jenis_prestasi, nama_prestasi, tanggal_perolehan, deskripsi, status_verifikasi)
             VALUES (?, ?, ?, ?, ?, ?, 'Pending')"
        );
        $insPrest->execute([$idMahasiswa, $idHasil, $idJenisPrestasi, $namaPrestasi, $tanggalPerolehan, $deskripsi]);
        $idPrestasiBaru = (int)$pdo->lastInsertId();

        $insDok = $pdo->prepare(
            'INSERT INTO dokumen_prestasi (id_prestasi, id_jenis_dokumen, nama_file, lokasi_file)
             VALUES (?, ?, ?, ?)'
        );
        $insDok->execute([$idPrestasiBaru, $idJenisDokumen, $uploaded['nama_file'], $uploaded['lokasi_file']]);

        $pdo->commit();
        set_flash('success', 'Pengajuan prestasi dan dokumen bukti berhasil dikirim dengan status Pending.');
        redirect_to('/modules/prestasi/detail.php?id=' . $idPrestasiBaru);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
        redirect_to('/modules/prestasi/ajukan.php');
    }
}

// Hasil kompetisi milik mahasiswa yang belum diajukan jadi prestasi
$stHasil = $pdo->prepare(
    "SELECT hk.id_hasil, hk.peringkat, hk.tanggal_pengumuman, k.nama_kompetisi, tk.nama_tingkat, t.nama_tim
     FROM hasil_kompetisi hk
     INNER JOIN kompetisi k ON hk.id_kompetisi = k.id_kompetisi
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     LEFT JOIN tim t ON hk.id_tim = t.id_tim
     WHERE hk.id_mahasiswa = ?
       AND NOT EXISTS (SELECT 1 FROM prestasi p WHERE p.id_hasil = hk.id_hasil)
     ORDER BY hk.tanggal_pengumuman DESC"
);
$stHasil->execute([$idMahasiswa]);
$hasilTersedia = $stHasil->fetchAll();

$jenisPrestasiList = $pdo->query('SELECT id_jenis_prestasi, nama_jenis FROM jenis_prestasi ORDER BY id_jenis_prestasi ASC')->fetchAll();
$jenisDokumenList = $pdo->query('SELECT id_jenis_dokumen, nama_jenis FROM jenis_dokumen ORDER BY id_jenis_dokumen ASC')->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="mx-auto max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex flex-col justify-between gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Formulir Pengajuan Prestasi</h2>
            <p class="mt-0.5 text-sm text-slate-500">
                Ajukan klaim prestasi berdasarkan hasil kompetisi yang sudah dicatat, lengkap dengan dokumen bukti.
            </p>
        </div>
        <a href="<?= e(BASE_URL) ?>/modules/prestasi/hasil.php"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            Catat Hasil Baru
        </a>
    </div>

    <?php if (empty($hasilTersedia)): ?>
        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-6 text-center">
            <p class="text-sm font-semibold text-slate-800">Belum ada hasil kompetisi yang siap diajukan.</p>
            <p class="mt-1 text-xs text-slate-500">
                Silakan catat hasil kompetisi terlebih dahulu di menu Hasil Kompetisi sebelum mengajukan prestasi.
            </p>
            <a href="<?= e(BASE_URL) ?>/modules/prestasi/hasil.php"
               class="mt-4 inline-flex items-center gap-2 rounded-lg bg-blue-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                Ke Halaman Hasil Kompetisi
            </a>
        </div>
    <?php else: ?>
        <form action="" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4 text-sm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Hasil Kompetisi Terkait *</label>
                <select name="id_hasil" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none">
                    <option value="">-- Pilih Hasil Kompetisi --</option>
                    <?php foreach ($hasilTersedia as $h): ?>
                        <option value="<?= (int)$h['id_hasil'] ?>" <?= $preselectHasil === (int)$h['id_hasil'] ? 'selected' : '' ?>>
                            <?= e($h['nama_kompetisi'] . ' — ' . $h['peringkat'] . ($h['nama_tim'] ? ' (Tim ' . $h['nama_tim'] . ')' : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Jenis Prestasi *</label>
                    <select name="id_jenis_prestasi" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none">
                        <option value="">-- Pilih Jenis Prestasi --</option>
                        <?php foreach ($jenisPrestasiList as $jp): ?>
                            <option value="<?= (int)$jp['id_jenis_prestasi'] ?>"><?= e($jp['nama_jenis']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Perolehan *</label>
                    <input type="date" name="tanggal_perolehan" required value="<?= date('Y-m-d') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Judul / Nama Prestasi *</label>
                <input type="text" name="nama_prestasi" required placeholder="Contoh: Juara 1 Nasional LIDM Inovasi Teknologi Digital"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Deskripsi Singkat Prestasi</label>
                <textarea name="deskripsi" rows="3" placeholder="Jelaskan peran Anda atau karya yang mengantarkan prestasi..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none"></textarea>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Unggah Dokumen Bukti Pendukung</p>
                <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Jenis Dokumen *</label>
                        <select name="id_jenis_dokumen" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                            <option value="">-- Pilih Jenis Dokumen --</option>
                            <?php foreach ($jenisDokumenList as $jd): ?>
                                <option value="<?= (int)$jd['id_jenis_dokumen'] ?>"><?= e($jd['nama_jenis']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">File Bukti (PDF / JPG / PNG, maks. 5 MB) *</label>
                        <input type="file" name="dokumen_bukti" required accept=".pdf,.jpg,.jpeg,.png"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-blue-900 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-800">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="<?= e(BASE_URL) ?>/modules/prestasi/index.php"
                   class="rounded-lg border border-slate-300 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    <i data-lucide="upload-cloud" class="h-4 w-4"></i>
                    Kirim Pengajuan Prestasi
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
