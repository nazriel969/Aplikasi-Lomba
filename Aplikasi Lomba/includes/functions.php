<?php
/**
 * Fungsi bantu umum (escape, flash, setting, kalkulasi prestasi, upload, pagination).
 */
require_once __DIR__ . '/db.php';

/** Escape output HTML */
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/** Redirect HTTP */
function redirect(string $path): void
{
    if (preg_match('~^https?://~', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

/* ---------------- Flash message (session based) ---------------- */
function set_flash(string $type, string $msg): void
{
    if (session_status() === PHP_SESSION_NONE) @session_start();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function get_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) @session_start();
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/* ---------------- Pengaturan website ---------------- */
function get_setting(string $key = null)
{
    static $cache = null;
    if ($cache === null) {
        try {
            $cache = db()->query('SELECT * FROM pengaturan_website WHERE id = 1')->fetch() ?: [];
        } catch (Exception $e) {
            $cache = [];
        }
    }
    if ($key === null) return $cache;
    return $cache[$key] ?? null;
}

/** Badge jumlah pesan kontak belum dibaca (untuk sidebar admin) */
function pesan_baru_badge(): string
{
    static $n = null;
    if ($n === null) {
        try {
            $n = (int)db()->query("SELECT COUNT(*) FROM pesan_kontak WHERE status='baru'")->fetchColumn();
        } catch (Exception $e) {
            $n = 0;
        }
    }
    return $n > 0 ? ' <span class="badge bg-danger ms-1">' . $n . '</span>' : '';
}

/* ---------------- Autentikasi admin ---------------- */
function admin_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? AND password = ? AND role IN ("admin","editor","sekolah") LIMIT 1');
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch();
    if ($user) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['admin'] = [
            'id'         => $user['id'],
            'username'   => $user['username'],
            'nama'       => $user['nama_lengkap'],
            'role'       => $user['role'],
            'sekolah_id' => $user['sekolah_id'] ?? null,
        ];
        return true;
    }
    return false;
}

/** Apakah user boleh akses halaman admin umum (bukan portal sekolah) */
function is_admin_full(): bool
{
    return is_admin() && in_array(admin_user()['role'] ?? '', ['admin', 'editor'], true);
}
function is_admin(): bool
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    return !empty($_SESSION['admin']);
}
function admin_user(): ?array
{
    return is_admin() ? $_SESSION['admin'] : null;
}

/* ---------------- Slug ---------------- */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: uniqid('hal-');
}

/* ---------------- Kalkulasi prestasi (bobot dikonfigurasi admin) ---------------- */
/** Peta bobot: jenis => [nama => bobot] */
function get_bobot(): array
{
    static $b = null;
    if ($b === null) {
        $b = ['tingkat' => [], 'juara' => []];
        try {
            foreach (db()->query('SELECT jenis, nama, bobot FROM bobot_prestasi') as $row) {
                $b[$row['jenis']][$row['nama']] = (float)$row['bobot'];
            }
        } catch (Exception $e) { /* diamkan */ }
    }
    return $b;
}
/** Format tampilan poin: buang desimal bila bulat, maks 2 desimal bila pecahan */
function fmt_poin($val): string
{
    $f = (float)$val;
    // Bulat → tampilkan tanpa desimal; pecahan → maks 2 digit, buang trailing zero
    return $f == floor($f) ? number_format($f, 0, ',', '.') : rtrim(rtrim(number_format($f, 2, '.', ''), '0'), '.');
}

/** Poin prestasi = bobot juara x bobot tingkat */
function hitung_poin(string $tingkat, string $juara): float
{
    $b = get_bobot();
    $tj = $b['juara'][$juara] ?? 0;
    $tt = $b['tingkat'][$tingkat] ?? 0;
    return round($tj * $tt, 2);
}

/** SQL fragment untuk total poin AGGREGATE — hanya untuk query dengan GROUP BY */
function sql_poin(string $aliasPrestasi = 'p', string $aliasKompetisi = 'k'): string
{
    return "COALESCE(SUM(
        (SELECT bobot FROM bobot_prestasi bj WHERE bj.jenis='juara'   AND bj.nama = {$aliasPrestasi}.juara) *
        (SELECT bobot FROM bobot_prestasi bt WHERE bt.jenis='tingkat' AND bt.nama = {$aliasKompetisi}.tingkat)
    ), 0)";
}

/** SQL fragment untuk poin PER BARIS — untuk query tanpa GROUP BY */
function sql_poin_row(string $aliasPrestasi = 'p', string $aliasKompetisi = 'k'): string
{
    return "COALESCE(
        (SELECT bobot FROM bobot_prestasi bj WHERE bj.jenis='juara'   AND bj.nama = {$aliasPrestasi}.juara  LIMIT 1) *
        (SELECT bobot FROM bobot_prestasi bt WHERE bt.jenis='tingkat' AND bt.nama = {$aliasKompetisi}.tingkat LIMIT 1),
    0)";
}

/* ---------------- Statistik dashboard ---------------- */
function statistik_umum(): array
{
    $s = [];
    try {
        $s['siswa']            = (int)db()->query('SELECT COUNT(*) FROM siswa')->fetchColumn();
        $s['siswa_berprestasi'] = (int)db()->query('SELECT COUNT(DISTINCT siswa_id) FROM prestasi')->fetchColumn();
        $s['sekolah']          = (int)db()->query('SELECT COUNT(*) FROM sekolah')->fetchColumn();
        $s['kompetisi']        = (int)db()->query('SELECT COUNT(*) FROM kompetisi')->fetchColumn();
        $s['prestasi']         = (int)db()->query('SELECT COUNT(*) FROM prestasi')->fetchColumn();
        $s['berita']           = (int)db()->query("SELECT COUNT(*) FROM berita WHERE status='published'")->fetchColumn();
    } catch (Exception $e) { /* diamkan */ }
    return $s;
}

/** Jumlah prestasi per tahun untuk grafik */
function prestasi_per_tahun(): array
{
    try {
        $rows = db()->query('SELECT tahun, COUNT(*) AS jumlah FROM prestasi GROUP BY tahun ORDER BY tahun')->fetchAll();
    } catch (Exception $e) {
        return [];
    }
    $labels = $data = [];
    foreach ($rows as $r) { $labels[] = $r['tahun']; $data[] = (int)$r['jumlah']; }
    return ['labels' => $labels, 'data' => $data];
}

/** Ranking sekolah berdasarkan poin prestasi */
function ranking_sekolah(int $limit = 10): array
{
    $sql = 'SELECT sk.id, sk.nama_sekolah, ks.nama_kategori,
                   COUNT(p.id) AS jumlah_prestasi,
                   ' . sql_poin() . ' AS total_poin
            FROM sekolah sk
            JOIN kategori_sekolah ks ON ks.id = sk.kategori_sekolah_id
            JOIN siswa sw ON sw.sekolah_id = sk.id
            JOIN prestasi p ON p.siswa_id = sw.id
            JOIN kompetisi k ON k.id = p.kompetisi_id
            GROUP BY sk.id, sk.nama_sekolah, ks.nama_kategori
            ORDER BY total_poin DESC, jumlah_prestasi DESC
            LIMIT ' . (int)$limit;
    try {
        return db()->query($sql)->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

/* ---------------- Upload file gambar ---------------- */
/**
 * Proses upload gambar dari input file. Return nama file baru atau null bila kosong.
 * Melempar RuntimeException bila file tidak valid.
 */
function handle_upload(string $field, ?string $oldFile = null, string $prefix = 'img_'): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload gambar gagal. Pastikan ukuran file maksimal 2 MB.');
    }
    if ($f['size'] > MAX_UPLOAD_SIZE) {
        throw new RuntimeException('Ukuran gambar melebihi 2 MB.');
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXT, true)) {
        throw new RuntimeException('Format gambar harus JPG, PNG, GIF, atau WEBP.');
    }
    $info = @getimagesize($f['tmp_name']);
    if ($info === false) {
        throw new RuntimeException('File yang diupload bukan gambar yang valid.');
    }
    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0775, true);
    }
    $name = $prefix . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!@move_uploaded_file($f['tmp_name'], UPLOAD_DIR . DIRECTORY_SEPARATOR . $name)) {
        throw new RuntimeException('Gagal menyimpan file gambar.');
    }
    // Hapus file lama
    if ($oldFile && is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . $oldFile)) {
        @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . $oldFile);
    }
    return $name;
}

function delete_upload(?string $file): void
{
    if ($file && is_file(UPLOAD_DIR . DIRECTORY_SEPARATOR . $file)) {
        @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . $file);
    }
}

/* ---------------- Pagination ---------------- */
/**
 * Return [page, perPage, offset, total, totalPages, htmlLink]
 */
function paginate(int $total, int $perPage = 10, int $page = 1): array
{
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $totalPages);
    $qs   = $_GET;
    $html = '<nav><ul class="pagination pagination-sm justify-content-center mb-0">';
    for ($i = 1; $i <= $totalPages; $i++) {
        if ($totalPages > 7 && $i > 3 && $i < $totalPages - 1 && abs($i - $page) > 1) {
            if ($i === 4) $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
            continue;
        }
        $qs['p'] = $i;
        $active  = $i === $page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?' . e(http_build_query($qs)) . '">' . $i . '</a></li>';
    }
    $html .= '</ul></nav>';
    return [$page, $perPage, ($page - 1) * $perPage, $total, $totalPages, $html];
}
