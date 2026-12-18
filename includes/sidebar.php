<?php
declare(strict_types=1);

$activeRole = $_SESSION['active_role'] ?? 'Mahasiswa';
$roles = $_SESSION['roles'] ?? [$activeRole];
$displayName = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna');
$identityLabel = $_SESSION['identitas_kode'] ?? ($_SESSION['email'] ?? '');
$currentPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

$navGroups = [
    [
        'label' => 'Utama',
        'items' => [
            [
                'title' => 'Dashboard',
                'href'  => '/modules/dashboard/index.php',
                'icon'  => 'layout-dashboard',
                'roles' => ['Admin', 'Mahasiswa', 'Dosen Koordinator', 'Verifikator', 'Pimpinan Prodi'],
            ],
            [
                'title' => 'Katalog Kompetisi',
                'href'  => '/modules/kompetisi/index.php',
                'icon'  => 'trophy',
                'roles' => ['Admin', 'Mahasiswa', 'Dosen Koordinator', 'Verifikator', 'Pimpinan Prodi'],
            ],
        ],
    ],
    [
        'label' => 'Kompetisi & Tim',
        'items' => [
            [
                'title' => 'Pendaftaran Saya',
                'href'  => '/modules/kompetisi/pendaftaran.php',
                'icon'  => 'clipboard-check',
                'roles' => ['Mahasiswa'],
            ],
            [
                'title' => 'Tim Kompetisi',
                'href'  => '/modules/tim/index.php',
                'icon'  => 'users',
                'roles' => ['Mahasiswa', 'Admin'],
            ],
            [
                'title' => 'Kelola Kompetisi',
                'href'  => '/modules/kompetisi/kelola.php',
                'icon'  => 'calendar-cog',
                'roles' => ['Admin'],
            ],
            [
                'title' => 'Dosen Koordinator',
                'href'  => '/modules/kompetisi/koordinator.php',
                'icon'  => 'user-check',
                'roles' => ['Admin'],
            ],
            [
                'title' => 'Pemantauan Peserta',
                'href'  => '/modules/kompetisi/monitoring.php',
                'icon'  => 'activity',
                'roles' => ['Admin', 'Dosen Koordinator'],
            ],
        ],
    ],
    [
        'label' => 'Prestasi & Verifikasi',
        'items' => [
            [
                'title' => 'Hasil Kompetisi',
                'href'  => '/modules/prestasi/hasil.php',
                'icon'  => 'award',
                'roles' => ['Mahasiswa', 'Dosen Koordinator', 'Admin'],
            ],
            [
                'title' => 'Daftar Prestasi',
                'href'  => '/modules/prestasi/index.php',
                'icon'  => 'medal',
                'roles' => ['Mahasiswa', 'Dosen Koordinator', 'Admin', 'Pimpinan Prodi'],
            ],
            [
                'title' => 'Ajukan Prestasi',
                'href'  => '/modules/prestasi/ajukan.php',
                'icon'  => 'upload-cloud',
                'roles' => ['Mahasiswa'],
            ],
            [
                'title' => 'Galeri Dokumentasi',
                'href'  => '/modules/prestasi/dokumentasi.php',
                'icon'  => 'images',
                'roles' => ['Mahasiswa', 'Dosen Koordinator', 'Admin'],
            ],
            [
                'title' => 'Verifikasi Prestasi',
                'href'  => '/modules/verifikasi/index.php',
                'icon'  => 'shield-check',
                'roles' => ['Verifikator', 'Admin'],
            ],
        ],
    ],
    [
        'label' => 'Laporan & Master',
        'items' => [
            [
                'title' => 'Laporan Prestasi',
                'href'  => '/modules/laporan/index.php',
                'icon'  => 'bar-chart-3',
                'roles' => ['Admin', 'Pimpinan Prodi', 'Dosen Koordinator'],
            ],
            [
                'title' => 'Pengguna & Civitas',
                'href'  => '/modules/master/users.php',
                'icon'  => 'user-cog',
                'roles' => ['Admin'],
            ],
            [
                'title' => 'Data Referensi',
                'href'  => '/modules/master/referensi.php',
                'icon'  => 'database',
                'roles' => ['Admin'],
            ],
        ],
    ],
];
?>

<!-- Backdrop Mobile -->
<div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/50 backdrop-blur-xs lg:hidden"></div>

<!-- Sidebar Desktop & Mobile Drawer -->
<aside id="app-sidebar"
       class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-blue-950 text-slate-100 transition-transform duration-200 ease-in-out lg:translate-x-0">
    <!-- Brand UPI Pilkom -->
    <div class="flex items-center justify-between border-b border-blue-900/80 px-4 py-4">
        <a href="<?= e(BASE_URL) ?>/modules/dashboard/index.php" class="flex items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-red-600 text-xs font-bold tracking-tight text-white shadow-sm">
                UPI
            </span>
            <div>
                <p class="text-sm font-bold leading-tight text-white">SIM-PRESTASI</p>
                <p class="text-[10px] font-medium uppercase tracking-wider text-blue-200">Pilkom FPMIPA</p>
            </div>
        </a>
        <button id="sidebar-close-btn" type="button" class="rounded-lg p-1.5 text-blue-200 hover:bg-blue-900 lg:hidden" aria-label="Tutup menu">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    <!-- Profil & Multi-Role Switcher -->
    <div class="border-b border-blue-900/80 px-4 py-3.5">
        <p class="truncate text-xs font-semibold text-white"><?= e($displayName) ?></p>
        <?php if ($identityLabel !== ''): ?>
            <p class="mt-0.5 truncate font-mono text-[11px] text-blue-200"><?= e($identityLabel) ?></p>
        <?php endif; ?>

        <?php if (count($roles) > 1): ?>
            <form action="<?= e(BASE_URL) ?>/modules/auth/switch_role.php" method="POST" class="mt-2.5">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label for="role_switcher" class="block text-[10px] font-semibold uppercase tracking-wider text-blue-300">
                    Peran Aktif
                </label>
                <select id="role_switcher" name="role" onchange="this.form.submit()"
                        class="mt-1 w-full rounded-lg border border-blue-800 bg-blue-900/90 px-2.5 py-1.5 text-xs font-medium text-white focus:border-blue-400 focus:outline-none">
                    <?php foreach ($roles as $roleOption): ?>
                        <option value="<?= e($roleOption) ?>" <?= $roleOption === $activeRole ? 'selected' : '' ?>>
                            <?= e($roleOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php else: ?>
            <span class="mt-2 inline-flex items-center rounded-full bg-blue-900 px-2.5 py-0.5 text-[11px] font-medium text-blue-100">
                <?= e($activeRole) ?>
            </span>
        <?php endif; ?>
    </div>

    <!-- Navigasi -->
    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
        <?php foreach ($navGroups as $group): ?>
            <?php
            $visibleItems = array_filter($group['items'], static function (array $item) use ($activeRole): bool {
                return in_array($activeRole, $item['roles'], true);
            });
            if (empty($visibleItems)) {
                continue;
            }
            ?>
            <div>
                <p class="mb-1.5 px-3 text-[10px] font-semibold uppercase tracking-wider text-blue-300/80">
                    <?= e($group['label']) ?>
                </p>
                <ul class="space-y-1">
                    <?php foreach ($visibleItems as $item): ?>
                        <?php
                        $isActive = (substr($currentPath, -strlen($item['href'])) === $item['href']);
                        $linkClass = $isActive
                            ? 'bg-blue-900 text-white shadow-xs'
                            : 'text-blue-100/85 hover:bg-blue-900/60 hover:text-white';
                        ?>
                        <li>
                            <a href="<?= e(BASE_URL . $item['href']) ?>"
                               class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-xs font-medium transition <?= $linkClass ?>">
                                <i data-lucide="<?= e($item['icon']) ?>" class="h-4 w-4 shrink-0"></i>
                                <span><?= e($item['title']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </nav>

    <!-- Logout -->
    <div class="border-t border-blue-900/80 p-3">
        <a href="<?= e(BASE_URL) ?>/modules/auth/logout.php"
           class="flex w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
            <i data-lucide="log-out" class="h-4 w-4"></i>
            <span>Keluar</span>
        </a>
    </div>
</aside>

<!-- Area Konten Utama -->
<div class="flex min-h-screen flex-1 flex-col lg:pl-64">
    <!-- Topbar -->
    <header class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur-xs sm:px-6">
        <div class="flex items-center gap-3">
            <button id="sidebar-open-btn" type="button"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                    aria-label="Buka menu">
                <i data-lucide="menu" class="h-5 w-5"></i>
            </button>
            <div>
                <h1 class="text-base font-semibold text-slate-900 sm:text-lg"><?= e($page_title ?? 'Dashboard') ?></h1>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <span class="hidden rounded-full bg-blue-50 px-2.5 py-1 font-mono text-[11px] font-medium text-blue-800 sm:inline-flex">
                <?= e($activeRole) ?>
            </span>
        </div>
    </header>

    <main class="flex-1 p-4 sm:p-6">
        <?php render_flash(); ?>
