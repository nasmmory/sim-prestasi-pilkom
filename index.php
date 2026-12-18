<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user_id']) && !empty($_SESSION['active_role'])) {
    redirect_to('/modules/dashboard/index.php');
}

redirect_to('/modules/auth/login.php');
