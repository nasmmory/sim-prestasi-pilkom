<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id']) || empty($_SESSION['active_role'])) {
    set_flash('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
    redirect_to('/modules/auth/login.php');
}

/**
 * Pastikan pengguna memiliki salah satu peran yang diizinkan.
 */
function cek_role(array $allowedRoles): void
{
    $activeRole = $_SESSION['active_role'] ?? '';
    if (in_array($activeRole, $allowedRoles, true)) {
        return;
    }

    http_response_code(403);
    $page_title = 'Akses Dibatasi';
    require_once __DIR__ . '/header.php';
    require_once __DIR__ . '/sidebar.php';
    ?>
    <div class="mx-auto max-w-lg rounded-xl border border-red-200 bg-white p-6 shadow-sm">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-700">
                <i data-lucide="shield-alert" class="h-5 w-5"></i>
            </div>
            <div>
                <h2 class="text-base font-semibold text-slate-900">Akses Dibatasi (403)</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Peran aktif Anda saat ini (<span class="font-semibold text-slate-800"><?= e($activeRole) ?></span>) tidak memiliki izin untuk membuka halaman ini.
                </p>
                <div class="mt-4">
                    <a href="<?= e(BASE_URL) ?>/modules/dashboard/index.php"
                       class="inline-flex items-center gap-2 rounded-lg bg-blue-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-blue-800">
                        <i data-lucide="arrow-left" class="h-4 w-4"></i>
                        Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/footer.php';
    exit;
}
