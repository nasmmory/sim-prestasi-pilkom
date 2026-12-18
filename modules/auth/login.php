<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user_id']) && !empty($_SESSION['active_role'])) {
    redirect_to('/modules/dashboard/index.php');
}

$errorMessage = '';
$inputIdentifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputIdentifier = trim((string)($_POST['identifier'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $csrf = (string)($_POST['csrf_token'] ?? '');

    if (!verify_csrf($csrf)) {
        $errorMessage = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($inputIdentifier === '' || $password === '') {
        $errorMessage = 'Username/email dan kata sandi wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id_pengguna, username, email, password_hash, status_aktif
             FROM pengguna
             WHERE username = :username OR email = :email
             LIMIT 1'
        );
        $stmt->execute([
            ':username' => $inputIdentifier,
            ':email'    => $inputIdentifier,
        ]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errorMessage = 'Username/email atau kata sandi salah.';
        } elseif ($user['status_aktif'] !== 'Aktif') {
            $errorMessage = 'Akun Anda berstatus Nonaktif. Hubungi pengelola program studi.';
        } else {
            $roleStmt = $pdo->prepare(
                'SELECT pr.nama_peran
                 FROM pengguna_peran pp
                 INNER JOIN peran pr ON pp.id_peran = pr.id_peran
                 WHERE pp.id_pengguna = :id_pengguna
                 ORDER BY pr.id_peran ASC'
            );
            $roleStmt->execute([':id_pengguna' => $user['id_pengguna']]);
            $roles = $roleStmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($roles)) {
                $errorMessage = 'Akun belum memiliki peran yang terdaftar. Hubungi administrator.';
            } else {
                // Ambil profil Mahasiswa atau Dosen jika terhubung (relasi 1:1)
                $mhsStmt = $pdo->prepare(
                    'SELECT id_mahasiswa, NIM, nama_lengkap FROM mahasiswa WHERE id_pengguna = :id_pengguna LIMIT 1'
                );
                $mhsStmt->execute([':id_pengguna' => $user['id_pengguna']]);
                $mhs = $mhsStmt->fetch();

                $dsnStmt = $pdo->prepare(
                    'SELECT id_dosen, NIP, nama_lengkap FROM dosen WHERE id_pengguna = :id_pengguna LIMIT 1'
                );
                $dsnStmt->execute([':id_pengguna' => $user['id_pengguna']]);
                $dsn = $dsnStmt->fetch();

                session_regenerate_id(true);
                $_SESSION['user_id']        = (int)$user['id_pengguna'];
                $_SESSION['username']       = $user['username'];
                $_SESSION['email']          = $user['email'];
                $_SESSION['roles']          = $roles;
                $_SESSION['active_role']    = $roles[0];
                $_SESSION['id_mahasiswa']   = $mhs ? (int)$mhs['id_mahasiswa'] : null;
                $_SESSION['id_dosen']       = $dsn ? (int)$dsn['id_dosen'] : null;
                $_SESSION['nama_lengkap']   = $mhs['nama_lengkap'] ?? ($dsn['nama_lengkap'] ?? $user['username']);
                $_SESSION['identitas_kode'] = $mhs ? ('NIM ' . $mhs['NIM']) : ($dsn ? ('NIP ' . $dsn['NIP']) : $user['email']);

                set_flash('success', 'Selamat datang kembali, ' . $_SESSION['nama_lengkap'] . '!');
                redirect_to('/modules/dashboard/index.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIM-PRESTASI PILKOM UPI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
<div class="flex min-h-screen flex-col items-center justify-center px-4 py-8">
    <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <!-- Header Identitas UPI -->
        <div class="bg-blue-950 px-6 py-6 text-white">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-600 text-xs font-bold text-white shadow-sm">
                    UPI
                </span>
                <div>
                    <h1 class="text-base font-bold leading-tight">SIM-PRESTASI PILKOM</h1>
                    <p class="text-[11px] text-blue-200">Pendidikan Ilmu Komputer • FPMIPA UPI</p>
                </div>
            </div>
            <p class="mt-4 text-xs leading-relaxed text-blue-100/90">
                Sistem Informasi Manajemen Prestasi dan Kompetisi Mahasiswa. Masuk untuk mengelola pendaftaran kompetisi, tim, prestasi, dan verifikasi.
            </p>
        </div>

        <div class="p-6">
            <?php render_flash(); ?>

            <?php if ($errorMessage !== ''): ?>
                <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-xs text-red-800" role="alert">
                    <i data-lucide="alert-circle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                    <span><?= e($errorMessage) ?></span>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div>
                    <label for="identifier" class="mb-1.5 block text-xs font-semibold text-slate-700">
                        Username atau Email UPI
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <i data-lucide="user" class="h-4 w-4"></i>
                        </span>
                        <input type="text" id="identifier" name="identifier" value="<?= e($inputIdentifier) ?>" required autofocus
                               placeholder="contoh: anas.abdillah atau admin.pilkom@upi.edu"
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-900 focus:outline-none focus:ring-1 focus:ring-blue-900">
                    </div>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-700">
                        Kata Sandi
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <i data-lucide="lock" class="h-4 w-4"></i>
                        </span>
                        <input type="password" id="password" name="password" required
                               placeholder="Masukkan kata sandi"
                               class="w-full rounded-lg border border-slate-300 py-2.5 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-900 focus:outline-none focus:ring-1 focus:ring-blue-900">
                    </div>
                </div>

                <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-900 focus:ring-offset-1">
                    <i data-lucide="log-in" class="h-4 w-4"></i>
                    <span>Masuk ke Sistem</span>
                </button>
            </form>

            <!-- Referensi Akun Demo -->
            <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Akun Demo Pengujian (Password: <span class="font-mono text-slate-700">Pilkom2026!</span>)</p>
                <div class="mt-2 space-y-1.5 text-xs text-slate-600">
                    <div class="flex items-center justify-between">
                        <span>Admin / Verifikator</span>
                        <code class="rounded bg-blue-50 px-2 py-0.5 font-mono text-[11px] text-blue-800">admin.pilkom</code>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Dosen Koordinator / Verifikator</span>
                        <code class="rounded bg-blue-50 px-2 py-0.5 font-mono text-[11px] text-blue-800">yogi.prasetyo</code>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Dosen / Pimpinan Prodi</span>
                        <code class="rounded bg-blue-50 px-2 py-0.5 font-mono text-[11px] text-blue-800">nusuki.pilkom</code>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Mahasiswa (Pilkom 3A)</span>
                        <code class="rounded bg-blue-50 px-2 py-0.5 font-mono text-[11px] text-blue-800">anas.abdillah</code>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <p class="mt-5 text-center text-xs text-slate-500">
        &copy; <?= date('Y') ?> SIM-PRESTASI PILKOM — Universitas Pendidikan Indonesia
    </p>
</div>
<script>
    if (window.lucide) lucide.createIcons();
</script>
</body>
</html>
