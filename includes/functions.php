<?php
declare(strict_types=1);

if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $basePath = (strpos($scriptName, '/sim-prestasi-pilkom') === 0) ? '/sim-prestasi-pilkom' : '';
    define('BASE_URL', $basePath);
}

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect ke path relatif terhadap BASE_URL.
 */
function redirect_to(string $path): void
{
    $normalized = '/' . ltrim($path, '/');
    header('Location: ' . BASE_URL . $normalized);
    exit;
}

/**
 * Simpan pesan flash sementara di session.
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus pesan flash dari session.
 */
function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Render banner notifikasi flash sesuai design system PROJECT_GUIDE.md.
 */
function render_flash(): void
{
    $flash = get_flash();
    if (!$flash) {
        return;
    }

    $isSuccess = ($flash['type'] === 'success');
    $boxClass = $isSuccess
        ? 'bg-emerald-50 border-emerald-300 text-emerald-800'
        : 'bg-red-50 border-red-300 text-red-800';
    $iconName = $isSuccess ? 'check-circle-2' : 'alert-circle';

    echo '<div class="mb-5 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm ' . $boxClass . '" role="alert">';
    echo '<i data-lucide="' . $iconName . '" class="mt-0.5 h-4 w-4 shrink-0"></i>';
    echo '<span>' . e($flash['message']) . '</span>';
    echo '</div>';
}

/**
 * Kelas warna semantic badge untuk status verifikasi & pendaftaran.
 */
function status_badge_class(?string $status): string
{
    $normalized = strtolower(trim((string)$status));

    if (in_array($normalized, ['terverifikasi', 'disetujui', 'diterima', 'aktif', 'selesai', 'selesai mengikuti', 'lolos seleksi', 'juara'], true)) {
        return 'bg-emerald-100 text-emerald-800';
    }

    if (in_array($normalized, ['pending', 'menunggu verifikasi', 'menunggu persetujuan', 'dalam peninjauan', 'diproses', 'terdaftar'], true)) {
        return 'bg-amber-100 text-amber-800';
    }

    if (in_array($normalized, ['ditolak', 'perlu revisi', 'nonaktif', 'dibatalkan', 'batal'], true)) {
        return 'bg-red-100 text-red-800';
    }

    return 'bg-blue-50 text-blue-800';
}

/**
 * Format tanggal YYYY-MM-DD (atau datetime) menjadi format Indonesia ringkas.
 */
function format_tanggal_id(?string $dateStr, bool $withTime = false): string
{
    if (empty($dateStr)) {
        return '-';
    }

    $timestamp = strtotime($dateStr);
    if ($timestamp === false) {
        return e($dateStr);
    }

    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $day = date('d', $timestamp);
    $month = $bulan[(int)date('n', $timestamp)] ?? date('M', $timestamp);
    $year = date('Y', $timestamp);

    $formatted = "{$day} {$month} {$year}";
    if ($withTime) {
        $formatted .= ' ' . date('H:i', $timestamp);
    }

    return $formatted;
}

/**
 * Generate / ambil token CSRF dari session.
 */
function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validasi token CSRF pada request POST.
 */
function verify_csrf(?string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validasi dan simpan file unggahan secara aman ke subfolder uploads/.
 *
 * @return array{nama_file: string, lokasi_file: string}
 */
function handle_secure_upload(array $file, string $subDir, array $allowedExtensions, int $maxBytes = 5242880): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah berkas. Pastikan berkas dipilih dan ukurannya sesuai.');
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        $maxMb = round($maxBytes / 1048576, 1);
        throw new RuntimeException("Ukuran berkas harus antara 1 byte hingga {$maxMb} MB.");
    }

    $originalName = basename((string)($file['name'] ?? 'file'));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        throw new RuntimeException('Format berkas tidak diizinkan. Format yang didukung: ' . implode(', ', $allowedExtensions));
    }

    $allowedMimeMap = [
        'pdf'  => ['application/pdf'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'mp4'  => ['video/mp4'],
    ];

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if (function_exists('finfo_open') && $tmpPath !== '' && is_file($tmpPath)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detectedMime = (string)finfo_file($finfo, $tmpPath);
            finfo_close($finfo);
            $validMimes = $allowedMimeMap[$ext] ?? [];
            if (!empty($validMimes) && !in_array($detectedMime, $validMimes, true)) {
                throw new RuntimeException('Tipe konten berkas tidak sesuai dengan ekstensinya.');
            }
        }
    }

    $safeDir = trim($subDir, '/\\');
    $targetDir = dirname(__DIR__) . '/uploads/' . $safeDir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Direktori unggahan tidak dapat dibuat.');
    }

    $cleanBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
    $cleanBase = trim((string)$cleanBase, '_') ?: 'berkas';
    $storedName = $cleanBase . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $targetDir . '/' . $storedName;

    if (!move_uploaded_file($tmpPath, $targetPath)) {
        throw new RuntimeException('Berkas gagal disimpan ke server.');
    }

    return [
        'nama_file'   => $originalName,
        'lokasi_file' => 'uploads/' . $safeDir . '/' . $storedName,
    ];
}
