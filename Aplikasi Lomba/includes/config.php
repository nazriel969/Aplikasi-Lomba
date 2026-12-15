<?php
/**
 * Konfigurasi dasar aplikasi.
 * Deteksi BASE_URL otomatis agar project bisa diakses dari folder mana pun di htdocs.
 */

// ---- Konfigurasi Database ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_kompetisi_siswa');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Konfigurasi Upload ----
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// ---- BASE_URL otomatis ----
if (!defined('BASE_URL')) {
    $protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $root      = str_replace('\\', '/', dirname(__DIR__));
    $docRoot   = isset($_SERVER['CONTEXT_DOCUMENT_ROOT']) && $_SERVER['CONTEXT_DOCUMENT_ROOT'] !== ''
        ? str_replace('\\', '/', $_SERVER['CONTEXT_DOCUMENT_ROOT'])
        : (isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']) : '');
    $base      = '';
    if ($docRoot && $root !== '' && strpos($root, $docRoot) === 0) {
        $base = substr($root, strlen($docRoot));
    }
    define('BASE_URL', rtrim($protocol . '://' . $host . $base, '/'));
}

/** Bangun URL lengkap dari path relatif project */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if ($path === '') return BASE_URL . '/';
    return BASE_URL . '/' . $path;
}

/** Path file upload (untuk <img src>) */
function upload_url(string $file = ''): string
{
    return url('uploads/' . ltrim($file, '/'));
}

date_default_timezone_set('Asia/Jakarta');
