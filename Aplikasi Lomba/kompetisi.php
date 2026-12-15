<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Daftar Kompetisi';

$tingkat = trim($_GET['tingkat'] ?? '');
$q = trim($_GET['q'] ?? '');

$where = '1=1';
$params = [];
if ($tingkat !== '') { $where .= ' AND k.tingkat = ?'; $params[] = $tingkat; }
if ($q !== '')       { $where .= ' AND (k.nama_kompetisi LIKE ? OR k.penyelenggara LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }

$total = db()->prepare("SELECT COUNT(*) FROM kompetisi k WHERE $where");
$total->execute($params);
[$page, $perPage, $offset, $tot, $totPages, $links] = paginate((int)$total->fetchColumn(), 9, (int)($_GET['p'] ?? 1));

$stmt = db()->prepare("SELECT k.* FROM kompetisi k WHERE $where ORDER BY k.tahun DESC, k.nama_kompetisi ASC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <h1 class="h3 fw-bold">Daftar Kompetisi</h1>
    <p class="mb-0 text-white-50">Temukan kompetisi yang diikuti siswa dan sekolah.</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <form class="row g-2 mb-4" method="get">
      <div class="col-md-5">
        <input type="search" name="q" class="form-control" placeholder="Cari kompetisi / penyelenggara..." value="<?= e($q) ?>">
      </div>
      <div class="col-md-4">
        <select name="tingkat" class="form-select" onchange="this.form.submit()">
          <option value="">Semua Tingkat</option>
          <?php foreach (['Kabupaten/Kota','Provinsi','Nasional','Internasional'] as $t): ?>
            <option value="<?= e($t) ?>" <?= $tingkat === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3 d-grid">
        <button class="btn btn-blue"><i class="me-1" data-lucide="search"></i>Cari</button>
      </div>
    </form>

    <div class="row g-3">
      <?php foreach ($rows as $k): ?>
        <div class="col-sm-6 col-lg-4">
          <a class="text-decoration-none" href="<?= url('detail-kompetisi.php?id=' . $k['id']) ?>">
            <div class="card-item h-100 d-flex flex-column">
              <div class="thumb">
                <?php if ($k['gambar']): ?>
                  <img src="<?= upload_url($k['gambar']) ?>" alt="<?= e($k['nama_kompetisi']) ?>">
                <?php else: ?><i data-lucide="award"></i><?php endif; ?>
              </div>
              <div class="p-3 d-flex flex-column flex-grow-1">
                <div class="d-flex gap-1 mb-2 flex-wrap">
                  <span class="badge badge-tingkat"><?= e($k['tingkat']) ?></span>
                  <span class="badge <?= $k['status'] === 'Terbuka' ? 'bg-success' : 'bg-secondary' ?>"><?= e($k['status']) ?></span>
                </div>
                <h6 class="text-navy mb-1"><?= e($k['nama_kompetisi']) ?></h6>
                <small class="text-muted mb-2"><i class="me-1" data-lucide="id-card"></i><?= e($k['penyelenggara']) ?></small>
                <p class="small text-muted mb-3"><?= e(mb_strimwidth($k['deskripsi'] ?? '', 0, 100, '…')) ?></p>
                <div class="mt-auto d-flex justify-content-between">
                  <span class="chip"><?= e($k['tahun']) ?></span>
                  <span class="small text-blue fw-semibold">Detail <i data-lucide="arrow-right"></i></span>
                </div>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <div class="col-12 text-center text-muted py-5"><i class="fs-1 d-block mb-2" data-lucide="inbox"></i>Tidak ada kompetisi ditemukan.</div>
      <?php endif; ?>
    </div>
    <?php if ($totPages > 1): ?><div class="mt-4"><?= $links ?></div><?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
