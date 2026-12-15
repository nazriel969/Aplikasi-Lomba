<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Berita';

$q = trim($_GET['q'] ?? '');
$where = "b.status='published'";
$params = [];
if ($q !== '') { $where .= ' AND (b.judul LIKE ? OR b.ringkasan LIKE ?)'; $params = ["%$q%", "%$q%"]; }

$total = db()->prepare("SELECT COUNT(*) FROM berita b WHERE $where");
$total->execute($params);
[$page, $perPage, $offset, $tot, $totPages, $links] = paginate((int)$total->fetchColumn(), 9, (int)($_GET['p'] ?? 1));

$stmt = db()->prepare("SELECT * FROM berita b WHERE $where ORDER BY b.tanggal_publikasi DESC, b.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <h1 class="h3 fw-bold">Berita</h1>
    <p class="mb-0 text-white-50">Kabar terbaru seputar lomba dan prestasi siswa.</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <form class="row g-2 mb-4" method="get">
      <div class="col-md-8"><input type="search" name="q" class="form-control" placeholder="Cari berita..." value="<?= e($q) ?>"></div>
      <div class="col-md-4 d-grid"><button class="btn btn-blue"><i class="me-1" data-lucide="search"></i>Cari</button></div>
    </form>

    <div class="row g-3">
      <?php foreach ($rows as $n): ?>
        <div class="col-sm-6 col-lg-4">
          <a class="text-decoration-none" href="<?= url('detail-berita.php?slug=' . urlencode($n['slug'])) ?>">
            <div class="card-item h-100 d-flex flex-column">
              <div class="thumb">
                <?php if ($n['gambar']): ?>
                  <img src="<?= upload_url($n['gambar']) ?>" alt="<?= e($n['judul']) ?>">
                <?php else: ?><i data-lucide="newspaper"></i><?php endif; ?>
              </div>
              <div class="p-3 d-flex flex-column flex-grow-1">
                <small class="text-muted mb-1"><i class="me-1" data-lucide="calendar"></i>
                  <?= $n['tanggal_publikasi'] ? e(date('d M Y', strtotime($n['tanggal_publikasi']))) : '' ?></small>
                <h6 class="text-navy"><?= e($n['judul']) ?></h6>
                <p class="small text-muted mb-0"><?= e(mb_strimwidth($n['ringkasan'] ?? '', 0, 110, '…')) ?></p>
                <span class="small text-blue fw-semibold mt-2">Baca selengkapnya <i data-lucide="arrow-right"></i></span>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <div class="col-12 text-center text-muted py-5"><i class="fs-1 d-block mb-2" data-lucide="inbox"></i>Belum ada berita.</div>
      <?php endif; ?>
    </div>
    <?php if ($totPages > 1): ?><div class="mt-4"><?= $links ?></div><?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
