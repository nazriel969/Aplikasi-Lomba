<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Daftar Sekolah';

$q = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');

$where = '1=1';
$params = [];
if ($q !== '')        { $where .= ' AND (s.nama_sekolah LIKE ? OR s.alamat LIKE ?)'; $params = [...$params, "%$q%", "%$q%"]; }
if ($kategori !== '') { $where .= ' AND ks.nama_kategori = ?'; $params[] = $kategori; }

$total = db()->prepare("SELECT COUNT(*) FROM sekolah s JOIN kategori_sekolah ks ON ks.id = s.kategori_sekolah_id WHERE $where");
$total->execute($params);
[$page, $perPage, $offset, $tot, $totPages, $links] = paginate((int)$total->fetchColumn(), 9, (int)($_GET['p'] ?? 1));

$stmt = db()->prepare(
    "SELECT s.*, ks.nama_kategori, (SELECT COUNT(*) FROM prestasi p JOIN siswa si ON si.id = p.siswa_id WHERE si.sekolah_id = s.id) AS jml_prestasi
     FROM sekolah s JOIN kategori_sekolah ks ON ks.id = s.kategori_sekolah_id
     WHERE $where ORDER BY jml_prestasi DESC, s.nama_sekolah ASC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$kategoriList = db()->query('SELECT nama_kategori FROM kategori_sekolah ORDER BY nama_kategori')->fetchAll(PDO::FETCH_COLUMN);
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <h1 class="h3 fw-bold">Daftar Sekolah</h1>
    <p class="mb-0 text-white-50">Sekolah peserta beserta jumlah prestasinya.</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <form class="row g-2 mb-4" method="get">
      <div class="col-md-6"><input type="search" name="q" class="form-control" placeholder="Cari nama sekolah / alamat..." value="<?= e($q) ?>"></div>
      <div class="col-md-4">
        <select name="kategori" class="form-select" onchange="this.form.submit()">
          <option value="">Semua Kategori</option>
          <?php foreach ($kategoriList as $k): ?>
            <option value="<?= e($k) ?>" <?= $kategori === $k ? 'selected' : '' ?>><?= e($k) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-grid"><button class="btn btn-blue"><i class="me-1" data-lucide="search"></i>Cari</button></div>
    </form>

    <div class="row g-3">
      <?php foreach ($rows as $s): ?>
        <div class="col-sm-6 col-lg-4">
          <a class="text-decoration-none" href="<?= url('profil-sekolah.php?id=' . $s['id']) ?>">
            <div class="card-item h-100 p-3 d-flex flex-column">
              <div class="d-flex align-items-center gap-3 mb-3">
                <?php if ($s['logo']): ?>
                  <img src="<?= upload_url($s['logo']) ?>" class="rounded-3" style="width:54px;height:54px;object-fit:cover" alt="logo">
                <?php else: ?>
                  <div class="rounded-3 bg-soft d-flex align-items-center justify-content-center" style="width:54px;height:54px;color:var(--blue)"><i class="fs-4" data-lucide="school"></i></div>
                <?php endif; ?>
                <div>
                  <h6 class="text-navy mb-0"><?= e($s['nama_sekolah']) ?></h6>
                  <small class="text-muted"><span class="chip"><?= e($s['nama_kategori']) ?></span></small>
                </div>
              </div>
              <p class="small text-muted mb-2"><i class="me-1" data-lucide="map-pin"></i><?= e(mb_strimwidth($s['alamat'] ?? '', 0, 80, '…')) ?></p>
              <div class="mt-auto d-flex justify-content-between align-items-center">
                <span class="badge bg-navy"><?= e($s['jml_prestasi']) ?> prestasi</span>
                <span class="small text-blue fw-semibold">Profil <i data-lucide="arrow-right"></i></span>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <div class="col-12 text-center text-muted py-5"><i class="fs-1 d-block mb-2" data-lucide="inbox"></i>Tidak ada sekolah ditemukan.</div>
      <?php endif; ?>
    </div>
    <?php if ($totPages > 1): ?><div class="mt-4"><?= $links ?></div><?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
