<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin']);

$page_title = 'Master Data Referensi';

// Konfigurasi seragam untuk tabel referensi 2 kolom (nama + deskripsi/keterangan)
$simpleRefs = [
    'tingkat' => [
        'label' => 'Tingkat Kompetisi',
        'table' => 'tingkat_kompetisi',
        'pk'    => 'id_tingkat',
        'col1'  => 'nama_tingkat',
        'col2'  => 'keterangan',
    ],
    'jenis_prestasi' => [
        'label' => 'Jenis Prestasi',
        'table' => 'jenis_prestasi',
        'pk'    => 'id_jenis_prestasi',
        'col1'  => 'nama_jenis',
        'col2'  => 'deskripsi',
    ],
    'jenis_dokumen' => [
        'label' => 'Jenis Dokumen',
        'table' => 'jenis_dokumen',
        'pk'    => 'id_jenis_dokumen',
        'col1'  => 'nama_jenis',
        'col2'  => 'keterangan',
    ],
    'status_pendaftaran' => [
        'label' => 'Status Pendaftaran',
        'table' => 'status_pendaftaran',
        'pk'    => 'id_status',
        'col1'  => 'nama_status',
        'col2'  => 'keterangan',
    ],
    'status_verifikasi' => [
        'label' => 'Status Verifikasi',
        'table' => 'status_verifikasi',
        'pk'    => 'id_status_verif',
        'col1'  => 'nama_status',
        'col2'  => 'keterangan',
    ],
    'peran' => [
        'label' => 'Peran Pengguna',
        'table' => 'peran',
        'pk'    => 'id_peran',
        'col1'  => 'nama_peran',
        'col2'  => 'deskripsi_kewenangan',
    ],
];

$allTabs = array_merge(
    ['periode' => 'Periode Akademik', 'prodi' => 'Program Studi'],
    array_map(static fn(array $c): string => $c['label'], $simpleRefs)
);

$tab = (string)($_GET['tab'] ?? 'periode');
if (!array_key_exists($tab, $allTabs)) {
    $tab = 'periode';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/master/referensi.php?tab=' . urlencode($tab));
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($tab === 'periode') {
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $tahun = trim((string)($_POST['tahun_akademik'] ?? ''));
                $sem = in_array($_POST['semester'] ?? '', ['Ganjil', 'Genap'], true) ? $_POST['semester'] : 'Ganjil';
                $mulai = (string)($_POST['tanggal_mulai'] ?? '');
                $selesai = (string)($_POST['tanggal_selesai'] ?? '');
                if ($tahun === '' || $mulai === '' || $selesai === '') {
                    throw new RuntimeException('Tahun akademik dan rentang tanggal wajib diisi.');
                }
                if ($id > 0) {
                    $pdo->prepare('UPDATE periode_akademik SET tahun_akademik = ?, semester = ?, tanggal_mulai = ?, tanggal_selesai = ? WHERE id_periode = ?')
                        ->execute([$tahun, $sem, $mulai, $selesai, $id]);
                } else {
                    $pdo->prepare('INSERT INTO periode_akademik (tahun_akademik, semester, tanggal_mulai, tanggal_selesai) VALUES (?, ?, ?, ?)')
                        ->execute([$tahun, $sem, $mulai, $selesai]);
                }
                set_flash('success', 'Periode akademik disimpan.');
            } elseif ($action === 'delete') {
                $pdo->prepare('DELETE FROM periode_akademik WHERE id_periode = ?')->execute([(int)($_POST['id'] ?? 0)]);
                set_flash('success', 'Periode akademik dihapus.');
            }
        } elseif ($tab === 'prodi') {
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $kode = trim((string)($_POST['kode_prodi'] ?? ''));
                $nama = trim((string)($_POST['nama_prodi'] ?? ''));
                $jenjang = trim((string)($_POST['jenjang'] ?? 'S1'));
                if ($kode === '' || $nama === '' || $jenjang === '') {
                    throw new RuntimeException('Kode, nama program studi, dan jenjang wajib diisi.');
                }
                if ($id > 0) {
                    $pdo->prepare('UPDATE program_studi SET kode_prodi = ?, nama_prodi = ?, jenjang = ? WHERE id_prodi = ?')
                        ->execute([$kode, $nama, $jenjang, $id]);
                } else {
                    $pdo->prepare('INSERT INTO program_studi (kode_prodi, nama_prodi, jenjang) VALUES (?, ?, ?)')
                        ->execute([$kode, $nama, $jenjang]);
                }
                set_flash('success', 'Data program studi disimpan.');
            } elseif ($action === 'delete') {
                $pdo->prepare('DELETE FROM program_studi WHERE id_prodi = ?')->execute([(int)($_POST['id'] ?? 0)]);
                set_flash('success', 'Program studi dihapus.');
            }
        } elseif (isset($simpleRefs[$tab])) {
            $cfg = $simpleRefs[$tab];
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $val1 = trim((string)($_POST['col1'] ?? ''));
                $val2 = trim((string)($_POST['col2'] ?? ''));
                if ($val1 === '') {
                    throw new RuntimeException('Nama / judul referensi wajib diisi.');
                }
                if ($id > 0) {
                    $pdo->prepare("UPDATE {$cfg['table']} SET {$cfg['col1']} = ?, {$cfg['col2']} = ? WHERE {$cfg['pk']} = ?")
                        ->execute([$val1, $val2, $id]);
                } else {
                    $pdo->prepare("INSERT INTO {$cfg['table']} ({$cfg['col1']}, {$cfg['col2']}) VALUES (?, ?)")
                        ->execute([$val1, $val2]);
                }
                set_flash('success', $cfg['label'] . ' berhasil disimpan.');
            } elseif ($action === 'delete') {
                $pdo->prepare("DELETE FROM {$cfg['table']} WHERE {$cfg['pk']} = ?")
                    ->execute([(int)($_POST['id'] ?? 0)]);
                set_flash('success', $cfg['label'] . ' berhasil dihapus.');
            }
        }
    } catch (Throwable $e) {
        $msg = ($e instanceof PDOException && $e->getCode() === '23000')
            ? 'Data tidak dapat disimpan/dihapus karena duplikat atau masih digunakan tabel transaksi.'
            : $e->getMessage();
        set_flash('error', $msg);
    }

    redirect_to('/modules/master/referensi.php?tab=' . urlencode($tab));
}

$editRow = null;
$rows = [];

if ($tab === 'periode') {
    $rows = $pdo->query('SELECT * FROM periode_akademik ORDER BY tanggal_mulai DESC')->fetchAll();
    if (isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM periode_akademik WHERE id_periode = ?');
        $st->execute([(int)$_GET['edit']]);
        $editRow = $st->fetch() ?: null;
    }
} elseif ($tab === 'prodi') {
    $rows = $pdo->query('SELECT * FROM program_studi ORDER BY id_prodi ASC')->fetchAll();
    if (isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM program_studi WHERE id_prodi = ?');
        $st->execute([(int)$_GET['edit']]);
        $editRow = $st->fetch() ?: null;
    }
} else {
    $cfg = $simpleRefs[$tab];
    $rows = $pdo->query("SELECT {$cfg['pk']} AS id, {$cfg['col1']} AS col1, {$cfg['col2']} AS col2 FROM {$cfg['table']} ORDER BY {$cfg['pk']} ASC")->fetchAll();
    if (isset($_GET['edit'])) {
        $st = $pdo->prepare("SELECT {$cfg['pk']} AS id, {$cfg['col1']} AS col1, {$cfg['col2']} AS col2 FROM {$cfg['table']} WHERE {$cfg['pk']} = ?");
        $st->execute([(int)$_GET['edit']]);
        $editRow = $st->fetch() ?: null;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<!-- Tab Navigasi Referensi -->
<div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-3">
    <?php foreach ($allTabs as $tKey => $tLabel): ?>
        <a href="?tab=<?= e($tKey) ?>"
           class="rounded-lg px-3 py-1.5 text-xs font-semibold transition <?= $tab === $tKey ? 'bg-blue-900 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>">
            <?= e($tLabel) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <!-- Form Tambah / Edit -->
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900">
            <?= $editRow ? 'Edit ' : 'Tambah ' ?><?= e($allTabs[$tab]) ?>
        </h2>

        <form action="?tab=<?= e($tab) ?>" method="POST" class="mt-4 space-y-3.5 text-xs">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">

            <?php if ($tab === 'periode'): ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id_periode'] ?? 0) ?>">
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Tahun Akademik *</label>
                    <input type="text" name="tahun_akademik" required placeholder="2026/2027" value="<?= e($editRow['tahun_akademik'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Semester *</label>
                    <select name="semester" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                        <option value="Ganjil" <?= ($editRow['semester'] ?? 'Ganjil') === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                        <option value="Genap" <?= ($editRow['semester'] ?? '') === 'Genap' ? 'selected' : '' ?>>Genap</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Mulai *</label>
                        <input type="date" name="tanggal_mulai" required value="<?= e($editRow['tanggal_mulai'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Selesai *</label>
                        <input type="date" name="tanggal_selesai" required value="<?= e($editRow['tanggal_selesai'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                </div>
            <?php elseif ($tab === 'prodi'): ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id_prodi'] ?? 0) ?>">
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Kode Prodi *</label>
                    <input type="text" name="kode_prodi" required value="<?= e($editRow['kode_prodi'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Nama Program Studi *</label>
                    <input type="text" name="nama_prodi" required value="<?= e($editRow['nama_prodi'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Jenjang *</label>
                    <input type="text" name="jenjang" required value="<?= e($editRow['jenjang'] ?? 'S1') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
            <?php else: ?>
                <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Nama *</label>
                    <input type="text" name="col1" required value="<?= e($editRow['col1'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Deskripsi / Keterangan</label>
                    <textarea name="col2" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none"><?= e($editRow['col2'] ?? '') ?></textarea>
                </div>
            <?php endif; ?>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">Simpan</button>
                <?php if ($editRow): ?>
                    <a href="?tab=<?= e($tab) ?>" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Data -->
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Daftar <?= e($allTabs[$tab]) ?> (<?= count($rows) ?>)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <?php if ($tab === 'periode'): ?>
                            <th class="px-4 py-3">Tahun Akademik</th>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3">Rentang Tanggal</th>
                        <?php elseif ($tab === 'prodi'): ?>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Program Studi</th>
                            <th class="px-4 py-3">Jenjang</th>
                        <?php else: ?>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Keterangan / Deskripsi</th>
                        <?php endif; ?>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($rows as $r): ?>
                        <?php $rowId = (int)($r['id_periode'] ?? $r['id_prodi'] ?? $r['id'] ?? 0); ?>
                        <tr>
                            <?php if ($tab === 'periode'): ?>
                                <td class="px-4 py-3 font-semibold text-slate-900"><?= e($r['tahun_akademik']) ?></td>
                                <td class="px-4 py-3"><?= e($r['semester']) ?></td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-600">
                                    <?= e(format_tanggal_id($r['tanggal_mulai'])) ?> – <?= e(format_tanggal_id($r['tanggal_selesai'])) ?>
                                </td>
                            <?php elseif ($tab === 'prodi'): ?>
                                <td class="px-4 py-3 font-mono font-semibold text-blue-800"><?= e($r['kode_prodi']) ?></td>
                                <td class="px-4 py-3 font-semibold text-slate-900"><?= e($r['nama_prodi']) ?></td>
                                <td class="px-4 py-3"><?= e($r['jenjang']) ?></td>
                            <?php else: ?>
                                <td class="px-4 py-3 font-semibold text-slate-900"><?= e($r['col1']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= e($r['col2'] ?: '-') ?></td>
                            <?php endif; ?>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="?tab=<?= e($tab) ?>&edit=<?= $rowId ?>" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700">Edit</a>
                                <form action="?tab=<?= e($tab) ?>" method="POST" class="inline" onsubmit="return confirm('Hapus data referensi ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $rowId ?>">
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
