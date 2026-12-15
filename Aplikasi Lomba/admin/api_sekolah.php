<?php
/**
 * AJAX endpoint: cari sekolah untuk live-search di form siswa.
 * Response: JSON array [{id, nama, kota}]
 */
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) { http_response_code(403); echo '[]'; exit; }

header('Content-Type: application/json; charset=utf-8');
$q = trim($_GET['q'] ?? '');
if ($q === '') { echo '[]'; exit; }

$stmt = db()->prepare(
    "SELECT s.id, s.nama_sekolah AS nama, s.kabupaten_kota AS kota, ks.nama_kategori AS kategori
     FROM sekolah s
     JOIN kategori_sekolah ks ON ks.id = s.kategori_sekolah_id
     WHERE s.nama_sekolah LIKE ? OR s.kabupaten_kota LIKE ? OR s.npsn LIKE ?
     ORDER BY s.nama_sekolah LIMIT 20"
);
$like = "%$q%";
$stmt->execute([$like, $like, $like]);
echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
