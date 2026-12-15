<?php
require_once __DIR__ . '/includes/functions.php';

$slug = trim($_GET['slug'] ?? '');
$stmt = db()->prepare("SELECT * FROM berita WHERE slug = ? AND status='published' LIMIT 1");
$stmt->execute([$slug]);
$n = $stmt->fetch();

if (!$n) {
    http_response_code(404);
    $page_title = 'Tidak Ditemukan';
    include __DIR__ . '/includes/public_header.php';
    echo '<div class="container text-center py-5"><h4 class="text-navy">Berita tidak ditemukan</h4>'
       . '<a class="btn btn-blue mt-2" href="' . url('berita.php') . '">Kembali</a></div>';
    include __DIR__ . '/includes/public_footer.php';
    exit;
}
$page_title = $n['judul'];

$terkait = db()->query(
    "SELECT judul, slug FROM berita WHERE status='published' AND id <> " . (int)$n['id'] . "
     ORDER BY tanggal_publikasi DESC LIMIT 4"
)->fetchAll();
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <small class="text-white-50"><i class="me-1" data-lucide="calendar"></i>
      <?= $n['tanggal_publikasi'] ? e(date('d F Y', strtotime($n['tanggal_publikasi']))) : '' ?></small>
    <h1 class="h3 fw-bold mt-2"><?= e($n['judul']) ?></h1>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8">
        <?php if ($n['gambar']): ?>
          <img src="<?= upload_url($n['gambar']) ?>" class="w-100 rounded-3 mb-4 shadow-soft" style="max-height:420px;object-fit:cover" alt="<?= e($n['judul']) ?>">
        <?php endif; ?>
        <div class="fs-6" style="white-space:pre-line"><?= e($n['konten']) ?></div>
      </div>
      <div class="col-lg-4">
        <div class="card border-soft shadow-soft">
          <div class="card-header bg-white"><h6 class="mb-0">Berita Terkait</h6></div>
          <div class="list-group list-group-flush">
            <?php foreach ($terkait as $t): ?>
              <a class="list-group-item list-group-item-action small" href="<?= url('detail-berita.php?slug=' . urlencode($t['slug'])) ?>"><?= e($t['judul']) ?></a>
            <?php endforeach; ?>
            <?php if (!$terkait): ?><div class="list-group-item text-muted small">Belum ada berita lain.</div><?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
