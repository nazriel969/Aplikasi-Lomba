<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT p.*, si.nama_siswa, si.foto, si.kelas, si.nis, sk.nama_sekolah, sk.id AS sekolah_id,
            ko.nama_kompetisi, ko.tingkat, ko.penyelenggara, ko.id AS kompetisi_id
     FROM prestasi p
     JOIN siswa si ON si.id = p.siswa_id
     JOIN sekolah sk ON sk.id = si.sekolah_id
     JOIN kompetisi ko ON ko.id = p.kompetisi_id
     WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) {
    http_response_code(404);
    $page_title = 'Tidak Ditemukan';
    include __DIR__ . '/includes/public_header.php';
    echo '<div class="container text-center py-5"><h4 class="text-navy">Prestasi tidak ditemukan</h4>'
       . '<a class="btn btn-blue mt-2" href="' . url('prestasi.php') . '">Kembali</a></div>';
    include __DIR__ . '/includes/public_footer.php';
    exit;
}
$page_title = 'Prestasi ' . $p['nama_siswa'];
$poin = hitung_poin($p['tingkat'], $p['juara']);

$prestasiLain = db()->prepare(
    'SELECT p2.juara, p2.tahun, ko2.nama_kompetisi, ko2.tingkat
     FROM prestasi p2 JOIN kompetisi ko2 ON ko2.id = p2.kompetisi_id
     WHERE p2.siswa_id = ? AND p2.id <> ? ORDER BY p2.tahun DESC'
);
$prestasiLain->execute([$p['siswa_id'], $id]);
$prestasiLain = $prestasiLain->fetchAll();
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <div class="d-flex align-items-center gap-3 flex-wrap">
      <?php if ($p['foto']): ?>
        <img src="<?= upload_url($p['foto']) ?>" class="rounded-circle border border-3 border-light" style="width:84px;height:84px;object-fit:cover" alt="">
      <?php else: ?>
        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center fs-2" style="width:84px;height:84px;color:var(--navy)"><i data-lucide="user"></i></div>
      <?php endif; ?>
      <div>
        <h1 class="h3 fw-bold mb-1"><?= e($p['nama_siswa']) ?></h1>
        <div class="d-flex gap-2 flex-wrap">
          <span class="badge bg-warning text-dark"><?= e($p['juara']) ?></span>
          <span class="badge bg-light text-navy"><?= e($p['tingkat']) ?></span>
          <span class="badge bg-light text-navy"><?= e($p['tahun']) ?></span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-soft shadow-soft h-100">
          <div class="card-header bg-white"><h5 class="mb-0 text-navy">Detail Prestasi</h5></div>
          <div class="card-body">
            <h6 class="text-blue"><?= e($p['nama_kompetisi']) ?></h6>
            <p style="white-space:pre-line"><?= e($p['keterangan']) ?: 'Tidak ada keterangan tambahan.' ?></p>
            <hr>
            <div class="row small">
              <div class="col-sm-4"><span class="text-muted">Sekolah</span><br><strong><?= e($p['nama_sekolah']) ?></strong></div>
              <div class="col-sm-4"><span class="text-muted">Penyelenggara</span><br><strong><?= e($p['penyelenggara']) ?></strong></div>
              <div class="col-sm-4"><span class="text-muted">Poin</span><br><strong><span class="badge bg-navy"><?= fmt_poin($poin) ?></span></strong></div>
            </div>
          </div>
          <div class="card-footer bg-white d-flex gap-2 flex-wrap">
            <a class="btn btn-sm btn-outline-primary" href="<?= url('detail-kompetisi.php?id=' . $p['kompetisi_id']) ?>"><i class="me-1" data-lucide="award"></i>Detail Kompetisi</a>
            <a class="btn btn-sm btn-outline-primary" href="<?= url('profil-sekolah.php?id=' . $p['sekolah_id']) ?>"><i class="me-1" data-lucide="building-2"></i>Profil Sekolah</a>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card border-soft shadow-soft h-100">
          <div class="card-header bg-white"><h6 class="mb-0">Data Siswa</h6></div>
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted">NIS</span><strong><?= e($p['nis']) ?></strong></li>
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Kelas</span><strong><?= e($p['kelas']) ?></strong></li>
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Sekolah</span><strong class="text-end"><?= e($p['nama_sekolah']) ?></strong></li>
          </ul>
        </div>
        <?php if ($prestasiLain): ?>
        <div class="card border-soft shadow-soft mt-4">
          <div class="card-header bg-white"><h6 class="mb-0">Prestasi Lain Siswa Ini</h6></div>
          <div class="list-group list-group-flush">
            <?php foreach ($prestasiLain as $pl): ?>
              <div class="list-group-item small py-2">
                <span class="badge badge-juara me-1"><?= e($pl['juara']) ?></span>
                <?= e($pl['nama_kompetisi']) ?>
                <small class="text-muted">(<?= e($pl['tingkat']) ?>, <?= e($pl['tahun']) ?>)</small>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
