<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin', 'Mahasiswa', 'Dosen Koordinator', 'Verifikator', 'Pimpinan Prodi']);

$page_title = 'Detail Prestasi & Bukti';
$activeRole = $_SESSION['active_role'];
$idMahasiswaSession = $_SESSION['id_mahasiswa'] ?? null;
$idPrestasi = (int)($_GET['id'] ?? 0);

if ($idPrestasi <= 0) {
    set_flash('error', 'ID prestasi tidak valid.');
    redirect_to('/modules/prestasi/index.php');
}

// Ambil detail prestasi dengan JOIN standar
$stmt = $pdo->prepare(
    'SELECT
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
        p.deskripsi
     FROM prestasi p
     INNER JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
     INNER JOIN program_studi ps ON m.id_prodi = ps.id_prodi
     INNER JOIN hasil_kompetisi hk ON p.id_hasil = hk.id_hasil
     INNER JOIN kompetisi k ON hk.id_kompetisi = k.id_kompetisi
     INNER JOIN periode_akademik pa ON k.id_periode = pa.id_periode
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     INNER JOIN penyelenggara py ON k.id_penyelenggara = py.id_penyelenggara
     INNER JOIN jenis_prestasi jp ON p.id_jenis_prestasi = jp.id_jenis_prestasi
     LEFT JOIN tim t ON hk.id_tim = t.id_tim
     WHERE p.id_prestasi = ?
     LIMIT 1'
);
$stmt->execute([$idPrestasi]);
$prestasi = $stmt->fetch();

if (!$prestasi) {
    set_flash('error', 'Data prestasi tidak ditemukan.');
    redirect_to('/modules/prestasi/index.php');
}

$isOwnerStudent = ($activeRole === 'Mahasiswa' && $idMahasiswaSession !== null && (int)$prestasi['id_mahasiswa'] === $idMahasiswaSession);

// Proses upload dokumen tambahan / revisi oleh mahasiswa pemilik
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwnerStudent) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/prestasi/detail.php?id=' . $idPrestasi);
    }

    try {
        $idJenisDokumen = (int)($_POST['id_jenis_dokumen'] ?? 0);
        if ($idJenisDokumen <= 0) {
            throw new RuntimeException('Pilih jenis dokumen.');
        }

        $uploaded = handle_secure_upload($_FILES['dokumen_tambahan'] ?? [], 'dokumen', ['pdf', 'jpg', 'jpeg', 'png'], 5242880);

        $pdo->beginTransaction();
        $pdo->prepare(
            'INSERT INTO dokumen_prestasi (id_prestasi, id_jenis_dokumen, nama_file, lokasi_file)
             VALUES (?, ?, ?, ?)'
        )->execute([$idPrestasi, $idJenisDokumen, $uploaded['nama_file'], $uploaded['lokasi_file']]);

        if ($prestasi['status_verifikasi'] === 'Perlu Revisi') {
            $pdo->prepare("UPDATE prestasi SET status_verifikasi = 'Pending' WHERE id_prestasi = ?")
                ->execute([$idPrestasi]);
        }
        $pdo->commit();

        set_flash('success', 'Dokumen revisi/tambahan berhasil diunggah.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', $e->getMessage());
    }

    redirect_to('/modules/prestasi/detail.php?id=' . $idPrestasi);
}

// Ambil Dokumen_Prestasi
$stDok = $pdo->prepare(
    'SELECT dp.*, jd.nama_jenis
     FROM dokumen_prestasi dp
     INNER JOIN jenis_dokumen jd ON dp.id_jenis_dokumen = jd.id_jenis_dokumen
     WHERE dp.id_prestasi = ?
     ORDER BY dp.tanggal_unggah DESC'
);
$stDok->execute([$idPrestasi]);
$dokumenList = $stDok->fetchAll();

// Ambil Riwayat Verifikasi_Prestasi
$stVer = $pdo->prepare(
    'SELECT vp.*, sv.nama_status, COALESCE(d.nama_lengkap, p.username) AS nama_verifikator, d.NIP
     FROM verifikasi_prestasi vp
     INNER JOIN status_verifikasi sv ON vp.id_status_verif = sv.id_status_verif
     INNER JOIN pengguna p ON vp.id_pengguna_verifikator = p.id_pengguna
     LEFT JOIN dosen d ON d.id_pengguna = p.id_pengguna
     WHERE vp.id_prestasi = ?
     ORDER BY vp.tanggal_verifikasi DESC, vp.id_verifikasi DESC'
);
$stVer->execute([$idPrestasi]);
$verifikasiList = $stVer->fetchAll();

// Ambil Media_Dokumentasi terkait
$stMed = $pdo->prepare(
    'SELECT * FROM media_dokumentasi WHERE id_prestasi = ? ORDER BY tanggal_unggah DESC'
);
$stMed->execute([$idPrestasi]);
$mediaList = $stMed->fetchAll();

$jenisDokumenList = $isOwnerStudent
    ? $pdo->query('SELECT id_jenis_dokumen, nama_jenis FROM jenis_dokumen ORDER BY id_jenis_dokumen ASC')->fetchAll()
    : [];

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<div class="mb-4 flex items-center justify-between">
    <a href="<?= e(BASE_URL) ?>/modules/prestasi/index.php"
       class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-blue-900">
        <i data-lucide="arrow-left" class="h-4 w-4"></i>
        Kembali ke Daftar Prestasi
    </a>
    <?php if (in_array($activeRole, ['Verifikator', 'Admin'], true)): ?>
        <a href="<?= e(BASE_URL) ?>/modules/verifikasi/index.php"
           class="inline-flex items-center gap-1.5 rounded-lg bg-blue-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">
            <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
            Proses di Halaman Verifikasi
        </a>
    <?php endif; ?>
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Informasi Utama & Dokumen Bukti -->
    <div class="space-y-6 xl:col-span-2">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-mono text-[11px] font-medium text-blue-800">
                    <?= e($prestasi['nama_tingkat']) ?>
                </span>
                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($prestasi['status_verifikasi']) ?>">
                    <?= e($prestasi['status_verifikasi']) ?>
                </span>
                <span class="text-xs text-slate-500">
                    <?= e($prestasi['tahun_akademik'] . ' ' . $prestasi['semester']) ?>
                </span>
            </div>

            <h2 class="mt-3 text-lg font-bold text-slate-900"><?= e($prestasi['nama_prestasi']) ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= e($prestasi['nama_kompetisi']) ?> — <span class="font-semibold"><?= e($prestasi['peringkat']) ?></span></p>

            <div class="mt-4 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs sm:grid-cols-2">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</p>
                    <p class="mt-0.5 font-semibold text-slate-900"><?= e($prestasi['nama_mahasiswa']) ?> (<?= e($prestasi['NIM']) ?>)</p>
                    <p class="text-slate-500"><?= e($prestasi['nama_prodi']) ?> • Angkatan <?= (int)$prestasi['angkatan'] ?></p>
                </div>
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Penyelenggara &amp; Jenis</p>
                    <p class="mt-0.5 font-semibold text-slate-900"><?= e($prestasi['nama_penyelenggara']) ?></p>
                    <p class="text-slate-500"><?= e($prestasi['jenis_prestasi']) ?> • <?= e(format_tanggal_id($prestasi['tanggal_perolehan'])) ?></p>
                </div>
            </div>

            <?php if (!empty($prestasi['nama_tim'])): ?>
                <p class="mt-3 text-xs text-slate-600">
                    Tim Terkait: <span class="font-semibold text-slate-800"><?= e($prestasi['nama_tim']) ?></span>
                </p>
            <?php endif; ?>

            <div class="mt-4">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Deskripsi</p>
                <p class="mt-1 text-sm leading-relaxed text-slate-700"><?= e($prestasi['deskripsi'] ?: '-') ?></p>
            </div>
        </div>

        <!-- Dokumen Bukti -->
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Dokumen Bukti Prestasi (<?= count($dokumenList) ?>)</h3>
            <p class="mt-0.5 text-xs text-slate-500">Klik Pratinjau untuk melihat berkas sertifikat/piagam pada modal preview.</p>

            <?php if (empty($dokumenList)): ?>
                <p class="mt-4 text-xs text-slate-500">Belum ada dokumen bukti yang diunggah.</p>
            <?php else: ?>
                <div class="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-200">
                    <?php foreach ($dokumenList as $dok): ?>
                        <?php
                        $relPath = ltrim((string)$dok['lokasi_file'], '/');
                        $fullPath = dirname(__DIR__, 2) . '/' . $relPath;
                        $fileExists = is_file($fullPath);
                        $ext = strtolower(pathinfo($relPath, PATHINFO_EXTENSION));
                        $fileUrl = BASE_URL . '/' . $relPath;
                        ?>
                        <div class="flex flex-col justify-between gap-3 px-4 py-3 text-xs sm:flex-row sm:items-center">
                            <div>
                                <p class="font-semibold text-slate-900"><?= e($dok['nama_file']) ?></p>
                                <p class="text-[11px] text-slate-500">
                                    <?= e($dok['nama_jenis']) ?> • Diunggah <?= e(format_tanggal_id($dok['tanggal_unggah'], true)) ?>
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        data-name="<?= e($dok['nama_file']) ?>"
                                        data-url="<?= e($fileUrl) ?>"
                                        data-ext="<?= e($ext) ?>"
                                        data-exists="<?= $fileExists ? '1' : '0' ?>"
                                        onclick="openDocPreview(this)"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-900 px-3 py-1.5 font-semibold text-white hover:bg-blue-800">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    Pratinjau
                                </button>
                                <?php if ($fileExists): ?>
                                    <a href="<?= e($fileUrl) ?>" download
                                       class="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">
                                        Unduh
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($isOwnerStudent && in_array($prestasi['status_verifikasi'], ['Pending', 'Perlu Revisi'], true)): ?>
                <form action="" method="POST" enctype="multipart/form-data" class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <p class="font-semibold text-slate-800">Unggah Dokumen Tambahan / Perbaikan</p>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <select name="id_jenis_dokumen" required class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                            <option value="">-- Jenis Dokumen --</option>
                            <?php foreach ($jenisDokumenList as $jd): ?>
                                <option value="<?= (int)$jd['id_jenis_dokumen'] ?>"><?= e($jd['nama_jenis']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="file" name="dokumen_tambahan" required accept=".pdf,.jpg,.jpeg,.png"
                               class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 sm:col-span-2">
                    </div>
                    <button type="submit" class="mt-3 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">
                        Unggah Dokumen
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Riwayat Verifikasi & Media -->
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Riwayat &amp; Catatan Verifikator</h3>

            <?php if (empty($verifikasiList)): ?>
                <p class="mt-4 text-xs text-slate-500">Belum ada pemeriksaan oleh verifikator.</p>
            <?php else: ?>
                <ol class="relative mt-4 space-y-4 border-l-2 border-blue-200 pl-4 text-xs">
                    <?php foreach ($verifikasiList as $ver): ?>
                        <li class="relative">
                            <span class="absolute -left-[21px] top-1 h-2.5 w-2.5 rounded-full bg-blue-900"></span>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold <?= status_badge_class($ver['nama_status']) ?>">
                                    <?= e($ver['nama_status']) ?>
                                </span>
                                <span class="font-mono text-[10px] text-slate-400">
                                    <?= e(format_tanggal_id($ver['tanggal_verifikasi'], true)) ?>
                                </span>
                            </div>
                            <p class="mt-1.5 font-semibold text-slate-800"><?= e($ver['nama_verifikator']) ?></p>
                            <p class="mt-0.5 text-slate-600"><?= e($ver['catatan_verifikator'] ?: 'Tidak ada catatan tambahan.') ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Media Dokumentasi Terkait</h3>
            <?php if (empty($mediaList)): ?>
                <p class="mt-3 text-xs text-slate-500">Belum ada media dokumentasi tertaut.</p>
            <?php else: ?>
                <ul class="mt-3 space-y-2 text-xs">
                    <?php foreach ($mediaList as $med): ?>
                        <li class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                            <span class="truncate font-medium text-slate-800"><?= e($med['nama_file']) ?></span>
                            <span class="ml-2 shrink-0 rounded-full bg-blue-50 px-2 py-0.5 font-mono text-[10px] text-blue-800">
                                <?= e($med['jenis_media']) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Preview Dokumen -->
<div id="doc-preview-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 p-4 backdrop-blur-xs">
    <div class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 bg-blue-950 px-5 py-3.5 text-white">
            <h3 id="doc-modal-title" class="truncate text-sm font-bold">Pratinjau Dokumen</h3>
            <button type="button" onclick="closeDocPreview()" class="rounded-lg p-1 text-blue-200 hover:bg-blue-900">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <div id="doc-modal-body" class="flex-1 overflow-auto bg-slate-100 p-4"></div>
        <div class="flex justify-end border-t border-slate-200 bg-white px-5 py-3">
            <button type="button" onclick="closeDocPreview()" class="rounded-lg bg-blue-900 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function openDocPreview(btn) {
        const name = btn.getAttribute('data-name') || 'Dokumen';
        const url = btn.getAttribute('data-url') || '';
        const ext = (btn.getAttribute('data-ext') || '').toLowerCase();
        const exists = btn.getAttribute('data-exists') === '1';

        document.getElementById('doc-modal-title').textContent = name;
        const body = document.getElementById('doc-modal-body');

        if (!exists) {
            body.innerHTML = `
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-center text-xs text-amber-900">
                    <p class="font-semibold">Berkas fisik belum tersedia di server (data contoh seeder).</p>
                    <p class="mt-1 text-amber-800">Unggah dokumen nyata melalui form Pengajuan Prestasi untuk melihat pratinjau PDF atau gambar secara langsung.</p>
                </div>
            `;
        } else if (ext === 'pdf') {
            body.innerHTML = `<iframe src="${url}" class="h-[68vh] w-full rounded-lg border border-slate-200 bg-white"></iframe>`;
        } else if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
            body.innerHTML = `<img src="${url}" alt="${name}" class="mx-auto max-h-[68vh] rounded-lg object-contain shadow-xs">`;
        } else {
            body.innerHTML = `<p class="text-center text-xs text-slate-600">Pratinjau langsung tidak tersedia untuk format ini. Silakan unduh berkas.</p>`;
        }

        const modal = document.getElementById('doc-preview-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDocPreview() {
        const modal = document.getElementById('doc-preview-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.getElementById('doc-modal-body').innerHTML = '';
    }

    document.getElementById('doc-preview-modal')?.addEventListener('click', function (e) {
        if (e.target === this) closeDocPreview();
    });
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
