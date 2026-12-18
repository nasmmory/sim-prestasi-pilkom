<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Mahasiswa', 'Dosen Koordinator', 'Admin']);

$page_title = 'Galeri & Arsip Dokumentasi';
$activeRole = $_SESSION['active_role'];
$idMahasiswaSession = $_SESSION['id_mahasiswa'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/prestasi/dokumentasi.php');
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'upload') {
            $idKompetisi = (int)($_POST['id_kompetisi'] ?? 0);
            $idPrestasi = (int)($_POST['id_prestasi'] ?? 0);
            $jenisMedia = trim((string)($_POST['jenis_media'] ?? 'Foto'));
            $tautanEksternal = trim((string)($_POST['tautan_media'] ?? ''));

            if ($idKompetisi <= 0 && $idPrestasi <= 0) {
                throw new RuntimeException('Pilih minimal Kompetisi atau Prestasi terkait.');
            }

            $idKompNull = $idKompetisi > 0 ? $idKompetisi : null;
            $idPrestNull = $idPrestasi > 0 ? $idPrestasi : null;

            $hasFile = !empty($_FILES['media_file']) && ($_FILES['media_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

            if ($hasFile) {
                $uploaded = handle_secure_upload($_FILES['media_file'], 'media', ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'pdf'], 10485760);
                $namaFile = $uploaded['nama_file'];
                $tautanFinal = $uploaded['lokasi_file'];
            } elseif ($tautanEksternal !== '') {
                if (!filter_var($tautanEksternal, FILTER_VALIDATE_URL)) {
                    throw new RuntimeException('Tautan media eksternal harus berupa URL yang valid (https://...).');
                }
                $namaFile = trim((string)($_POST['judul_media'] ?? 'Tautan Dokumentasi')) ?: 'Tautan Dokumentasi';
                $tautanFinal = $tautanEksternal;
            } else {
                throw new RuntimeException('Unggah berkas dokumentasi atau masukkan tautan URL dokumentasi.');
            }

            $pdo->prepare(
                'INSERT INTO media_dokumentasi (id_kompetisi, id_prestasi, nama_file, jenis_media, tautan_media)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$idKompNull, $idPrestNull, $namaFile, $jenisMedia, $tautanFinal]);

            set_flash('success', 'Dokumentasi berhasil diarsipkan ke galeri.');
        } elseif ($action === 'delete') {
            $idMedia = (int)($_POST['id_media'] ?? 0);
            if ($idMedia > 0 && in_array($activeRole, ['Admin', 'Dosen Koordinator'], true)) {
                $pdo->prepare('DELETE FROM media_dokumentasi WHERE id_media = ?')->execute([$idMedia]);
                set_flash('success', 'Item dokumentasi berhasil dihapus.');
            }
        }
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }

    redirect_to('/modules/prestasi/dokumentasi.php');
}

$filterKomp = (int)($_GET['kompetisi'] ?? 0);
$filterJenis = trim((string)($_GET['jenis'] ?? ''));

$kompetisiList = $pdo->query('SELECT id_kompetisi, nama_kompetisi FROM kompetisi ORDER BY tanggal_mulai DESC')->fetchAll();

if ($activeRole === 'Mahasiswa' && $idMahasiswaSession !== null) {
    $stPrest = $pdo->prepare('SELECT id_prestasi, nama_prestasi FROM prestasi WHERE id_mahasiswa = ? ORDER BY tanggal_perolehan DESC');
    $stPrest->execute([$idMahasiswaSession]);
    $prestasiOptions = $stPrest->fetchAll();
} else {
    $prestasiOptions = $pdo->query('SELECT id_prestasi, nama_prestasi FROM prestasi ORDER BY tanggal_perolehan DESC')->fetchAll();
}

$where = [];
$params = [];
if ($filterKomp > 0) {
    $where[] = 'md.id_kompetisi = ?';
    $params[] = $filterKomp;
}
if ($filterJenis !== '') {
    $where[] = 'md.jenis_media = ?';
    $params[] = $filterJenis;
}

$sqlMedia = "SELECT
                md.id_media,
                md.nama_file,
                md.jenis_media,
                md.tautan_media,
                md.tanggal_unggah,
                k.nama_kompetisi,
                p.nama_prestasi
             FROM media_dokumentasi md
             LEFT JOIN kompetisi k ON md.id_kompetisi = k.id_kompetisi
             LEFT JOIN prestasi p ON md.id_prestasi = p.id_prestasi";
if (!empty($where)) {
    $sqlMedia .= ' WHERE ' . implode(' AND ', $where);
}
$sqlMedia .= ' ORDER BY md.tanggal_unggah DESC, md.id_media DESC';

$stMedia = $pdo->prepare($sqlMedia);
$stMedia->execute($params);
$mediaList = $stMedia->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Form Arsip Media -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Arsipkan Dokumentasi</h2>
        <p class="mt-1 text-sm text-slate-500">Unggah foto/video kegiatan atau tautkan URL liputan/repositori.</p>

        <form action="" method="POST" enctype="multipart/form-data" class="mt-4 space-y-3.5 text-sm">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="upload">

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Kompetisi Terkait</label>
                <select name="id_kompetisi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                    <option value="0">-- Pilih Kompetisi --</option>
                    <?php foreach ($kompetisiList as $k): ?>
                        <option value="<?= (int)$k['id_kompetisi'] ?>"><?= e($k['nama_kompetisi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Prestasi Terkait (Opsional)</label>
                <select name="id_prestasi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                    <option value="0">-- Tidak Tertaut Prestasi Tertentu --</option>
                    <?php foreach ($prestasiOptions as $po): ?>
                        <option value="<?= (int)$po['id_prestasi'] ?>"><?= e($po['nama_prestasi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Jenis Media *</label>
                <select name="jenis_media" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                    <option value="Foto">Foto</option>
                    <option value="Video">Video</option>
                    <option value="Tautan">Tautan</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Unggah File (JPG/PNG/WEBP/MP4/PDF, maks. 10 MB)</label>
                <input type="file" name="media_file" accept=".jpg,.jpeg,.png,.webp,.mp4,.pdf"
                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-blue-900 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white">
            </div>

            <div class="border-t border-slate-100 pt-3">
                <p class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Atau Tautan URL Eksternal</p>
                <input type="text" name="judul_media" placeholder="Nama/Judul tautan (misal: Liputan Berita UPI)"
                       class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
                <input type="url" name="tautan_media" placeholder="https://youtu.be/... atau https://github.com/..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-900 focus:outline-none">
            </div>

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                <i data-lucide="image-plus" class="h-4 w-4"></i>
                Simpan ke Galeri
            </button>
        </form>
    </div>

    <!-- Galeri Card Grid -->
    <div class="space-y-4 xl:col-span-2">
        <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm sm:flex-row sm:items-center">
            <h2 class="text-base font-semibold text-slate-900">Galeri Dokumentasi (<?= count($mediaList) ?>)</h2>
            <form action="" method="GET" class="flex flex-wrap gap-2 text-xs">
                <select name="kompetisi" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2.5 py-1.5 focus:border-blue-900 focus:outline-none">
                    <option value="0">Semua Kompetisi</option>
                    <?php foreach ($kompetisiList as $k): ?>
                        <option value="<?= (int)$k['id_kompetisi'] ?>" <?= $filterKomp === (int)$k['id_kompetisi'] ? 'selected' : '' ?>>
                            <?= e($k['nama_kompetisi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="jenis" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2.5 py-1.5 focus:border-blue-900 focus:outline-none">
                    <option value="">Semua Jenis</option>
                    <option value="Foto" <?= $filterJenis === 'Foto' ? 'selected' : '' ?>>Foto</option>
                    <option value="Video" <?= $filterJenis === 'Video' ? 'selected' : '' ?>>Video</option>
                    <option value="Tautan" <?= $filterJenis === 'Tautan' ? 'selected' : '' ?>>Tautan</option>
                </select>
            </form>
        </div>

        <?php if (empty($mediaList)): ?>
            <div class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500 shadow-sm">
                Belum ada media dokumentasi yang diarsipkan.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($mediaList as $m): ?>
                    <?php
                    $tautan = (string)($m['tautan_media'] ?? '');
                    $isExternal = (bool)preg_match('#^https?://#i', $tautan);
                    $localFullPath = !$isExternal && $tautan !== '' ? dirname(__DIR__, 2) . '/' . ltrim($tautan, '/') : '';
                    $localExists = $localFullPath !== '' && is_file($localFullPath);
                    $ext = strtolower(pathinfo($tautan, PATHINFO_EXTENSION));
                    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
                    $href = $isExternal ? $tautan : (BASE_URL . '/' . ltrim($tautan, '/'));
                    ?>
                    <article class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="relative flex h-40 items-center justify-center bg-slate-100">
                            <?php if ($isImage && $localExists): ?>
                                <img src="<?= e($href) ?>" alt="<?= e($m['nama_file']) ?>" class="h-full w-full object-cover">
                            <?php else: ?>
                                <div class="flex flex-col items-center gap-1.5 text-slate-400">
                                    <i data-lucide="<?= $m['jenis_media'] === 'Video' ? 'video' : ($m['jenis_media'] === 'Tautan' ? 'link' : 'image') ?>" class="h-8 w-8"></i>
                                    <span class="text-[11px] font-medium"><?= e($m['jenis_media']) ?></span>
                                </div>
                            <?php endif; ?>
                            <span class="absolute left-2.5 top-2.5 rounded-full bg-blue-950/85 px-2.5 py-0.5 text-[10px] font-semibold text-white">
                                <?= e($m['jenis_media']) ?>
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-4">
                            <div>
                                <p class="truncate text-xs font-semibold text-slate-900" title="<?= e($m['nama_file']) ?>">
                                    <?= e($m['nama_file']) ?>
                                </p>
                                <p class="mt-1 line-clamp-1 text-[11px] text-slate-600">
                                    <?= e($m['nama_kompetisi'] ?: ($m['nama_prestasi'] ?: 'Dokumentasi Kegiatan')) ?>
                                </p>
                                <p class="mt-1 font-mono text-[10px] text-slate-400">
                                    <?= e(format_tanggal_id($m['tanggal_unggah'])) ?>
                                </p>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                                <?php if ($isExternal || $localExists): ?>
                                    <a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1 text-xs font-semibold text-blue-900 hover:underline">
                                        <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                                        Buka Media
                                    </a>
                                <?php else: ?>
                                    <span class="text-[11px] text-slate-400">Arsip referensi (demo)</span>
                                <?php endif; ?>

                                <?php if (in_array($activeRole, ['Admin', 'Dosen Koordinator'], true)): ?>
                                    <form action="" method="POST" onsubmit="return confirm('Hapus media dokumentasi ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_media" value="<?= (int)$m['id_media'] ?>">
                                        <button type="submit" class="text-[11px] font-semibold text-red-600 hover:underline">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
