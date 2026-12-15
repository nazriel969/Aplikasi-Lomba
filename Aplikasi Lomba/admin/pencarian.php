<?php
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) redirect('admin/login.php');

$q = trim($_GET['q'] ?? '');
$hasil = ['siswa' => [], 'sekolah' => [], 'kompetisi' => [], 'prestasi' => [], 'berita' => []];

if ($q !== '') {
    $like = "%$q%";
    try {
        $hasil['siswa'] = db()->prepare(
            "SELECT s.*, sk.nama_sekolah FROM siswa s JOIN sekolah sk ON sk.id = s.sekolah_id
             WHERE s.nama_siswa LIKE ? OR s.nis LIKE ? LIMIT 10");
        $hasil['siswa']->execute([$like, $like]);
        $hasil['siswa'] = $hasil['siswa']->fetchAll();

        $hasil['sekolah'] = db()->prepare(
            "SELECT s.*, k.nama_kategori FROM sekolah s JOIN kategori_sekolah k ON k.id = s.kategori_sekolah_id
             WHERE s.nama_sekolah LIKE ? LIMIT 10");
        $hasil['sekolah']->execute([$like]);
        $hasil['sekolah'] = $hasil['sekolah']->fetchAll();

        $hasil['kompetisi'] = db()->prepare(
            "SELECT * FROM kompetisi WHERE nama_kompetisi LIKE ? OR penyelenggara LIKE ? LIMIT 10");
        $hasil['kompetisi']->execute([$like, $like]);
        $hasil['kompetisi'] = $hasil['kompetisi']->fetchAll();

        $hasil['prestasi'] = db()->prepare(
            "SELECT p.*, si.nama_siswa, ko.nama_kompetisi FROM prestasi p
             JOIN siswa si ON si.id = p.siswa_id JOIN kompetisi ko ON ko.id = p.kompetisi_id
             WHERE si.nama_siswa LIKE ? OR ko.nama_kompetisi LIKE ? LIMIT 10");
        $hasil['prestasi']->execute([$like, $like]);
        $hasil['prestasi'] = $hasil['prestasi']->fetchAll();

        $hasil['berita'] = db()->prepare("SELECT * FROM berita WHERE judul LIKE ? LIMIT 10");
        $hasil['berita']->execute([$like]);
        $hasil['berita'] = $hasil['berita']->fetchAll();
    } catch (Exception $ex) { /* diamkan */ }
}
$total = array_sum(array_map('count', $hasil));
$crumb = 'Pencarian';
?>
<?php $page_title = 'Pencarian'; include __DIR__ . '/includes/header.php'; ?>

<div class="card border-soft">
  <div class="card-body">
    <form method="get" class="row g-2">
      <div class="col-md-8">
        <input type="search" name="q" class="form-control form-control-lg" placeholder="Cari siswa, sekolah, kompetisi, prestasi, berita..."
               value="<?= e($q) ?>" autofocus>
      </div>
      <div class="col-md-4 d-grid">
        <button class="btn btn-blue btn-lg"><i class="me-1" data-lucide="search"></i> Cari</button>
      </div>
    </form>
  </div>
</div>

<?php if ($q === ''): ?>
  <div class="empty-state mt-4">
    <svg viewBox="0 0 24 24" fill="none" stroke="#c3cede" stroke-width="1.2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <h6>Mulai mengetik untuk mencari</h6>
    <p>Pencarian topbar mencakup data siswa, sekolah, kompetisi, prestasi, dan berita.</p>
  </div>
<?php elseif ($total === 0): ?>
  <div class="empty-state mt-4">
    <svg viewBox="0 0 24 24" fill="none" stroke="#c3cede" stroke-width="1.2"><circle cx="11" cy="11" r="7"/><path d="m8 8 6 6M14 8l-6 6"/></svg>
    <h6>Tidak ada hasil untuk "<?= e($q) ?>"</h6>
    <p>Coba kata kunci lain, misalnya nama siswa atau nama kompetisi.</p>
  </div>
<?php else: ?>
  <div class="d-flex align-items-center gap-2 mt-4 mb-3">
    <span class="chip"><i class="me-1" data-lucide="info"></i><?= $total ?> hasil untuk "<?= e($q) ?>"</span>
  </div>
<?php endif; ?>

<?php
$sections = [
  ['Siswa', 'siswa', 'graduation-cap', 'siswa.php', fn($r) => $r['nama_siswa'] . ' <span class="text-muted small">· ' . $r['nama_sekolah'] . '</span>'],
  ['Sekolah', 'sekolah', 'building-2', 'sekolah.php', fn($r) => $r['nama_sekolah'] . ' <span class="text-muted small">· ' . $r['nama_kategori'] . '</span>'],
  ['Kompetisi', 'kompetisi', 'award', 'kompetisi.php', fn($r) => $r['nama_kompetisi'] . ' <span class="text-muted small">· ' . $r['tingkat'] . ' ' . $r['tahun'] . '</span>'],
  ['Prestasi', 'prestasi', 'trophy', 'prestasi.php', fn($r) => $r['nama_siswa'] . ' <span class="text-muted small">· ' . $r['nama_kompetisi'] . ' — ' . $r['juara'] . '</span>'],
  ['Berita', 'berita', 'newspaper', 'berita.php', fn($r) => $r['judul'] . ' <span class="text-muted small">· ' . ($r['status'] === 'published' ? 'Published' : 'Draft') . '</span>'],
];
foreach ($sections as [$judul, $key, $icon, $edit, $render]):
    if (!$hasil[$key]) continue; ?>
    <div class="card border-soft mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="d-flex align-items-center gap-2 fw-700">
          <i data-lucide="<?= e($icon) ?>" style="width:17px;height:17px;color:var(--royal)"></i> <?= $judul ?>
          <span class="badge bg-soft text-navy" style="font-size:.68rem"><?= count($hasil[$key]) ?></span>
        </span>
        <a class="chip" href="<?= url('admin/' . $edit) ?>">Kelola <i class="ms-1" data-lucide="arrow-right" style="font-size:.7rem"></i></a>
      </div>
      <div class="list-group list-group-flush">
        <?php foreach ($hasil[$key] as $r): ?>
          <div class="list-group-item d-flex align-items-center small">
            <span class="fw-600 text-navy flex-grow-1">
              <?= $render($r) ?>
            </span>
            <a class="action-btn" href="<?= url('admin/' . $edit . '?edit=' . $r['id']) ?>" title="Edit">
              <i data-lucide="pencil" style="font-size:.8rem"></i>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
