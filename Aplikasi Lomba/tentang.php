<?php
require_once __DIR__ . '/includes/functions.php';

$stmt = db()->prepare("SELECT * FROM halaman WHERE slug='tentang' AND status='published' LIMIT 1");
$stmt->execute();
$hal = $stmt->fetch();
$page_title = 'Tentang Website';
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <h1 class="h3 fw-bold">Tentang Website</h1>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <?php if ($hal): ?>
          <div class="card border-soft shadow-soft p-4">
            <div class="d-flex align-items-center gap-3 mb-4">
              <?php $size = 64; include __DIR__ . '/includes/brand_mark.php'; ?>
              <div>
                <div class="eyebrow">Tentang Kami</div>
                <h4 class="text-navy mb-0"><?= e($hal['judul']) ?></h4>
              </div>
            </div>
            <div style="white-space:pre-line;line-height:1.9"><?= e($hal['konten']) ?></div>
          </div>
        <?php else: ?>
          <div class="card border-soft shadow-soft p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
              <?php $size = 64; include __DIR__ . '/includes/brand_mark.php'; ?>
              <h4 class="text-navy mb-0"><?= e(get_setting('nama_website')) ?></h4>
            </div>
            <p><?= e(get_setting('deskripsi')) ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
