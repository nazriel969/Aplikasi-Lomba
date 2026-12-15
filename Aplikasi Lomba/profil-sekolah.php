<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT s.*, ks.nama_kategori FROM sekolah s
     JOIN kategori_sekolah ks ON ks.id = s.kategori_sekolah_id WHERE s.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$s = $stmt->fetch();

if (!$s) {
    http_response_code(404);
    $page_title = 'Tidak Ditemukan';
    include __DIR__ . '/includes/public_header.php';
    echo '<div class="container text-center py-5"><h4 class="text-navy">Sekolah tidak ditemukan</h4>'
       . '<a class="btn btn-blue mt-2" href="' . url('sekolah.php') . '">Kembali</a></div>';
    include __DIR__ . '/includes/public_footer.php';
    exit;
}

// Statistik sekolah
$statSek = db()->prepare(
    'SELECT COUNT(p.id) AS jml,
            SUM(' . sql_poin_row('p', 'ko') . ') AS poin,
            COUNT(DISTINCT p.siswa_id) AS siswa
     FROM prestasi p
     JOIN siswa si ON si.id = p.siswa_id
     JOIN kompetisi ko ON ko.id = p.kompetisi_id
     WHERE si.sekolah_id = ?'
);
$statSek->execute([$id]);
$statSek = $statSek->fetch();

$rankList = ranking_sekolah(999);
$rankIdx  = array_search($id, array_column($rankList, 'id'));
$rankPos  = $rankIdx !== false ? $rankIdx + 1 : '-';

// Prestasi terbaru sekolah
$prestasi = db()->prepare(
    'SELECT p.*, si.nama_siswa, ko.nama_kompetisi, ko.tingkat
     FROM prestasi p
     JOIN siswa si ON si.id = p.siswa_id
     JOIN kompetisi ko ON ko.id = p.kompetisi_id
     WHERE si.sekolah_id = ?
     ORDER BY p.tahun DESC, p.created_at DESC LIMIT 10'
);
$prestasi->execute([$id]);
$prestasi = $prestasi->fetchAll();

$siswa = db()->prepare('SELECT * FROM siswa WHERE sekolah_id = ? ORDER BY nama_siswa');
$siswa->execute([$id]);
$siswa = $siswa->fetchAll();
$page_title = $s['nama_sekolah'];
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <div class="d-flex align-items-center gap-3 flex-wrap">
      <?php if ($s['logo']): ?>
        <img src="<?= upload_url($s['logo']) ?>" class="rounded-3 border border-3 border-light bg-white p-1" style="width:76px;height:76px;object-fit:contain" alt="logo">
      <?php else: ?>
        <div class="rounded-3 bg-light d-flex align-items-center justify-content-center" style="width:76px;height:76px;color:var(--navy)"><i class="fs-2" data-lucide="school"></i></div>
      <?php endif; ?>
      <div>
        <h1 class="h3 fw-bold mb-1"><?= e($s['nama_sekolah']) ?></h1>
        <span class="badge bg-light text-navy"><?= e($s['nama_kategori']) ?></span>
        <span class="badge bg-light text-navy">NPSN: <?= e($s['npsn'] ?: '-') ?></span>
      </div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3"><div class="stat-card shadow-soft"><div class="num"><?= e($statSek['jml']) ?></div><div class="lbl">Total Prestasi</div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card shadow-soft"><div class="num"><?= fmt_poin($statSek['poin']) ?></div><div class="lbl">Total Poin</div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card shadow-soft"><div class="num"><?= e($statSek['siswa']) ?></div><div class="lbl">Siswa Berprestasi</div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card shadow-soft"><div class="num"><?= e($rankPos) ?></div><div class="lbl">Peringkat Sekolah</div></div></div>
    </div>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card border-soft shadow-soft h-100">
          <div class="card-header bg-white"><h5 class="mb-0 text-navy">Prestasi Terbaru</h5></div>
          <div class="table-responsive">
            <table class="table table-hover mb-0">
              <thead><tr><th>Siswa</th><th>Kompetisi</th><th>Peringkat</th><th>Tahun</th></tr></thead>
              <tbody>
                <?php foreach ($prestasi as $p): ?>
                <tr>
                  <td><a class="text-decoration-none fw-semibold" href="<?= url('detail-prestasi.php?id=' . $p['id']) ?>"><?= e($p['nama_siswa']) ?></a></td>
                  <td><?= e($p['nama_kompetisi']) ?><br><small class="text-muted"><?= e($p['tingkat']) ?></small></td>
                  <td><span class="badge badge-juara"><?= e($p['juara']) ?></span></td>
                  <td><?= e($p['tahun']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$prestasi): ?><tr><td colspan="4" class="text-center text-muted py-4">Belum ada prestasi.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card border-soft shadow-soft mb-4">
          <div class="card-header bg-white"><h5 class="mb-0 text-navy">Profil</h5></div>
          <div class="card-body">
            <p class="mb-3" style="white-space:pre-line"><?= e($s['deskripsi']) ?: 'Belum ada deskripsi.' ?></p>
            <ul class="list-unstyled small mb-0 d-grid gap-2">
              <li><i class="me-2 text-blue" data-lucide="map-pin"></i><?= e($s['alamat']) ?></li>
              <li><i class="me-2 text-blue" data-lucide="user"></i><?= e($s['kepala_sekolah']) ?></li>
              <li><i class="me-2 text-blue" data-lucide="phone"></i><?= e($s['telepon']) ?></li>
              <li><i class="me-2 text-blue" data-lucide="mail"></i><?= e($s['email']) ?></li>
              <?php if ($s['website']): ?><li><i class="me-2 text-blue" data-lucide="globe"></i><?= e($s['website']) ?></li><?php endif; ?>
            </ul>
          </div>
        </div>
        <div class="card border-soft shadow-soft">
          <div class="card-header bg-white"><h5 class="mb-0 text-navy">Siswa (<?= count($siswa) ?>)</h5></div>
          <div class="list-group list-group-flush" style="max-height:300px;overflow:auto">
            <?php foreach ($siswa as $sw): ?>
              <div class="list-group-item small d-flex justify-content-between">
                <span><i class="me-1 text-blue" data-lucide="user"></i><?= e($sw['nama_siswa']) ?></span>
                <span class="text-muted"><?= e($sw['kelas']) ?></span>
              </div>
            <?php endforeach; ?>
            <?php if (!$siswa): ?><div class="list-group-item text-muted text-center">Belum ada data siswa.</div><?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
