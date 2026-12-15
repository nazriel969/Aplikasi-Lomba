<?php
require_once __DIR__ . '/../includes/functions.php';

if (is_admin()) redirect('admin/index.php');
$setting = get_setting();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (admin_login($username, $password)) {
        set_flash('success', 'Selamat datang, ' . $_SESSION['admin']['nama'] . '!');
        // Role sekolah → portal khusus
        if ($_SESSION['admin']['role'] === 'sekolah') {
            redirect('admin/portal_sekolah.php');
        }
        redirect('admin/index.php');
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login CMS Admin — Sistem Kompetisi Siswa</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="text-center mb-4">
      <div class="d-inline-flex align-items-center justify-content-center rounded-4 mb-3"
           style="padding:10px;background:linear-gradient(135deg,rgba(29,78,216,.1),rgba(217,164,25,.12));box-shadow:var(--shadow-glow)">
        <?php $size = 56; $showTile = false; include __DIR__ . '/../includes/brand_mark.php'; ?>
      </div>
      <h4 class="mb-1 text-navy fw-800">CMS Admin</h4>
      <p class="text-muted mb-0" style="font-size:.86rem">Sistem Lomba dan Kompetisi Siswa</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger py-2 rounded-3"><i class="me-1" data-lucide="circle-alert"></i><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($f = get_flash()): ?>
      <div class="alert alert-<?= $f['type'] === 'error' ? 'danger' : $f['type'] ?> py-2 rounded-3"><?= e($f['msg']) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <div class="mb-3">
        <label class="form-label">Username</label>
        <div class="input-icon">
          <i data-lucide="user"></i>
          <input type="text" name="username" class="form-control" required
                 value="<?= e($_POST['username'] ?? '') ?>" placeholder="admin" autocomplete="username">
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="input-icon">
          <i data-lucide="lock"></i>
          <input type="password" name="password" class="form-control" required
                 placeholder="••••••••" autocomplete="current-password">
        </div>
      </div>
      <button class="btn btn-grad w-100 py-3 fw-600"><i class="me-1" data-lucide="log-in"></i> Masuk ke Dashboard</button>
    </form>

    <div class="text-center mt-4">
      <small class="text-muted">Akun demo: <code>admin</code> / <code>admin123</code></small><br>
      <a class="small" style="color:var(--royal)" href="<?= url('index.php') ?>"><i class="me-1" data-lucide="arrow-left"></i>Kembali ke website publik</a>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.462.0/dist/umd/lucide.min.js"></script>
<script src="<?= url('assets/js/main.js') ?>"></script>
<script>if (window.lucide) lucide.createIcons();</script>
</body>
</html>
