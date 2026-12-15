<?php
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) redirect('admin/login.php');
if (admin_user()['role'] !== 'admin') {
    set_flash('error', 'Hanya admin yang dapat mengelola pengguna.');
    redirect('admin/index.php');
}
$crumb = 'Kelola Pengguna';
$page_title = 'Kelola Pengguna';

/* ---- Proses POST ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $nama     = trim($_POST['nama_lengkap'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role     = $_POST['role'] ?? 'editor';
        $sekolah  = $role === 'sekolah' ? (int)($_POST['sekolah_id'] ?? 0) ?: null : null;

        $errors = [];
        if ($username === '') $errors[] = 'Username wajib diisi.';
        if ($nama === '')     $errors[] = 'Nama lengkap wajib diisi.';
        if (!$id && $password === '') $errors[] = 'Password wajib diisi untuk user baru.';
        if ($role === 'sekolah' && !$sekolah) $errors[] = 'Pilih sekolah untuk role Sekolah.';

        if (!$errors) {
            try {
                if ($id) {
                    if ($password !== '') {
                        db()->prepare('UPDATE users SET username=?,password=?,nama_lengkap=?,email=?,role=?,sekolah_id=? WHERE id=?')
                           ->execute([$username,$password,$nama,$email,$role,$sekolah,$id]);
                    } else {
                        db()->prepare('UPDATE users SET username=?,nama_lengkap=?,email=?,role=?,sekolah_id=? WHERE id=?')
                           ->execute([$username,$nama,$email,$role,$sekolah,$id]);
                    }
                    set_flash('success', 'User berhasil diperbarui.');
                } else {
                    db()->prepare('INSERT INTO users (username,password,nama_lengkap,email,role,sekolah_id) VALUES (?,?,?,?,?,?)')
                       ->execute([$username,$password,$nama,$email,$role,$sekolah]);
                    set_flash('success', 'User berhasil ditambahkan.');
                }
            } catch (Exception $e) {
                set_flash('error', 'Username sudah dipakai atau terjadi kesalahan.');
            }
        } else {
            set_flash('error', implode(' ', $errors));
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)(admin_user()['id'] ?? 0)) {
            set_flash('error', 'Tidak bisa menghapus akun sendiri.');
        } else {
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            set_flash('success', 'User dihapus.');
        }
    }
    ob_end_clean();
    redirect('admin/users.php');
}

/* ---- Edit ---- */
$editRow = null;
if (!empty($_GET['edit'])) {
    $editRow = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $editRow->execute([(int)$_GET['edit']]);
    $editRow = $editRow->fetch() ?: null;
}

/* ---- Daftar ---- */
$users = db()->query(
    'SELECT u.*, COALESCE(sk.nama_sekolah, "-") AS nama_sekolah
     FROM users u LEFT JOIN sekolah sk ON sk.id = u.sekolah_id
     ORDER BY u.role, u.nama_lengkap'
)->fetchAll();

$sekolahList = db()->query('SELECT id, nama_sekolah, kabupaten_kota FROM sekolah ORDER BY nama_sekolah')->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <div>
    <div class="eyebrow">Manajemen Akses</div>
    <h5 class="mb-0 fw-700">Kelola Pengguna</h5>
  </div>
  <button class="btn btn-blue" data-bs-toggle="modal" data-bs-target="#userModal">
    <i data-lucide="plus" class="me-1"></i> Tambah User
  </button>
</div>

<div class="card border-soft shadow-soft">
  <div class="table-responsive">
    <table class="table table-hover table-modern mb-0">
      <thead><tr>
        <th>#</th><th>Username</th><th>Nama</th><th>Role</th><th>Sekolah</th><th>Email</th><th class="text-end">Aksi</th>
      </tr></thead>
      <tbody>
      <?php foreach ($users as $i => $u): ?>
        <tr>
          <td class="text-muted"><?= $i + 1 ?></td>
          <td><strong class="text-navy"><?= e($u['username']) ?></strong></td>
          <td><?= e($u['nama_lengkap']) ?></td>
          <td>
            <?php
              $roleCls = match($u['role']) {
                'admin'   => 'bg-danger',
                'editor'  => 'bg-primary',
                'sekolah' => 'bg-success',
                default   => 'bg-secondary'
              };
            ?>
            <span class="badge <?= $roleCls ?>"><?= e(ucfirst($u['role'])) ?></span>
          </td>
          <td><?= $u['role'] === 'sekolah' ? e($u['nama_sekolah']) : '<span class="text-muted">-</span>' ?></td>
          <td class="text-muted"><?= e($u['email'] ?: '-') ?></td>
          <td class="text-end">
            <div class="d-flex gap-1 justify-content-end">
              <a class="action-btn" href="<?= url('admin/users.php?edit=' . $u['id']) ?>" title="Edit">
                <i data-lucide="pencil"></i>
              </a>
              <?php if ((int)$u['id'] !== (int)admin_user()['id']): ?>
              <form class="form-delete d-inline" method="post">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <button class="action-btn danger" title="Hapus"><i data-lucide="trash-2"></i></button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$users): ?>
        <tr><td colspan="7" class="text-center text-muted py-5">Belum ada user.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Form User -->
<div class="modal fade" id="userModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form method="post" novalidate>
        <div class="modal-header bg-navy text-white">
          <h6 class="modal-title"><i data-lucide="user" class="me-2"></i>
            <?= $editRow ? 'Edit User' : 'Tambah User' ?></h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow['id'] ?? 0) ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Username <span class="text-danger">*</span></label>
              <input type="text" name="username" class="form-control" required
                     value="<?= e($editRow['username'] ?? '') ?>" autocomplete="off">
            </div>
            <div class="col-md-6">
              <label class="form-label">Password <?= $editRow ? '(kosongkan jika tidak diubah)' : '<span class="text-danger">*</span>' ?></label>
              <input type="password" name="password" class="form-control" autocomplete="new-password"
                     <?= !$editRow ? 'required' : '' ?>>
            </div>
            <div class="col-md-6">
              <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" name="nama_lengkap" class="form-control" required
                     value="<?= e($editRow['nama_lengkap'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control"
                     value="<?= e($editRow['email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Role <span class="text-danger">*</span></label>
              <select name="role" class="form-select" id="roleSelect" required>
                <?php foreach (['admin' => 'Admin', 'editor' => 'Editor', 'sekolah' => 'Sekolah'] as $rv => $rl): ?>
                  <option value="<?= $rv ?>" <?= ($editRow['role'] ?? 'editor') === $rv ? 'selected' : '' ?>><?= $rl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6" id="sekolahField" style="display:<?= ($editRow['role'] ?? '') === 'sekolah' ? 'block' : 'none' ?>">
              <label class="form-label">Sekolah <span class="text-danger">*</span></label>
              <select name="sekolah_id" class="form-select" id="sekolahSelect">
                <option value="">-- Pilih Sekolah --</option>
                <?php foreach ($sekolahList as $sk): ?>
                  <option value="<?= $sk['id'] ?>" <?= ($editRow['sekolah_id'] ?? '') == $sk['id'] ? 'selected' : '' ?>>
                    <?= e($sk['nama_sekolah']) ?><?= $sk['kabupaten_kota'] ? ' — ' . e($sk['kabupaten_kota']) : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <div class="p-3 rounded-3 bg-soft small">
                <strong>Keterangan Role:</strong><br>
                <span class="badge bg-danger me-1">Admin</span> Akses penuh semua fitur.<br>
                <span class="badge bg-primary me-1">Editor</span> Kelola konten (berita, halaman, pengaturan), tidak dapat mengelola user.<br>
                <span class="badge bg-success me-1">Sekolah</span> Hanya melihat data siswa, prestasi, dan kompetisi sekolahnya sendiri.
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-blue"><i data-lucide="save" class="me-1"></i> Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extra_scripts  = $editRow ? '<script>document.addEventListener("DOMContentLoaded",function(){new bootstrap.Modal(document.getElementById("userModal")).show();});</script>' : '';
$extra_scripts .= '<script>
document.addEventListener("DOMContentLoaded", function(){
  var roleEl  = document.getElementById("roleSelect");
  var sField  = document.getElementById("sekolahField");
  var sSel    = document.getElementById("sekolahSelect");
  if (!roleEl) return;
  function toggleSekolah(){
    var show = roleEl.value === "sekolah";
    sField.style.display = show ? "block" : "none";
    sSel.required = show;
  }
  roleEl.addEventListener("change", toggleSekolah);
  toggleSekolah();
});
</script>';
include __DIR__ . '/includes/footer.php';
