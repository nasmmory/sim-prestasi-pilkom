<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth_check.php';

cek_role(['Admin']);

$page_title = 'Master Pengguna & Civitas';
$tab = (string)($_GET['tab'] ?? 'pengguna');
if (!in_array($tab, ['pengguna', 'mahasiswa', 'dosen'], true)) {
    $tab = 'pengguna';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token keamanan tidak valid.');
        redirect_to('/modules/master/users.php?tab=' . urlencode($tab));
    }

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'save_user') {
            $idUser = (int)($_POST['id_pengguna'] ?? 0);
            $username = trim((string)($_POST['username'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $status = in_array($_POST['status_aktif'] ?? '', ['Aktif', 'Nonaktif'], true) ? $_POST['status_aktif'] : 'Aktif';
            $password = (string)($_POST['password'] ?? '');
            $roleIds = array_map('intval', $_POST['role_ids'] ?? []);

            if ($username === '' || $email === '' || empty($roleIds)) {
                throw new RuntimeException('Username, email, dan minimal 1 peran wajib diisi.');
            }

            $pdo->beginTransaction();

            if ($idUser > 0) {
                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare('UPDATE pengguna SET username = ?, email = ?, password_hash = ?, status_aktif = ? WHERE id_pengguna = ?')
                        ->execute([$username, $email, $hash, $status, $idUser]);
                } else {
                    $pdo->prepare('UPDATE pengguna SET username = ?, email = ?, status_aktif = ? WHERE id_pengguna = ?')
                        ->execute([$username, $email, $status, $idUser]);
                }
                $pdo->prepare('DELETE FROM pengguna_peran WHERE id_pengguna = ?')->execute([$idUser]);
                $msg = 'Data pengguna dan perannya berhasil diperbarui.';
            } else {
                if ($password === '') {
                    throw new RuntimeException('Kata sandi wajib diisi untuk pengguna baru.');
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare('INSERT INTO pengguna (username, email, password_hash, status_aktif) VALUES (?, ?, ?, ?)')
                    ->execute([$username, $email, $hash, $status]);
                $idUser = (int)$pdo->lastInsertId();
                $msg = 'Pengguna baru berhasil ditambahkan.';
            }

            $stRole = $pdo->prepare('INSERT INTO pengguna_peran (id_pengguna, id_peran) VALUES (?, ?)');
            foreach (array_unique($roleIds) as $rid) {
                if ($rid > 0) {
                    $stRole->execute([$idUser, $rid]);
                }
            }

            $pdo->commit();
            set_flash('success', $msg);
            redirect_to('/modules/master/users.php?tab=pengguna');
        }

        if ($action === 'delete_user') {
            $idUser = (int)($_POST['id_pengguna'] ?? 0);
            if ($idUser === (int)$_SESSION['user_id']) {
                throw new RuntimeException('Anda tidak dapat menghapus akun yang sedang digunakan login.');
            }
            if ($idUser > 0) {
                $pdo->prepare('DELETE FROM pengguna WHERE id_pengguna = ?')->execute([$idUser]);
                set_flash('success', 'Pengguna berhasil dihapus.');
            }
            redirect_to('/modules/master/users.php?tab=pengguna');
        }

        if ($action === 'save_mahasiswa') {
            $idMhs = (int)($_POST['id_mahasiswa'] ?? 0);
            $idPengguna = (int)($_POST['id_pengguna'] ?? 0);
            $idUserNull = $idPengguna > 0 ? $idPengguna : null;
            $idProdi = (int)($_POST['id_prodi'] ?? 0);
            $nim = trim((string)($_POST['NIM'] ?? ''));
            $nama = trim((string)($_POST['nama_lengkap'] ?? ''));
            $angkatan = (int)($_POST['angkatan'] ?? date('Y'));
            $email = trim((string)($_POST['email'] ?? ''));
            $status = in_array($_POST['status_mahasiswa'] ?? '', ['Aktif', 'Cuti', 'Lulus'], true) ? $_POST['status_mahasiswa'] : 'Aktif';

            if ($nim === '' || $nama === '' || $email === '' || $idProdi <= 0) {
                throw new RuntimeException('NIM, nama lengkap, email, dan program studi wajib diisi.');
            }

            if ($idMhs > 0) {
                $pdo->prepare(
                    'UPDATE mahasiswa SET id_pengguna = ?, id_prodi = ?, NIM = ?, nama_lengkap = ?, angkatan = ?, email = ?, status_mahasiswa = ?
                     WHERE id_mahasiswa = ?'
                )->execute([$idUserNull, $idProdi, $nim, $nama, $angkatan, $email, $status, $idMhs]);
                set_flash('success', 'Data mahasiswa diperbarui.');
            } else {
                $pdo->prepare(
                    'INSERT INTO mahasiswa (id_pengguna, id_prodi, NIM, nama_lengkap, angkatan, email, status_mahasiswa)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([$idUserNull, $idProdi, $nim, $nama, $angkatan, $email, $status]);
                set_flash('success', 'Mahasiswa baru berhasil ditambahkan.');
            }
            redirect_to('/modules/master/users.php?tab=mahasiswa');
        }

        if ($action === 'delete_mahasiswa') {
            $idMhs = (int)($_POST['id_mahasiswa'] ?? 0);
            if ($idMhs > 0) {
                $pdo->prepare('DELETE FROM mahasiswa WHERE id_mahasiswa = ?')->execute([$idMhs]);
                set_flash('success', 'Data mahasiswa dihapus.');
            }
            redirect_to('/modules/master/users.php?tab=mahasiswa');
        }

        if ($action === 'save_dosen') {
            $idDosen = (int)($_POST['id_dosen'] ?? 0);
            $idPengguna = (int)($_POST['id_pengguna'] ?? 0);
            $idUserNull = $idPengguna > 0 ? $idPengguna : null;
            $idProdi = (int)($_POST['id_prodi'] ?? 0);
            $nip = trim((string)($_POST['NIP'] ?? ''));
            $nama = trim((string)($_POST['nama_lengkap'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $telp = trim((string)($_POST['nomor_telepon'] ?? ''));

            if ($nip === '' || $nama === '' || $email === '' || $idProdi <= 0) {
                throw new RuntimeException('NIP, nama lengkap, email, dan program studi wajib diisi.');
            }

            if ($idDosen > 0) {
                $pdo->prepare(
                    'UPDATE dosen SET id_pengguna = ?, id_prodi = ?, NIP = ?, nama_lengkap = ?, email = ?, nomor_telepon = ?
                     WHERE id_dosen = ?'
                )->execute([$idUserNull, $idProdi, $nip, $nama, $email, $telp, $idDosen]);
                set_flash('success', 'Data dosen diperbarui.');
            } else {
                $pdo->prepare(
                    'INSERT INTO dosen (id_pengguna, id_prodi, NIP, nama_lengkap, email, nomor_telepon)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([$idUserNull, $idProdi, $nip, $nama, $email, $telp]);
                set_flash('success', 'Dosen baru berhasil ditambahkan.');
            }
            redirect_to('/modules/master/users.php?tab=dosen');
        }

        if ($action === 'delete_dosen') {
            $idDosen = (int)($_POST['id_dosen'] ?? 0);
            if ($idDosen > 0) {
                $pdo->prepare('DELETE FROM dosen WHERE id_dosen = ?')->execute([$idDosen]);
                set_flash('success', 'Data dosen dihapus.');
            }
            redirect_to('/modules/master/users.php?tab=dosen');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $msg = ($e instanceof PDOException && $e->getCode() === '23000')
            ? 'Operasi gagal: terdapat duplikasi data unik (username/email/NIM/NIP) atau data masih terpakai di relasi lain.'
            : $e->getMessage();
        set_flash('error', $msg);
        redirect_to('/modules/master/users.php?tab=' . urlencode($tab));
    }
}

$peranList = $pdo->query('SELECT * FROM peran ORDER BY id_peran ASC')->fetchAll();
$prodiList = $pdo->query('SELECT * FROM program_studi ORDER BY id_prodi ASC')->fetchAll();
$penggunaAll = $pdo->query('SELECT id_pengguna, username, email FROM pengguna ORDER BY username ASC')->fetchAll();

$penggunaList = [];
$editUser = null;
$editUserRoles = [];

if ($tab === 'pengguna') {
    $penggunaList = $pdo->query(
        "SELECT p.*, GROUP_CONCAT(pr.nama_peran ORDER BY pr.id_peran SEPARATOR ', ') AS roles_str
         FROM pengguna p
         LEFT JOIN pengguna_peran pp ON p.id_pengguna = pp.id_pengguna
         LEFT JOIN peran pr ON pp.id_peran = pr.id_peran
         GROUP BY p.id_pengguna, p.username, p.email, p.password_hash, p.status_aktif, p.tanggal_dibuat
         ORDER BY p.id_pengguna DESC"
    )->fetchAll();

    if (isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM pengguna WHERE id_pengguna = ?');
        $st->execute([(int)$_GET['edit']]);
        $editUser = $st->fetch() ?: null;
        if ($editUser) {
            $stR = $pdo->prepare('SELECT id_peran FROM pengguna_peran WHERE id_pengguna = ?');
            $stR->execute([(int)$editUser['id_pengguna']]);
            $editUserRoles = array_map('intval', $stR->fetchAll(PDO::FETCH_COLUMN));
        }
    }
}

$mahasiswaList = [];
$editMhs = null;
if ($tab === 'mahasiswa') {
    $mahasiswaList = $pdo->query(
        'SELECT m.*, ps.kode_prodi, ps.nama_prodi, u.username
         FROM mahasiswa m
         INNER JOIN program_studi ps ON m.id_prodi = ps.id_prodi
         LEFT JOIN pengguna u ON m.id_pengguna = u.id_pengguna
         ORDER BY m.angkatan DESC, m.nama_lengkap ASC'
    )->fetchAll();

    if (isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM mahasiswa WHERE id_mahasiswa = ?');
        $st->execute([(int)$_GET['edit']]);
        $editMhs = $st->fetch() ?: null;
    }
}

$dosenList = [];
$editDosen = null;
if ($tab === 'dosen') {
    $dosenList = $pdo->query(
        'SELECT d.*, ps.kode_prodi, ps.nama_prodi, u.username
         FROM dosen d
         INNER JOIN program_studi ps ON d.id_prodi = ps.id_prodi
         LEFT JOIN pengguna u ON d.id_pengguna = u.id_pengguna
         ORDER BY d.nama_lengkap ASC'
    )->fetchAll();

    if (isset($_GET['edit'])) {
        $st = $pdo->prepare('SELECT * FROM dosen WHERE id_dosen = ?');
        $st->execute([(int)$_GET['edit']]);
        $editDosen = $st->fetch() ?: null;
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<!-- Tab Navigasi -->
<div class="mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-3">
    <?php foreach (['pengguna' => 'Pengguna & Peran', 'mahasiswa' => 'Data Mahasiswa', 'dosen' => 'Data Dosen'] as $k => $lbl): ?>
        <a href="?tab=<?= e($k) ?>"
           class="rounded-lg px-4 py-2 text-xs font-semibold transition <?= $tab === $k ? 'bg-blue-900 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' ?>">
            <?= e($lbl) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'pengguna'): ?>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900"><?= $editUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></h2>
            <form action="?tab=pengguna" method="POST" class="mt-4 space-y-3.5 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_user">
                <input type="hidden" name="id_pengguna" value="<?= (int)($editUser['id_pengguna'] ?? 0) ?>">

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Username *</label>
                    <input type="text" name="username" required value="<?= e($editUser['username'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Email UPI *</label>
                    <input type="email" name="email" required value="<?= e($editUser['email'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">
                        Kata Sandi <?= $editUser ? '(Kosongkan jika tidak diubah)' : '*' ?>
                    </label>
                    <input type="password" name="password" <?= $editUser ? '' : 'required' ?>
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Status Aktif</label>
                    <select name="status_aktif" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                        <option value="Aktif" <?= ($editUser['status_aktif'] ?? 'Aktif') === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Nonaktif" <?= ($editUser['status_aktif'] ?? '') === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block font-semibold text-slate-700">Tetapkan Peran (`Pengguna_Peran`) *</label>
                    <div class="space-y-1.5 rounded-lg border border-slate-200 p-2.5">
                        <?php foreach ($peranList as $pr): ?>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="role_ids[]" value="<?= (int)$pr['id_peran'] ?>"
                                       <?= in_array((int)$pr['id_peran'], $editUserRoles, true) ? 'checked' : '' ?>
                                       class="rounded border-slate-300 text-blue-900">
                                <span><?= e($pr['nama_peran']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">Simpan</button>
                    <?php if ($editUser): ?>
                        <a href="?tab=pengguna" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Akun Pengguna (<?= count($penggunaList) ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Username &amp; Email</th>
                            <th class="px-4 py-3">Peran</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($penggunaList as $u): ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900"><?= e($u['username']) ?></p>
                                    <p class="text-[11px] text-slate-500"><?= e($u['email']) ?></p>
                                </td>
                                <td class="px-4 py-3 text-slate-700"><?= e($u['roles_str'] ?: '-') ?></td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($u['status_aktif']) ?>">
                                        <?= e($u['status_aktif']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="?tab=pengguna&edit=<?= (int)$u['id_pengguna'] ?>" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700">Edit</a>
                                    <?php if ((int)$u['id_pengguna'] !== (int)$_SESSION['user_id']): ?>
                                        <form action="?tab=pengguna" method="POST" class="inline" onsubmit="return confirm('Hapus akun pengguna ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="id_pengguna" value="<?= (int)$u['id_pengguna'] ?>">
                                            <button type="submit" class="ml-1 rounded-lg bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($tab === 'mahasiswa'): ?>
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900"><?= $editMhs ? 'Edit Mahasiswa' : 'Tambah Mahasiswa' ?></h2>
            <form action="?tab=mahasiswa" method="POST" class="mt-4 space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_mahasiswa">
                <input type="hidden" name="id_mahasiswa" value="<?= (int)($editMhs['id_mahasiswa'] ?? 0) ?>">

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">NIM *</label>
                    <input type="text" name="NIM" required value="<?= e($editMhs['NIM'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" required value="<?= e($editMhs['nama_lengkap'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Program Studi *</label>
                        <select name="id_prodi" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                            <?php foreach ($prodiList as $ps): ?>
                                <option value="<?= (int)$ps['id_prodi'] ?>" <?= ((int)($editMhs['id_prodi'] ?? 1) === (int)$ps['id_prodi']) ? 'selected' : '' ?>>
                                    <?= e($ps['kode_prodi'] . ' - ' . $ps['nama_prodi']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Angkatan *</label>
                        <input type="number" name="angkatan" required value="<?= (int)($editMhs['angkatan'] ?? date('Y')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Email *</label>
                    <input type="email" name="email" required value="<?= e($editMhs['email'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Status</label>
                        <select name="status_mahasiswa" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                            <?php foreach (['Aktif', 'Cuti', 'Lulus'] as $sm): ?>
                                <option value="<?= $sm ?>" <?= ($editMhs['status_mahasiswa'] ?? 'Aktif') === $sm ? 'selected' : '' ?>><?= $sm ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Akun Pengguna (1:1)</label>
                        <select name="id_pengguna" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                            <option value="0">-- Tidak Tertaut --</option>
                            <?php foreach ($penggunaAll as $ua): ?>
                                <option value="<?= (int)$ua['id_pengguna'] ?>" <?= ((int)($editMhs['id_pengguna'] ?? 0) === (int)$ua['id_pengguna']) ? 'selected' : '' ?>>
                                    <?= e($ua['username']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">Simpan</button>
                    <?php if ($editMhs): ?>
                        <a href="?tab=mahasiswa" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Mahasiswa (<?= count($mahasiswaList) ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mahasiswa</th>
                            <th class="px-4 py-3">Prodi &amp; Angkatan</th>
                            <th class="px-4 py-3">Akun</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($mahasiswaList as $m): ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900"><?= e($m['nama_lengkap']) ?></p>
                                    <p class="font-mono text-[11px] text-slate-500"><?= e($m['NIM']) ?> • <?= e($m['email']) ?></p>
                                </td>
                                <td class="px-4 py-3"><?= e($m['kode_prodi']) ?> (<?= (int)$m['angkatan'] ?>)</td>
                                <td class="px-4 py-3 font-mono text-[11px] text-blue-800"><?= e($m['username'] ?: '-') ?></td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= status_badge_class($m['status_mahasiswa']) ?>">
                                        <?= e($m['status_mahasiswa']) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="?tab=mahasiswa&edit=<?= (int)$m['id_mahasiswa'] ?>" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700">Edit</a>
                                    <form action="?tab=mahasiswa" method="POST" class="inline" onsubmit="return confirm('Hapus data mahasiswa ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_mahasiswa">
                                        <input type="hidden" name="id_mahasiswa" value="<?= (int)$m['id_mahasiswa'] ?>">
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
            <h2 class="text-sm font-semibold text-slate-900"><?= $editDosen ? 'Edit Dosen' : 'Tambah Dosen' ?></h2>
            <form action="?tab=dosen" method="POST" class="mt-4 space-y-3 text-xs">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_dosen">
                <input type="hidden" name="id_dosen" value="<?= (int)($editDosen['id_dosen'] ?? 0) ?>">

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">NIP *</label>
                    <input type="text" name="NIP" required value="<?= e($editDosen['NIP'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Nama Lengkap &amp; Gelar *</label>
                    <input type="text" name="nama_lengkap" required value="<?= e($editDosen['nama_lengkap'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Program Studi *</label>
                    <select name="id_prodi" required class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                        <?php foreach ($prodiList as $ps): ?>
                            <option value="<?= (int)$ps['id_prodi'] ?>" <?= ((int)($editDosen['id_prodi'] ?? 1) === (int)$ps['id_prodi']) ? 'selected' : '' ?>>
                                <?= e($ps['kode_prodi'] . ' - ' . $ps['nama_prodi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Email *</label>
                    <input type="email" name="email" required value="<?= e($editDosen['email'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">No. Telepon</label>
                        <input type="text" name="nomor_telepon" value="<?= e($editDosen['nomor_telepon'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Akun Pengguna (1:1)</label>
                        <select name="id_pengguna" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 focus:border-blue-900 focus:outline-none">
                            <option value="0">-- Tidak Tertaut --</option>
                            <?php foreach ($penggunaAll as $ua): ?>
                                <option value="<?= (int)$ua['id_pengguna'] ?>" <?= ((int)($editDosen['id_pengguna'] ?? 0) === (int)$ua['id_pengguna']) ? 'selected' : '' ?>>
                                    <?= e($ua['username']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-blue-900 px-4 py-2 font-semibold text-white hover:bg-blue-800">Simpan</button>
                    <?php if ($editDosen): ?>
                        <a href="?tab=dosen" class="rounded-lg border border-slate-300 px-3 py-2 font-semibold text-slate-700">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Daftar Dosen (<?= count($dosenList) ?>)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Dosen</th>
                            <th class="px-4 py-3">Prodi</th>
                            <th class="px-4 py-3">Kontak &amp; Akun</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($dosenList as $d): ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-900"><?= e($d['nama_lengkap']) ?></p>
                                    <p class="font-mono text-[11px] text-slate-500">NIP <?= e($d['NIP']) ?></p>
                                </td>
                                <td class="px-4 py-3"><?= e($d['kode_prodi']) ?></td>
                                <td class="px-4 py-3">
                                    <p class="text-slate-600"><?= e($d['email']) ?></p>
                                    <p class="font-mono text-[11px] text-blue-800"><?= e($d['username'] ?: '-') ?></p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <a href="?tab=dosen&edit=<?= (int)$d['id_dosen'] ?>" class="rounded-lg border border-slate-200 px-2.5 py-1 font-semibold text-slate-700">Edit</a>
                                    <form action="?tab=dosen" method="POST" class="inline" onsubmit="return confirm('Hapus data dosen ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_dosen">
                                        <input type="hidden" name="id_dosen" value="<?= (int)$d['id_dosen'] ?>">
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
