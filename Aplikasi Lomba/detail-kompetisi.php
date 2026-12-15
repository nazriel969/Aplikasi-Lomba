<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM kompetisi WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$k = $stmt->fetch();
if (!$k) {
    http_response_code(404);
    $page_title = 'Tidak Ditemukan';
    include __DIR__ . '/includes/public_header.php';
    echo '<div class="container text-center py-5"><i class="text-muted" data-lucide="search" style="font-size:3rem"></i>'
       . '<h4 class="mt-3 text-navy">Kompetisi tidak ditemukan</h4>'
       . '<a class="btn btn-blue mt-2" href="' . url('kompetisi.php') . '">Kembali</a></div>';
    include __DIR__ . '/includes/public_footer.php';
    exit;
}

$prestasi = db()->prepare(
    'SELECT p.*, si.nama_siswa, sk.nama_sekolah FROM prestasi p
     JOIN siswa si ON si.id = p.siswa_id
     JOIN sekolah sk ON sk.id = si.sekolah_id
     WHERE p.kompetisi_id = ? ORDER BY p.juara, si.nama_siswa'
);
$prestasi->execute([$id]);
$prestasi = $prestasi->fetchAll();
$poin = fn($row) => hitung_poin($k['tingkat'], $row['juara']);
$page_title = $k['nama_kompetisi'];
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <div class="d-flex flex-wrap gap-2 mb-2">
      <span class="badge bg-light text-navy"><?= e($k['tingkat']) ?></span>
      <span class="badge <?= $k['status'] === 'Terbuka' ? 'bg-success' : 'bg-secondary' ?>"><?= e($k['status']) ?></span>
      <span class="badge bg-light text-navy"><?= e($k['tahun']) ?></span>
    </div>
    <h1 class="h3 fw-bold"><?= e($k['nama_kompetisi']) ?></h1>
    <p class="mb-0 text-white-50"><i class="me-1" data-lucide="id-card"></i>Penyelenggara: <?= e($k['penyelenggara']) ?></p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card border-soft shadow-soft">
          <div class="card-header bg-white"><h5 class="mb-0 text-navy">Deskripsi Kompetisi</h5></div>
          <div class="card-body">
            <?php if ($k['gambar']): ?>
              <img src="<?= upload_url($k['gambar']) ?>" class="w-100 rounded mb-3" style="max-height:300px;object-fit:cover" alt="gambar">
            <?php endif; ?>
            <p class="mb-0" style="white-space:pre-line"><?= e($k['deskripsi']) ?></p>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card border-soft shadow-soft mb-4">
          <div class="card-header bg-white"><h5 class="mb-0 text-navy">Informasi</h5></div>
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Tingkat</span><strong><?= e($k['tingkat']) ?></strong></li>
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Tahun</span><strong><?= e($k['tahun']) ?></strong></li>
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Status</span><strong><?= e($k['status']) ?></strong></li>
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Total Prestasi</span><strong><?= count($prestasi) ?></strong></li>
          </ul>
        </div>
      </div>
    </div>

    <?php if ($prestasi): ?>
    <div class="card border-soft shadow-soft mt-4">
      <div class="card-header bg-white"><h5 class="mb-0 text-navy">Pemenang &amp; Peraih Prestasi</h5></div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead><tr><th>Siswa</th><th>Sekolah</th><th>Peringkat</th><th>Poin</th></tr></thead>
          <tbody>
            <?php foreach ($prestasi as $p): ?>
            <tr>
              <td><a class="text-decoration-none fw-semibold" href="<?= url('detail-prestasi.php?id=' . $p['id']) ?>"><?= e($p['nama_siswa']) ?></a></td>
              <td><?= e($p['nama_sekolah']) ?></td>
              <td><span class="badge badge-juara"><?= e($p['juara']) ?></span></td>
              <td><span class="badge bg-navy"><?= fmt_poin($poin($p)) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
