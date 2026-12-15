<?php
/**
 * Header CMS: proteksi session + sidebar + topbar.
 * Hak akses per role diterapkan di sini — menu yang tidak boleh
 * diakses tidak ditampilkan, dan akses langsung via URL diblokir.
 */
require_once __DIR__ . '/../../includes/functions.php';
if (!is_admin()) redirect('admin/login.php');

$admin  = admin_user();
$role   = $admin['role'] ?? 'editor';
$curFile = basename($_SERVER['PHP_SELF']);

/* -------------------------------------------------------
   Definisi hak akses per role
   -------------------------------------------------------
   Kunci = nama file, nilai = role minimum yang boleh akses.
   'admin'  = hanya admin
   'editor' = admin + editor
   'semua'  = semua role kecuali sekolah (admin + editor)
   'sekolah'= hanya sekolah
------------------------------------------------------- */
$ACCESS = [
    'index.php'           => 'editor',   // dashboard
    'siswa.php'           => 'editor',
    'sekolah.php'         => 'editor',
    'kategori.php'        => 'editor',
    'kompetisi.php'       => 'editor',
    'prestasi.php'        => 'editor',
    'bobot.php'           => 'editor',
    'berita.php'          => 'editor',
    'halaman.php'         => 'editor',
    'pesan.php'           => 'editor',
    'pencarian.php'       => 'editor',
    'pengaturan.php'      => 'admin',    // hanya admin
    'users.php'           => 'admin',    // hanya admin
    'api_sekolah.php'     => 'editor',
    'portal_sekolah.php'  => 'sekolah',  // hanya sekolah
    'logout.php'          => 'semua',    // semua boleh logout
];

/* Periksa apakah role saat ini boleh akses halaman ini */
function role_boleh(string $role, string $minimum): bool {
    if ($minimum === 'semua')   return true;
    if ($minimum === 'sekolah') return $role === 'sekolah';
    if ($minimum === 'admin')   return $role === 'admin';
    if ($minimum === 'editor')  return in_array($role, ['admin', 'editor'], true);
    return false;
}

/* Redirect sesuai role jika akses halaman yang tidak diizinkan */
$minRole = $ACCESS[$curFile] ?? 'editor';
if (!role_boleh($role, $minRole)) {
    if ($role === 'sekolah') {
        redirect('admin/portal_sekolah.php');
    } else {
        set_flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect('admin/index.php');
    }
}

$setting = get_setting();
$page_title = $page_title ?? 'Dashboard';
$crumb      = $crumb ?? 'Dashboard';

/* -------------------------------------------------------
   Bangun menu sesuai role — hanya tampilkan yang boleh
------------------------------------------------------- */
$allMenuGroups = [
    /* ---- Admin & Editor ---- */
    'utama' => [
        'label' => 'Menu Utama',
        'items' => [
            ['index.php', 'layout-dashboard', 'Dashboard', 'editor'],
        ],
    ],
    'data' => [
        'label' => 'Data & Kalkulasi',
        'items' => [
            ['siswa.php',     'graduation-cap', 'Data Siswa',        'editor'],
            ['sekolah.php',   'building-2',     'Data Sekolah',      'editor'],
            ['kategori.php',  'tags',           'Kategori Sekolah',  'editor'],
            ['kompetisi.php', 'award',          'Kompetisi',         'editor'],
            ['prestasi.php',  'trophy',         'Prestasi',          'editor'],
            ['bobot.php',     'calculator',     'Bobot & Kalkulasi', 'editor'],
        ],
    ],
    'konten' => [
        'label' => 'Konten',
        'items' => [
            ['berita.php',  'newspaper',  'Berita',                                    'editor'],
            ['halaman.php', 'file-text',  'Halaman Website',                           'editor'],
            ['pesan.php',   'mail',       'Pesan Masuk' . pesan_baru_badge(),          'editor'],
        ],
    ],
    'sistem' => [
        'label' => 'Sistem',
        'items' => [
            ['users.php',      'users',    'Kelola Pengguna',    'admin'],
            ['pengaturan.php', 'settings', 'Pengaturan Website', 'admin'],
        ],
    ],
    /* ---- Sekolah ---- */
    'portal' => [
        'label' => 'Portal Sekolah',
        'items' => [
            ['portal_sekolah.php', 'school',          'Beranda Portal',    'sekolah'],
            ['portal_sekolah.php', 'graduation-cap',  'Siswa',             'sekolah'],
            ['portal_sekolah.php', 'trophy',          'Prestasi',          'sekolah'],
            ['portal_sekolah.php', 'newspaper',       'Berita',            'sekolah'],
            ['portal_sekolah.php', 'award',           'Kompetisi',         'sekolah'],
        ],
    ],
];

/* Menu portal sekolah pakai query string tab, bukan file berbeda */
$portalTabUrl = [
    'Beranda Portal' => url('admin/portal_sekolah.php'),
    'Siswa'          => url('admin/portal_sekolah.php?tab=siswa'),
    'Prestasi'       => url('admin/portal_sekolah.php?tab=prestasi'),
    'Berita'         => url('admin/portal_sekolah.php?tab=berita'),
    'Kompetisi'      => url('admin/portal_sekolah.php?tab=kompetisi'),
];
$portalActiveTab = $_GET['tab'] ?? 'beranda';

/* Filter per role */
$menu = [];
foreach ($allMenuGroups as $groupKey => $group) {
    $visibleItems = array_values(array_filter(
        $group['items'],
        fn($item) => role_boleh($role, $item[3])
    ));
    if ($visibleItems) {
        $menu[$groupKey] = [
            'label' => $group['label'],
            'items' => $visibleItems,
        ];
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> — CMS Admin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'><text y='14' font-size='14'>&#127942;</text></svg>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-sidebar" id="adminSidebar">
  <div class="brand">
    <span class="logo-ic"><i data-lucide="trophy"></i></span>
    <span>Kompetisi Siswa</span>
  </div>
  <nav class="nav flex-column mt-2 flex-grow-1 pb-3 scroll-thin" style="overflow-y:auto">
    <?php foreach ($menu as $groupKey => $group): ?>
      <div class="menu-label"><?= e($group['label']) ?></div>
      <?php foreach ($group['items'] as [$file, $icon, $label]): ?>
        <?php
          // Portal sekolah: gunakan URL dengan tab, aktif berdasarkan label tab
          if ($groupKey === 'portal') {
              $href      = $portalTabUrl[$label] ?? url('admin/portal_sekolah.php');
              $tabKey    = strtolower($label);
              $isActive  = ($curFile === 'portal_sekolah.php') && (
                  ($label === 'Beranda Portal' && !isset($_GET['tab'])) ||
                  ($label !== 'Beranda Portal' && ($portalActiveTab === strtolower(explode(' ', $label)[0])))
              );
          } else {
              $href     = url('admin/' . $file);
              $isActive = ($curFile === $file);
          }
          $active = $isActive ? ' active' : '';
        ?>
        <a class="nav-link<?= $active ?>" href="<?= $href ?>">
          <i data-lucide="<?= e($icon) ?>"></i>
          <span class="lbl"><?= $label ?></span>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>

  <div class="side-foot p-3 border-top" style="border-color:rgba(255,255,255,.08)!important">
    <!-- Badge role -->
    <div class="mb-2">
      <?php
        $roleCls  = match($role) { 'admin' => '#dc3545', 'editor' => '#2563eb', 'sekolah' => '#059669', default => '#64748b' };
        $roleIcon = match($role) { 'admin' => 'shield-check', 'editor' => 'pencil', 'sekolah' => 'school', default => 'user' };
      ?>
      <span class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill small"
            style="background:<?= $roleCls ?>22;color:<?= $roleCls ?>;font-weight:700;font-size:.7rem">
        <i data-lucide="<?= $roleIcon ?>" style="width:12px;height:12px"></i>
        <?= ucfirst($role) ?>
      </span>
    </div>
    <div class="d-flex align-items-center gap-2 text-white-50 small">
      <span class="admin-avatar" style="width:32px;height:32px;font-size:.72rem"><?= e(mb_substr($admin['nama'], 0, 1)) ?></span>
      <div class="flex-grow-1 min-w-0">
        <div class="text-white fw-600 text-truncate" style="font-size:.8rem"><?= e($admin['nama']) ?></div>
        <div style="font-size:.68rem">@<?= e($admin['username']) ?></div>
      </div>
    </div>
    <a href="<?= url('admin/logout.php') ?>"
       class="btn btn-sm btn-outline-light w-100 mt-2"
       style="border-radius:10px">
      <i data-lucide="log-out" class="me-1"></i>
      <span class="lbl">Logout</span>
    </a>
  </div>
</div>

<div class="admin-main">
  <div class="admin-topbar">
    <button class="btn btn-light border d-flex align-items-center justify-content-center"
            id="sidebarToggle" aria-label="Toggle menu"
            style="width:38px;height:38px;border-radius:10px">
      <i data-lucide="menu" class="fs-5"></i>
    </button>

    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <?php if ($role === 'sekolah'): ?>
          <li class="breadcrumb-item"><a href="<?= url('admin/portal_sekolah.php') ?>">Portal Sekolah</a></li>
        <?php else: ?>
          <li class="breadcrumb-item"><a href="<?= url('admin/index.php') ?>">Admin</a></li>
        <?php endif; ?>
        <li class="breadcrumb-item active" aria-current="page"><?= e($crumb) ?></li>
      </ol>
    </nav>

    <?php if ($role !== 'sekolah'): ?>
    <form class="topbar-search d-none d-lg-block ms-auto"
          method="get" action="<?= url('admin/pencarian.php') ?>">
      <i data-lucide="search"></i>
      <input type="search" name="q"
             placeholder="Cari siswa, sekolah, kompetisi..."
             value="<?= e($_GET['q'] ?? '') ?>">
    </form>
    <?php endif; ?>

    <div class="ms-auto ms-lg-0 d-flex align-items-center gap-2">
      <a href="<?= url('index.php') ?>" target="_blank"
         class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1">
        <i data-lucide="eye"></i>
        <span class="d-none d-md-inline">Lihat Website</span>
      </a>
      <div class="dropdown">
        <button class="btn p-0 border-0 bg-transparent d-flex align-items-center gap-2"
                data-bs-toggle="dropdown">
          <span class="admin-avatar"><?= e(mb_substr($admin['nama'], 0, 1)) ?></span>
          <span class="d-none d-md-inline text-start">
            <span class="d-block fw-600" style="font-size:.8rem;color:var(--ink)"><?= e($admin['nama']) ?></span>
            <span class="d-block text-muted" style="font-size:.7rem"><?= ucfirst($role) ?></span>
          </span>
          <i data-lucide="chevron-down" class="text-muted small"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:14px">
          <li><h6 class="dropdown-header"><?= e($admin['username']) ?></h6></li>
          <?php if ($role === 'admin'): ?>
          <li>
            <a class="dropdown-item" href="<?= url('admin/pengaturan.php') ?>">
              <i data-lucide="settings" class="me-2"></i>Pengaturan Website
            </a>
          </li>
          <?php endif; ?>
          <li><hr class="dropdown-divider"></li>
          <li>
            <a class="dropdown-item text-danger" href="<?= url('admin/logout.php') ?>">
              <i data-lucide="log-out" class="me-2"></i>Logout
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>

  <div class="p-3 p-lg-4 flex-grow-1">
  <?php if ($f = get_flash()): ?>
    <span id="toastData" class="d-none"><?= json_encode($f, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?></span>
  <?php endif; ?>
