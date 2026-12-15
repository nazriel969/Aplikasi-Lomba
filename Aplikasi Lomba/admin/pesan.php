<?php
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) redirect('admin/login.php');
$crumb = 'Pesan Masuk';

/* Aksi */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'dibaca' && $id) {
            db()->prepare("UPDATE pesan_kontak SET status='dibaca' WHERE id=?")->execute([$id]);
            set_flash('success', 'Pesan ditandai sudah dibaca.');
        } elseif ($action === 'baru' && $id) {
            db()->prepare("UPDATE pesan_kontak SET status='baru' WHERE id=?")->execute([$id]);
            set_flash('success', 'Pesan ditandai belum dibaca.');
        } elseif ($action === 'delete' && $id) {
            db()->prepare('DELETE FROM pesan_kontak WHERE id=?')->execute([$id]);
            set_flash('success', 'Pesan dihapus.');
        }
    } catch (Exception $ex) {
        set_flash('error', 'Aksi gagal dijalankan.');
    }
    redirect('admin/pesan.php' . (!empty($_POST['back_view']) ? '?view=' . $id : ''));
}

/* Cek tabel ada (mencegah fatal error bila migrasi belum dijalankan) */
$tabelAda = false;
try {
    $tabelAda = (bool)db()->query("SHOW TABLES LIKE 'pesan_kontak'")->fetchColumn();
} catch (Exception $ex) {
}

/* Detail pesan */
$view = null;
if ($tabelAda && !empty($_GET['view'])) {
    $stmt = db()->prepare('SELECT * FROM pesan_kontak WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_GET['view']]);
    $view = $stmt->fetch();
    if ($view && $view['status'] === 'baru') {
        db()->prepare("UPDATE pesan_kontak SET status='dibaca' WHERE id=?")->execute([(int)$view['id']]);
        $view['status'] = 'dibaca';
    }
}

/* Daftar + filter + cari */
$rows = []; $links = ''; $tot = 0; $q = ''; $st = ''; $baru = 0;
if ($tabelAda) {
    $q = trim($_GET['q'] ?? '');
    $st = $_GET['st'] ?? '';
    $where = '1=1';
    $params = [];
    if ($q !== '') { $where .= ' AND (nama LIKE ? OR email LIKE ? OR subjek LIKE ? OR pesan LIKE ?)'; $params = ["%$q%","%$q%","%$q%","%$q%"]; }
    if ($st !== '') { $where .= ' AND status = ?'; $params[] = $st; }

    $total = db()->prepare("SELECT COUNT(*) FROM pesan_kontak WHERE $where");
    $total->execute($params);
    [$page, $perPage, $offset, $tot, $totPages, $links] = paginate((int)$total->fetchColumn(), 10, (int)($_GET['p'] ?? 1));

    $stmt = db()->prepare("SELECT * FROM pesan_kontak WHERE $where ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $baru = (int)db()->query("SELECT COUNT(*) FROM pesan_kontak WHERE status='baru'")->fetchColumn();
}
?>
<?php $page_title = 'Pesan Masuk'; include __DIR__ . '/includes/header.php'; ?>

<?php if (!$tabelAda): ?>
  <div class="alert alert-warning d-flex align-items-center gap-2">
    <i class="fs-4" data-lucide="triangle-alert"></i>
    <div>Tabel <code>pesan_kontak</code> belum ada di database. Jalankan file
      <code>database/migrate_pesan.sql</code> melalui phpMyAdmin (tab SQL), lalu muat ulang halaman ini.</div>
  </div>
<?php endif; ?>

<?php if ($view): ?>
<!-- ============ DETAIL PESAN ============ -->
<div class="card border-soft shadow-soft mb-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h6 class="mb-0"><?= e($view['subjek'] ?: '(Tanpa subjek)') ?></h6>
    <span class="badge <?= $view['status'] === 'baru' ? 'bg-danger' : 'bg-secondary' ?>"><?= e($view['status']) ?></span>
  </div>
  <div class="card-body">
    <div class="row small mb-3">
      <div class="col-sm-4"><span class="text-muted">Dari</span><br><strong><?= e($view['nama']) ?></strong></div>
      <div class="col-sm-4"><span class="text-muted">Email</span><br><strong><?= e($view['email']) ?></strong></div>
      <div class="col-sm-4"><span class="text-muted">Waktu</span><br><strong><?= e(date('d M Y H:i', strtotime($view['created_at']))) ?></strong></div>
    </div>
    <hr>
    <div style="white-space:pre-line"><?= e($view['pesan']) ?></div>
  </div>
  <div class="card-footer bg-white d-flex gap-2 flex-wrap">
    <a href="<?= url('admin/pesan.php') ?>" class="btn btn-outline-secondary"><i class="me-1" data-lucide="arrow-left"></i>Kembali</a>
    <a href="mailto:<?= e($view['email']) ?>?subject=<?= e('Re: ' . ($view['subjek'] ?: 'Pesan Anda')) ?>" class="btn btn-blue"><i class="me-1" data-lucide="reply"></i>Balas via Email</a>
    <form class="form-delete d-inline ms-auto" method="post">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" value="<?= (int)$view['id'] ?>">
      <button class="btn btn-outline-danger"><i class="me-1" data-lucide="trash-2"></i>Hapus</button>
    </form>
  </div>
</div>

<?php else: ?>
<!-- ============ DAFTAR PESAN ============ -->
<div class="card border-soft shadow-soft">
  <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center">
    <form class="d-flex gap-2 flex-grow-1" method="get">
      <select name="st" class="form-select" style="max-width:180px" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <option value="baru" <?= $st === 'baru' ? 'selected' : '' ?>>Baru</option>
        <option value="dibaca" <?= $st === 'dibaca' ? 'selected' : '' ?>>Dibaca</option>
      </select>
      <input type="search" name="q" class="form-control" style="max-width:260px" placeholder="Cari nama / email / isi..." value="<?= e($q) ?>">
      <button class="btn btn-outline-secondary"><i data-lucide="search"></i></button>
    </form>
    <span class="badge bg-danger"><i class="me-1" data-lucide="mail"></i><?= $baru ?> belum dibaca</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>#</th><th>Nama</th><th>Email</th><th>Subjek</th><th>Waktu</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
        <?php $no = $offset; foreach ($rows as $r): $no++; ?>
        <tr class="<?= $r['status'] === 'baru' ? 'fw-semibold' : '' ?>">
          <td class="text-muted"><?= $no ?></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['email']) ?></td>
          <td><?= e(mb_strimwidth($r['subjek'] ?: '(Tanpa subjek)', 0, 40, '…')) ?></td>
          <td class="small text-muted"><?= e(date('d M Y H:i', strtotime($r['created_at']))) ?></td>
          <td>
            <span class="badge <?= $r['status'] === 'baru' ? 'bg-danger' : 'bg-secondary' ?>"><?= e($r['status']) ?></span>
          </td>
          <td class="text-end">
            <div class="d-flex gap-1 justify-content-end">
              <a class="btn btn-sm btn-outline-primary" title="Baca" href="<?= url('admin/pesan.php?view=' . $r['id']) ?>"><i data-lucide="eye"></i></a>
              <form method="post" class="d-inline">
                <input type="hidden" name="action" value="<?= $r['status'] === 'baru' ? 'dibaca' : 'baru' ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-<?= $r['status'] === 'baru' ? 'success' : 'warning' ?>" title="Tandai <?= $r['status'] === 'baru' ? 'dibaca' : 'belum dibaca' ?>">
                  <i class="bi <?= $r['status'] === 'baru' ? 'bi-check2' : 'bi-arrow-counterclockwise' ?>"></i>
                </button>
              </form>
              <form class="form-delete d-inline" method="post">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" title="Hapus"><i data-lucide="trash-2"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4"><i class="fs-4 d-block mb-2" data-lucide="inbox"></i>Tidak ada pesan.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white d-flex justify-content-between align-items-center">
    <small class="text-muted">Menampilkan <?= count($rows) ?> dari <?= number_format($tot) ?> pesan</small>
    <?= $links ?>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
