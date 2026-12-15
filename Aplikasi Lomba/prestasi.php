<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Daftar Prestasi Siswa';

$q = trim($_GET['q'] ?? '');
$juara = trim($_GET['juara'] ?? '');
$tahun = trim($_GET['tahun'] ?? '');

$where = '1=1';
$params = [];
if ($q !== '')     { $where .= ' AND (si.nama_siswa LIKE ? OR ko.nama_kompetisi LIKE ? OR sk.nama_sekolah LIKE ?)'; $params = [...$params, "%$q%", "%$q%", "%$q%"]; }
if ($juara !== '') { $where .= ' AND p.juara = ?'; $params[] = $juara; }
if ($tahun !== '') { $where .= ' AND p.tahun = ?'; $params[] = $tahun; }

$total = db()->prepare(
    "SELECT COUNT(*) FROM prestasi p
     JOIN siswa si ON si.id = p.siswa_id
     JOIN sekolah sk ON sk.id = si.sekolah_id
     JOIN kompetisi ko ON ko.id = p.kompetisi_id WHERE $where"
);
$total->execute($params);
[$page, $perPage, $offset, $tot, $totPages, $links] = paginate((int)$total->fetchColumn(), 10, (int)($_GET['p'] ?? 1));

$stmt = db()->prepare(
    "SELECT p.id, p.juara, p.tahun, si.nama_siswa, si.foto, sk.nama_sekolah,
            ko.nama_kompetisi, ko.tingkat, " . sql_poin_row('p', 'ko') . " AS poin
     FROM prestasi p
     JOIN siswa si ON si.id = p.siswa_id
     JOIN sekolah sk ON sk.id = si.sekolah_id
     JOIN kompetisi ko ON ko.id = p.kompetisi_id
     WHERE $where ORDER BY p.tahun DESC, p.created_at DESC LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$tahunList = db()->query('SELECT DISTINCT tahun FROM prestasi ORDER BY tahun DESC')->fetchAll(PDO::FETCH_COLUMN);
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <h1 class="h3 fw-bold">Daftar Prestasi Siswa</h1>
    <p class="mb-0 text-white-50">Rekam jejak prestasi siswa dari seluruh sekolah.</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <form class="row g-2 mb-4" method="get">
      <div class="col-md-4"><input type="search" name="q" class="form-control" placeholder="Cari siswa / kompetisi / sekolah..." value="<?= e($q) ?>"></div>
      <div class="col-md-3">
        <select name="juara" class="form-select" onchange="this.form.submit()">
          <option value="">Semua Peringkat</option>
          <?php foreach (['Juara 1','Juara 2','Juara 3','Harapan 1','Finalis'] as $j): ?>
            <option value="<?= e($j) ?>" <?= $juara === $j ? 'selected' : '' ?>><?= e($j) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="tahun" class="form-select" onchange="this.form.submit()">
          <option value="">Semua Tahun</option>
          <?php foreach ($tahunList as $t): ?>
            <option value="<?= e($t) ?>" <?= $tahun === (string)$t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-grid"><button class="btn btn-blue"><i class="me-1" data-lucide="search"></i>Filter</button></div>
    </form>

    <div class="card border-soft shadow-soft">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="bg-soft"><tr>
            <th>Siswa</th><th>Sekolah</th><th>Kompetisi</th><th>Tingkat</th><th>Peringkat</th><th>Tahun</th><th>Poin</th><th></th>
          </tr></thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
              <td class="d-flex align-items-center gap-2">
                <?php if ($r['foto']): ?>
                  <img src="<?= upload_url($r['foto']) ?>" class="rounded-circle" style="width:36px;height:36px;object-fit:cover" alt="">
                <?php else: ?>
                  <span class="badge bg-soft text-navy rounded-circle p-2"><i data-lucide="user"></i></span>
                <?php endif; ?>
                <strong class="text-navy"><?= e($r['nama_siswa']) ?></strong>
              </td>
              <td><?= e($r['nama_sekolah']) ?></td>
              <td><?= e($r['nama_kompetisi']) ?></td>
              <td><small class="chip"><?= e($r['tingkat']) ?></small></td>
              <td><span class="badge badge-juara"><?= e($r['juara']) ?></span></td>
              <td><?= e($r['tahun']) ?></td>
              <td><span class="badge bg-navy"><?= fmt_poin($r['poin']) ?></span></td>
              <td><a class="btn btn-sm btn-outline-primary" href="<?= url('detail-prestasi.php?id=' . $r['id']) ?>"><i data-lucide="eye"></i></a></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-5">Tidak ada prestasi ditemukan.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php if ($totPages > 1): ?><div class="mt-4"><?= $links ?></div><?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
