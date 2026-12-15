<?php
$page_title = 'Bobot & Kalkulasi Prestasi';
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) redirect('admin/login.php');
$crumb = 'Bobot & Kalkulasi';

/* proses update bobot */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_bobot') {
    $items = $_POST['bobot'] ?? [];
    $upd = db()->prepare('UPDATE bobot_prestasi SET bobot = ? WHERE id = ?');
    foreach ($items as $id => $val) {
        $val = max(0, (float)$val);
        $upd->execute([$val, (int)$id]);
    }
    // Tambah baru jika ada
    if (!empty($_POST['new_jenis']) && !empty($_POST['new_nama'])) {
        try {
            $ins = db()->prepare("INSERT IGNORE INTO bobot_prestasi (jenis, nama, bobot) VALUES (?,?,?)");
            $ins->execute([trim($_POST['new_jenis']), trim($_POST['new_nama']), max(0, (float)($_POST['new_bobot'] ?? 0))]);
        } catch (Exception $e) {}
    }
    set_flash('success', 'Konfigurasi bobot berhasil disimpan.');
    redirect('admin/bobot.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_bobot') {
    db()->prepare('DELETE FROM bobot_prestasi WHERE id = ?')->execute([(int)$_POST['id']]);
    set_flash('success', 'Bobot dihapus.');
    redirect('admin/bobot.php');
}

$bobots = db()->query('SELECT * FROM bobot_prestasi ORDER BY jenis, bobot DESC')->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card border-soft shadow-soft">
      <div class="card-header bg-white"><h6 class="mb-0">Konfigurasi Bobot Prestasi</h6></div>
      <div class="card-body">
        <p class="text-muted small">Poin prestasi dihitung: <strong>Bobot Juara × Bobot Tingkat</strong>. Ubah nilai bobot sesuai kebutuhan, lalu klik <em>Simpan</em>.</p>
        <form method="post">
          <input type="hidden" name="action" value="update_bobot">
          <table class="table table-sm">
            <thead><tr><th>Jenis</th><th>Nama</th><th style="width:130px">Bobot</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($bobots as $b): ?>
            <tr>
              <td><span class="badge <?= $b['jenis'] === 'tingkat' ? 'bg-primary' : 'bg-warning text-dark' ?>"><?= e($b['jenis']) ?></span></td>
              <td><?= e($b['nama']) ?></td>
              <td>
                <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                       name="bobot[<?= (int)$b['id'] ?>]" value="<?= e($b['bobot']) ?>">
              </td>
              <td>
                <form class="form-delete d-inline" method="post">
                  <input type="hidden" name="action" value="delete_bobot">
                  <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger"><i data-lucide="trash-2"></i></button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr class="table-light">
                <td>
                  <select class="form-select form-select-sm" name="new_jenis">
                    <option value="">-- Jenis --</option>
                    <option value="tingkat">tingkat</option>
                    <option value="juara">juara</option>
                  </select>
                </td>
                <td><input type="text" class="form-control form-control-sm" name="new_nama" placeholder="Nama baru"></td>
                <td><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="new_bobot" placeholder="0"></td>
                <td></td>
              </tr>
            </tfoot>
          </table>
          <button class="btn btn-blue"><i class="me-1" data-lucide="save"></i> Simpan Bobot</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-soft shadow-soft">
      <div class="card-header bg-white"><h6 class="mb-0">Ranking Sekolah (Kalkulasi Otomatis)</h6></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>#</th><th>Sekolah</th><th>Poin</th></tr></thead>
          <tbody>
          <?php $rank = ranking_sekolah(); ?>
          <?php if (!$rank): ?>
            <tr><td colspan="3" class="text-center text-muted">Belum ada data prestasi.</td></tr>
          <?php endif; ?>
          <?php foreach ($rank as $i => $r): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><?= e($r['nama_sekolah']) ?><br><small class="text-muted"><?= e($r['jumlah_prestasi']) ?> prestasi</small></td>
              <td><span class="badge bg-navy"><?= fmt_poin($r['total_poin']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
