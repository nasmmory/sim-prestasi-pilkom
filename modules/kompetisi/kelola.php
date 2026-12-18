<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin']);

$page_title = 'Kelola Kompetisi';
$tab = (string)($_GET['tab'] ?? 'kompetisi');
$allowedTabs = ['kompetisi', 'jadwal', 'penyelenggara', 'kategori', 'persyaratan'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'kompetisi';
}

// Proses POST seluruh tab
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/kompetisi/kelola.php?tab=' . urlencode($tab));
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'save_kompetisi') {
            $idKompetisi = (int)($_POST['id_kompetisi'] ?? 0);
            $idPeriode = (int)($_POST['id_periode'] ?? 0);
            $idTingkat = (int)($_POST['id_tingkat'] ?? 0);
            $idPenyelenggara = (int)($_POST['id_penyelenggara'] ?? 0);
            $nama = trim((string)($_POST['nama_kompetisi'] ?? ''));
            $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));
            $tglMulai = (string)($_POST['tanggal_mulai'] ?? '');
            $tglSelesai = (string)($_POST['tanggal_selesai'] ?? '');
            $tautan = trim((string)($_POST['tautan_informasi'] ?? ''));
            $kategoriIds = array_map('intval', $_POST['kategori_ids'] ?? []);
            $syaratIds = array_map('intval', $_POST['persyaratan_ids'] ?? []);

            if ($nama === '' || $idPeriode <= 0 || $idTingkat <= 0 || $idPenyelenggara <= 0 || $tglMulai === '' || $tglSelesai === '') {
                throw new RuntimeException('Harap lengkapi seluruh kolom wajib kompetisi.');
            }
            if ($tglSelesai < $tglMulai) {
                throw new RuntimeException('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
            }

            $pdo->beginTransaction();

            if ($idKompetisi > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE kompetisi
                     SET id_periode = ?, id_tingkat = ?, id_penyelenggara = ?, nama_kompetisi = ?,
                         deskripsi = ?, tanggal_mulai = ?, tanggal_selesai = ?, tautan_informasi = ?
                     WHERE id_kompetisi = ?'
                );
                $stmt->execute([$idPeriode, $idTingkat, $idPenyelenggara, $nama, $deskripsi, $tglMulai, $tglSelesai, $tautan, $idKompetisi]);

                $pdo->prepare('DELETE FROM kompetisi_kategori WHERE id_kompetisi = ?')->execute([$idKompetisi]);
                $pdo->prepare('DELETE FROM kompetisi_persyaratan WHERE id_kompetisi = ?')->execute([$idKompetisi]);
                $msg = 'Data kompetisi berhasil diperbarui.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO kompetisi (id_periode, id_tingkat, id_penyelenggara, nama_kompetisi, deskripsi, tanggal_mulai, tanggal_selesai, tautan_informasi)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$idPeriode, $idTingkat, $idPenyelenggara, $nama, $deskripsi, $tglMulai, $tglSelesai, $tautan]);
                $idKompetisi = (int)$pdo->lastInsertId();
                $msg = 'Kompetisi baru berhasil ditambahkan.';
            }

            if (!empty($kategoriIds)) {
                $stKat = $pdo->prepare('INSERT INTO kompetisi_kategori (id_kompetisi, id_kategori) VALUES (?, ?)');
                foreach (array_unique($kategoriIds) as $katId) {
                    if ($katId > 0) {
                        $stKat->execute([$idKompetisi, $katId]);
                    }
                }
            }

            if (!empty($syaratIds)) {
                $stSyr = $pdo->prepare('INSERT INTO kompetisi_persyaratan (id_kompetisi, id_persyaratan) VALUES (?, ?)');
                foreach (array_unique($syaratIds) as $syrId) {
                    if ($syrId > 0) {
                        $stSyr->execute([$idKompetisi, $syrId]);
                    }
                }
            }

            $pdo->commit();
            set_flash('success', $msg);
            redirect_to('/modules/kompetisi/kelola.php?tab=kompetisi');
        }

        if ($action === 'delete_kompetisi') {
            $id = (int)($_POST['id_kompetisi'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM kompetisi WHERE id_kompetisi = ?')->execute([$id]);
                set_flash('success', 'Kompetisi beserta relasi jadwal/pendaftaran berhasil dihapus.');
            }
            redirect_to('/modules/kompetisi/kelola.php?tab=kompetisi');
        }

        if ($action === 'save_jadwal') {
            $idKomp = (int)($_POST['id_kompetisi'] ?? 0);
            $tgl = (string)($_POST['tanggal_kegiatan'] ?? '');
            $mulai = trim((string)($_POST['waktu_mulai'] ?? '')) ?: null;
            $selesai = trim((string)($_POST['waktu_selesai'] ?? '')) ?: null;
            $ket = trim((string)($_POST['keterangan'] ?? ''));

            if ($idKomp <= 0 || $tgl === '' || $ket === '') {
                throw new RuntimeException('Kompetisi, tanggal kegiatan, dan keterangan wajib diisi.');
            }

            $pdo->prepare(
                'INSERT INTO jadwal_kompetisi (id_kompetisi, tanggal_kegiatan, waktu_mulai, waktu_selesai, keterangan)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$idKomp, $tgl, $mulai, $selesai, $ket]);

            set_flash('success', 'Agenda jadwal kompetisi berhasil ditambahkan.');
            redirect_to('/modules/kompetisi/kelola.php?tab=jadwal');
        }

        if ($action === 'delete_jadwal') {
            $id = (int)($_POST['id_jadwal'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM jadwal_kompetisi WHERE id_jadwal = ?')->execute([$id]);
                set_flash('success', 'Jadwal kegiatan berhasil dihapus.');
            }
            redirect_to('/modules/kompetisi/kelola.php?tab=jadwal');
        }

        if ($action === 'save_penyelenggara') {
            $id = (int)($_POST['id_penyelenggara'] ?? 0);
            $nama = trim((string)($_POST['nama_penyelenggara'] ?? ''));
            $jenis = trim((string)($_POST['jenis_penyelenggara'] ?? ''));
            $kontak = trim((string)($_POST['kontak'] ?? ''));
            if ($nama === '') {
                throw new RuntimeException('Nama penyelenggara wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare('UPDATE penyelenggara SET nama_penyelenggara = ?, jenis_penyelenggara = ?, kontak = ? WHERE id_penyelenggara = ?')
                    ->execute([$nama, $jenis, $kontak, $id]);
                set_flash('success', 'Data penyelenggara diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO penyelenggara (nama_penyelenggara, jenis_penyelenggara, kontak) VALUES (?, ?, ?)')
                    ->execute([$nama, $jenis, $kontak]);
                set_flash('success', 'Penyelenggara baru ditambahkan.');
            }
            redirect_to('/modules/kompetisi/kelola.php?tab=penyelenggara');
        }

        if ($action === 'delete_penyelenggara') {
            $id = (int)($_POST['id_penyelenggara'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM penyelenggara WHERE id_penyelenggara = ?')->execute([$id]);
                set_flash('success', 'Penyelenggara dihapus.');
            }
            redirect_to('/modules/kompetisi/kelola.php?tab=penyelenggara');
        }

        if ($action === 'save_kategori') {
            $id = (int)($_POST['id_kategori'] ?? 0);
            $nama = trim((string)($_POST['nama_kategori'] ?? ''));
            $desk = trim((string)($_POST['deskripsi'] ?? ''));
            if ($nama === '') {
                throw new RuntimeException('Nama kategori wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare('UPDATE kategori_kompetisi SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?')
                    ->execute([$nama, $desk, $id]);
                set_flash('success', 'Kategori kompetisi diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO kategori_kompetisi (nama_kategori, deskripsi) VALUES (?, ?)')
                    ->execute([$nama, $desk]);
                set_flash('success', 'Kategori kompetisi baru ditambahkan.');
            }
            redirect_to('/modules/kompetisi/kelola.php?tab=kategori');
        }

        if ($action === 'delete_kategori') {
            $id = (int)($_POST['id_kategori'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM kategori_kompetisi WHERE id_kategori = ?')->execute([$id]);
                set_flash('success', 'Kategori dihapus.');
            }
            redirect_to('/modules/kompetisi/kelola.php?tab=kategori');
        }

        if ($action === 'save_persyaratan') {
            $id = (int)($_POST['id_persyaratan'] ?? 0);
            $nama = trim((string)($_POST['nama_persyaratan'] ?? ''));
            $desk = trim((string)($_POST['deskripsi_persyaratan'] ?? ''));
            if ($nama === '') {
                throw new RuntimeException('Nama persyaratan wajib diisi.');
            }
            if ($id > 0) {
                $pdo->prepare('UPDATE persyaratan SET nama_persyaratan = ?, deskripsi_persyaratan = ? WHERE id_persyaratan = ?')
                    ->execute([$nama, $desk, $id]);
                set_flash('success', 'Persyaratan diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO persyaratan (nama_persyaratan, deskripsi_persyaratan) VALUES (?, ?)')
                    ->execute([$nama, $desk]);
                set_flash('success', 'Persyaratan baru ditambahkan.');
            }
            redirect_to('/modules/kompetisi/kelola.php?tab=persyaratan');
        }

        if ($action === 'delete_persyaratan') {
            $id = (int)($_POST['id_persyaratan'] ?? 0);
            if ($id > 0) {
                $pdo->prepare('DELETE FROM persyaratan WHERE id_persyaratan = ?')->execute([$id]);
                set_flash('success', 'Persyaratan dihapus.');
            }
            redirect_to('/modules/kompetisi/kelola.php?tab=persyaratan');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errMsg = ($e instanceof PDOException && $e->getCode() === '23000')
            ? 'Data tidak dapat dihapus karena masih digunakan oleh data kompetisi lain.'
            : $e->getMessage();
        set_flash('error', $errMsg);
        redirect_to('/modules/kompetisi/kelola.php?tab=' . urlencode($tab));
    }
}

// Data referensi bersama
$periodeList = $pdo->query('SELECT * FROM periode_akademik ORDER BY tanggal_mulai DESC')->fetchAll();
$tingkatList = $pdo->query('SELECT * FROM tingkat_kompetisi ORDER BY id_tingkat ASC')->fetchAll();
$penyelenggaraList = $pdo->query('SELECT * FROM penyelenggara ORDER BY nama_penyelenggara ASC')->fetchAll();
$kategoriList = $pdo->query('SELECT * FROM kategori_kompetisi ORDER BY nama_kategori ASC')->fetchAll();
$persyaratanList = $pdo->query('SELECT * FROM persyaratan ORDER BY id_persyaratan ASC')->fetchAll();

// Data spesifik tab
$kompetisiList = $pdo->query(
    'SELECT k.*, tk.nama_tingkat, py.nama_penyelenggara, pa.tahun_akademik, pa.semester
     FROM kompetisi k
     INNER JOIN tingkat_kompetisi tk ON k.id_tingkat = tk.id_tingkat
     INNER JOIN penyelenggara py ON k.id_penyelenggara = py.id_penyelenggara
     INNER JOIN periode_akademik pa ON k.id_periode = pa.id_periode
     ORDER BY k.tanggal_mulai DESC, k.id_kompetisi DESC'
)->fetchAll();

$editKompetisi = null;
$editKatIds = [];
$editSyrIds = [];
if ($tab === 'kompetisi' && isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $st = $pdo->prepare('SELECT * FROM kompetisi WHERE id_kompetisi = ?');
    $st->execute([$editId]);
    $editKompetisi = $st->fetch() ?: null;
    if ($editKompetisi) {
        $stK = $pdo->prepare('SELECT id_kategori FROM kompetisi_kategori WHERE id_kompetisi = ?');
        $stK->execute([$editId]);
        $editKatIds = array_map('intval', $stK->fetchAll(PDO::FETCH_COLUMN));

        $stS = $pdo->prepare('SELECT id_persyaratan FROM kompetisi_persyaratan WHERE id_kompetisi = ?');
        $stS->execute([$editId]);
        $editSyrIds = array_map('intval', $stS->fetchAll(PDO::FETCH_COLUMN));
    }
}

$jadwalList = [];
if ($tab === 'jadwal') {
    $jadwalList = $pdo->query(
        'SELECT j.*, k.nama_kompetisi
         FROM jadwal_kompetisi j
         INNER JOIN kompetisi k ON j.id_kompetisi = k.id_kompetisi
         ORDER BY j.tanggal_kegiatan DESC, j.waktu_mulai ASC'
    )->fetchAll();
}

$editPenyelenggara = null;
if ($tab === 'penyelenggara' && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM penyelenggara WHERE id_penyelenggara = ?');
    $st->execute([(int)$_GET['edit']]);
    $editPenyelenggara = $st->fetch() ?: null;
}

$editKategori = null;
if ($tab === 'kategori' && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM kategori_kompetisi WHERE id_kategori = ?');
    $st->execute([(int)$_GET['edit']]);
    $editKategori = $st->fetch() ?: null;
}

$editPersyaratan = null;
if ($tab === 'persyaratan' && isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM persyaratan WHERE id_persyaratan = ?');
    $st->execute([(int)$_GET['edit']]);
    $editPersyaratan = $st->fetch() ?: null;
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<!-- Tab Navigasi -->
<div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-3">
    <?php
    $tabsMeta = [
        'kompetisi'     => 'Kompetisi',
        'jadwal'        => 'Jadwal Kegiatan',
        'penyelenggara' => 'Penyelenggara',
        'kategori'      => 'Kategori',
        'persyaratan'   => 'Persyaratan',
    ];
    foreach ($tabsMeta as $tKey => $tLabel):
        $activeCls = ($tab === $tKey)
            ? 'bg-blue-900 text-white shadow-xs'
            : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50';
    ?>
        <a href="?tab=<?= e($tKey) ?>" class="rounded-lg px-3.5 py-2 text-xs font-semibold transition <?= $activeCls ?>">
            <?= e($tLabel) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'kompetisi'): ?>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <!-- Form Kompetisi -->
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">
                <?= $editKompetisi ? 'Edit Kompetisi' : 'Tambah Kompetisi Baru' ?>
            </h2>
            <form action="?tab=kompetisi" method="POST" class="mt-4 space-y-3.5 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_kompetisi">
                <input type="hidden" name="id_kompetisi" value="<?= (int)($editKompetisi['id_kompetisi'] ?? 0) ?>">

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Nama Kompetisi *</label>
                    <input type="text" name="nama_kompetisi" required value="<?= e($editKompetisi['nama_kompetisi'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Periode Akademik *</label>
                        <select name="id_periode" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($periodeList as $p): ?>
                                <option value="<?= (int)$p['id_periode'] ?>" <?= ((int)($editKompetisi['id_periode'] ?? 0) === (int)$p['id_periode']) ? 'selected' : '' ?>>
                                    <?= e($p['tahun_akademik'] . ' ' . $p['semester']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Tingkat *</label>
                        <select name="id_tingkat" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($tingkatList as $t): ?>
                                <option value="<?= (int)$t['id_tingkat'] ?>" <?= ((int)($editKompetisi['id_tingkat'] ?? 0) === (int)$t['id_tingkat']) ? 'selected' : '' ?>>
                                    <?= e($t['nama_tingkat']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Penyelenggara *</label>
                    <select name="id_penyelenggara" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                        <option value="">-- Pilih Penyelenggara --</option>
                        <?php foreach ($penyelenggaraList as $py): ?>
                            <option value="<?= (int)$py['id_penyelenggara'] ?>" <?= ((int)($editKompetisi['id_penyelenggara'] ?? 0) === (int)$py['id_penyelenggara']) ? 'selected' : '' ?>>
                                <?= e($py['nama_penyelenggara']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Tanggal Mulai *</label>
                        <input type="date" name="tanggal_mulai" required value="<?= e($editKompetisi['tanggal_mulai'] ?? '') ?>"
                               class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Tanggal Selesai *</label>
                        <input type="date" name="tanggal_selesai" required value="<?= e($editKompetisi['tanggal_selesai'] ?? '') ?>"
                               class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Tautan Informasi</label>
                    <input type="url" name="tautan_informasi" value="<?= e($editKompetisi['tautan_informasi'] ?? '') ?>" placeholder="https://..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none"><?= e($editKompetisi['deskripsi'] ?? '') ?></textarea>
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold text-slate-700">Kategori Kompetisi (M:N)</label>
                    <div class="max-h-32 space-y-1.5 overflow-y-auto rounded-lg border border-slate-200 p-2.5">
                        <?php foreach ($kategoriList as $kat): ?>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="kategori_ids[]" value="<?= (int)$kat['id_kategori'] ?>"
                                       <?= in_array((int)$kat['id_kategori'], $editKatIds, true) ? 'checked' : '' ?>
                                       class="rounded border-slate-300 text-blue-900 focus:ring-blue-900">
                                <span><?= e($kat['nama_kategori']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block font-semibold text-slate-700">Persyaratan Wajib (M:N)</label>
                    <div class="max-h-32 space-y-1.5 overflow-y-auto rounded-lg border border-slate-200 p-2.5">
                        <?php foreach ($persyaratanList as $syr): ?>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="persyaratan_ids[]" value="<?= (int)$syr['id_persyaratan'] ?>"
                                       <?= in_array((int)$syr['id_persyaratan'], $editSyrIds, true) ? 'checked' : '' ?>
                                       class="rounded border-slate-300 text-blue-900 focus:ring-blue-900">
                                <span><?= e($syr['nama_persyaratan']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">
                        <?= $editKompetisi ? 'Simpan Perubahan' : 'Tambah Kompetisi' ?>
                    </button>
                    <?php if ($editKompetisi): ?>
                        <a href="?tab=kompetisi" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Tabel Kompetisi -->
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Kompetisi Terdata (<?= count($kompetisiList) ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Kompetisi &amp; Penyelenggara</th>
                            <th class="px-4 py-3">Tingkat &amp; Periode</th>
                            <th class="px-4 py-3">Pelaksanaan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($kompetisiList as $k): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900"><?= e($k['nama_kompetisi']) ?></p>
                                    <p class="text-[11px] text-slate-500"><?= e($k['nama_penyelenggara']) ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full bg-blue-50 px-2 py-0.5 font-mono text-[11px] text-blue-800">
                                        <?= e($k['nama_tingkat']) ?>
                                    </span>
                                    <p class="mt-1 text-[11px] text-slate-500"><?= e($k['tahun_akademik'] . ' ' . $k['semester']) ?></p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                    <?= e(format_tanggal_id($k['tanggal_mulai'])) ?> –<br><?= e(format_tanggal_id($k['tanggal_selesai'])) ?>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="?tab=kompetisi&edit=<?= (int)$k['id_kompetisi'] ?>"
                                       class="inline-flex rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-100">
                                        Edit
                                    </a>
                                    <form action="?tab=kompetisi" method="POST" class="inline" onsubmit="return confirm('Hapus kompetisi ini beserta jadwalnya?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_kompetisi">
                                        <input type="hidden" name="id_kompetisi" value="<?= (int)$k['id_kompetisi'] ?>">
                                        <button type="submit" class="ml-1 rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'jadwal'): ?>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Tambah Jadwal Kegiatan</h2>
            <form action="?tab=jadwal" method="POST" class="mt-4 space-y-3.5 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_jadwal">
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Kompetisi *</label>
                    <select name="id_kompetisi" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                        <option value="">-- Pilih Kompetisi --</option>
                        <?php foreach ($kompetisiList as $k): ?>
                            <option value="<?= (int)$k['id_kompetisi'] ?>"><?= e($k['nama_kompetisi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Tanggal Kegiatan *</label>
                    <input type="date" name="tanggal_kegiatan" required class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Waktu Mulai</label>
                        <input type="time" name="waktu_mulai" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Waktu Selesai</label>
                        <input type="time" name="waktu_selesai" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Keterangan Agenda *</label>
                    <input type="text" name="keterangan" required placeholder="Misal: Babak Penyisihan Daring"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <button type="submit" class="w-full rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">
                    Tambah Jadwal
                </button>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Jadwal Kompetisi (<?= count($jadwalList) ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Kompetisi</th>
                            <th class="px-4 py-3">Agenda</th>
                            <th class="px-4 py-3">Tanggal &amp; Jam</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($jadwalList as $j): ?>
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-800"><?= e($j['nama_kompetisi']) ?></td>
                                <td class="px-4 py-3 text-slate-700"><?= e($j['keterangan']) ?></td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-blue-800">
                                    <?= e(format_tanggal_id($j['tanggal_kegiatan'])) ?>
                                    <?php if ($j['waktu_mulai']): ?>
                                        • <?= e(substr($j['waktu_mulai'], 0, 5)) ?><?= $j['waktu_selesai'] ? '-' . e(substr($j['waktu_selesai'], 0, 5)) : '' ?>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form action="?tab=jadwal" method="POST" onsubmit="return confirm('Hapus agenda jadwal ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_jadwal">
                                        <input type="hidden" name="id_jadwal" value="<?= (int)$j['id_jadwal'] ?>">
                                        <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'penyelenggara'): ?>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900"><?= $editPenyelenggara ? 'Edit Penyelenggara' : 'Tambah Penyelenggara' ?></h2>
            <form action="?tab=penyelenggara" method="POST" class="mt-4 space-y-3.5 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_penyelenggara">
                <input type="hidden" name="id_penyelenggara" value="<?= (int)($editPenyelenggara['id_penyelenggara'] ?? 0) ?>">
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Nama Penyelenggara *</label>
                    <input type="text" name="nama_penyelenggara" required value="<?= e($editPenyelenggara['nama_penyelenggara'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Jenis Penyelenggara</label>
                    <input type="text" name="jenis_penyelenggara" value="<?= e($editPenyelenggara['jenis_penyelenggara'] ?? '') ?>" placeholder="Perguruan Tinggi / Pemerintah / Industri"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Kontak / Email</label>
                    <input type="text" name="kontak" value="<?= e($editPenyelenggara['kontak'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">Simpan</button>
                    <?php if ($editPenyelenggara): ?>
                        <a href="?tab=penyelenggara" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Penyelenggara (<?= count($penyelenggaraList) ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Kontak</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($penyelenggaraList as $py): ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-900"><?= e($py['nama_penyelenggara']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= e($py['jenis_penyelenggara'] ?: '-') ?></td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-600"><?= e($py['kontak'] ?: '-') ?></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="?tab=penyelenggara&edit=<?= (int)$py['id_penyelenggara'] ?>" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700">Edit</a>
                                    <form action="?tab=penyelenggara" method="POST" class="inline" onsubmit="return confirm('Hapus penyelenggara ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_penyelenggara">
                                        <input type="hidden" name="id_penyelenggara" value="<?= (int)$py['id_penyelenggara'] ?>">
                                        <button type="submit" class="ml-1 rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'kategori'): ?>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900"><?= $editKategori ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
            <form action="?tab=kategori" method="POST" class="mt-4 space-y-3.5 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_kategori">
                <input type="hidden" name="id_kategori" value="<?= (int)($editKategori['id_kategori'] ?? 0) ?>">
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Nama Kategori *</label>
                    <input type="text" name="nama_kategori" required value="<?= e($editKategori['nama_kategori'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none"><?= e($editKategori['deskripsi'] ?? '') ?></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">Simpan</button>
                    <?php if ($editKategori): ?>
                        <a href="?tab=kategori" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Kategori Kompetisi (<?= count($kategoriList) ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Deskripsi</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($kategoriList as $kat): ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-900"><?= e($kat['nama_kategori']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= e($kat['deskripsi'] ?: '-') ?></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="?tab=kategori&edit=<?= (int)$kat['id_kategori'] ?>" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700">Edit</a>
                                    <form action="?tab=kategori" method="POST" class="inline" onsubmit="return confirm('Hapus kategori ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_kategori">
                                        <input type="hidden" name="id_kategori" value="<?= (int)$kat['id_kategori'] ?>">
                                        <button type="submit" class="ml-1 rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900"><?= $editPersyaratan ? 'Edit Persyaratan' : 'Tambah Persyaratan' ?></h2>
            <form action="?tab=persyaratan" method="POST" class="mt-4 space-y-3.5 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_persyaratan">
                <input type="hidden" name="id_persyaratan" value="<?= (int)($editPersyaratan['id_persyaratan'] ?? 0) ?>">
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Nama Persyaratan *</label>
                    <input type="text" name="nama_persyaratan" required value="<?= e($editPersyaratan['nama_persyaratan'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Deskripsi</label>
                    <textarea name="deskripsi_persyaratan" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none"><?= e($editPersyaratan['deskripsi_persyaratan'] ?? '') ?></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">Simpan</button>
                    <?php if ($editPersyaratan): ?>
                        <a href="?tab=persyaratan" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Master Persyaratan (<?= count($persyaratanList) ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Persyaratan</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($persyaratanList as $syr): ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-900"><?= e($syr['nama_persyaratan']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= e($syr['deskripsi_persyaratan'] ?: '-') ?></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="?tab=persyaratan&edit=<?= (int)$syr['id_persyaratan'] ?>" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700">Edit</a>
                                    <form action="?tab=persyaratan" method="POST" class="inline" onsubmit="return confirm('Hapus persyaratan ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_persyaratan">
                                        <input type="hidden" name="id_persyaratan" value="<?= (int)$syr['id_persyaratan'] ?>">
                                        <button type="submit" class="ml-1 rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
