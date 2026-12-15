<?php
/**
 * Koneksi database PDO (singleton).
 */
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES    => false,
                ]
            );
        } catch (PDOException $e) {
            // Jangan tampilkan error database kepada pengunjung
            if (session_status() === PHP_SESSION_NONE) @session_start();
            http_response_code(500);
            $isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
            $detail  = $isLocal ? ' (' . $e->getMessage() . ')' : '';
            die('<!doctype html><meta charset="utf-8"><title>Terjadi Kesalahan</title>'
                . '<div style="font-family:sans-serif;max-width:600px;margin:80px auto;text-align:center">'
                . '<h2 style="color:#1e3a8a">Aplikasi Belum Dapat Diakses</h2>'
                . '<p>Pastikan MySQL/XAMPP sudah berjalan dan database <code>db_kompetisi_siswa</code> sudah diimport.</p>'
                . '<p style="color:#888;font-size:14px">' . htmlspecialchars($detail) . '</p></div>');
        }
    }
    return $pdo;
}
