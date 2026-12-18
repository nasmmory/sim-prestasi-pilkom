<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('/modules/dashboard/index.php');
}

$csrf = (string)($_POST['csrf_token'] ?? '');
$targetRole = trim((string)($_POST['role'] ?? ''));
$userRoles = $_SESSION['roles'] ?? [];

if (!verify_csrf($csrf)) {
    set_flash('error', 'Token keamanan tidak valid saat mengganti peran.');
    redirect_to('/modules/dashboard/index.php');
}

if (!in_array($targetRole, $userRoles, true)) {
    set_flash('error', 'Peran yang dipilih tidak terdaftar pada akun Anda.');
    redirect_to('/modules/dashboard/index.php');
}

$_SESSION['active_role'] = $targetRole;
set_flash('success', 'Peran aktif berhasil diubah menjadi "' . $targetRole . '".');
redirect_to('/modules/dashboard/index.php');
