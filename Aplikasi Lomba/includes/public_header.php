<?php
/**
 * Header website publik (navbar). Set variabel $page_title sebelum include.
 */
require_once __DIR__ . '/functions.php';
$setting = get_setting();
$page_title = $page_title ?? ($setting['nama_website'] ?? 'Sistem Kompetisi Siswa');
$current = basename($_SERVER['PHP_SELF']);

$navItems = [
    'index.php'          => 'Beranda',
    'kompetisi.php'      => 'Kompetisi',
    'prestasi.php'       => 'Prestasi',
    'sekolah.php'        => 'Sekolah',
    'ranking.php'        => 'Ranking',
    'berita.php'         => 'Berita',
    'tentang.php'        => 'Tentang',
    'kontak.php'         => 'Kontak',
];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($setting['deskripsi'] ?? '') ?>">
  <title><?= e($page_title) ?> — <?= e($setting['nama_website'] ?? 'Sistem Kompetisi Siswa') ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><text y='14' font-size='14'>&#127942;</text></svg>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg pub-navbar">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('index.php') ?>">
      <?php $size = 44; include __DIR__ . '/brand_mark.php'; ?>
      <?php
        $namaPendek = 'KompetisiSiswa';
        $parts = preg_split('/\s+/', trim($setting['nama_website'] ?? ''));
        if (count($parts) >= 2) $namaPendek = $parts[0] . $parts[1];
        elseif ($parts) $namaPendek = $parts[0];
      ?>
      <span class="d-none d-md-inline-flex flex-column" style="line-height:1.15;">
        <span style="font-size:.94rem;font-weight:800;color:var(--navy);letter-spacing:-.01em"><?= e($namaPendek) ?></span>
        <span style="font-size:.64rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.08em">
          Portal Prestasi Pendidikan
        </span>
      </span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#pubNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="pubNav">
      <ul class="navbar-nav ms-auto">
        <?php foreach ($navItems as $file => $label): ?>
          <li class="nav-item">
            <a class="nav-link <?= $current === $file ? 'active' : '' ?>" href="<?= url($file) ?>"><?= e($label) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</nav>
<main>
