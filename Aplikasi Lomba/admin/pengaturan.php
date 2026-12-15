<?php
$page_title = 'Pengaturan Website';
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) redirect('admin/login.php');
if ((admin_user()['role'] ?? '') !== 'admin') {
    set_flash('error', 'Hanya admin yang dapat mengubah pengaturan website.');
    redirect('admin/index.php');
}
$crumb = 'Pengaturan Website';

$setting = db()->query('SELECT * FROM pengaturan_website WHERE id = 1')->fetch();
if (!$setting) {
    db()->exec("INSERT INTO pengaturan_website (id) VALUES (1)");
    $setting = db()->query('SELECT * FROM pengaturan_website WHERE id = 1')->fetch();
}
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $setting;
    $str = fn($k) => trim($_POST[$k] ?? '');
    $f['nama_website']   = $str('nama_website')   ?: 'Sistem Kompetisi Siswa';
    $f['deskripsi']      = $str('deskripsi');
    $f['footer_alamat']  = $str('footer_alamat');
    $f['footer_email']   = $str('footer_email');
    $f['footer_telepon'] = $str('footer_telepon');
    $f['footer_tentang'] = $str('footer_tentang');
    $f['kontak_alamat']  = $str('kontak_alamat');
    $f['kontak_email']   = $str('kontak_email');
    $f['kontak_telepon'] = $str('kontak_telepon');
    try {
        $logoNew = handle_upload('logo', $f['logo'] ?? null, 'logo_');
        if ($logoNew) $f['logo'] = $logoNew;
        $upd = db()->prepare("UPDATE pengaturan_website SET nama_website=?,deskripsi=?,logo=?,footer_alamat=?,footer_email=?,footer_telepon=?,footer_tentang=?,kontak_alamat=?,kontak_email=?,kontak_telepon=? WHERE id=1");
        $upd->execute([$f['nama_website'],$f['deskripsi'],$f['logo'],$f['footer_alamat'],$f['footer_email'],$f['footer_telepon'],$f['footer_tentang'],$f['kontak_alamat'],$f['kontak_email'],$f['kontak_telepon']]);
        set_flash('success', 'Pengaturan berhasil disimpan.');
        redirect('admin/pengaturan.php');
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
    $setting = $f;
}
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<?php if ($error): ?>
  <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card border-soft shadow-soft">
      <div class="card-header bg-white"><h6 class="mb-0">Informasi Website</h6></div>
      <div class="card-body">
        <form method="post" enctype="multipart/form-data" novalidate>
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">Nama Website <span class="text-danger">*</span></label>
              <input type="text" name="nama_website" class="form-control" required value="<?= e($setting['nama_website'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Logo</label>
              <?php if (!empty($setting['logo'])): ?>
                <img src="<?= upload_url($setting['logo']) ?>" class="d-block mb-2" style="max-height:60px;border-radius:8px" alt="logo">
              <?php endif; ?>
              <input type="file" name="logo" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
              <small class="text-muted">JPG/PNG/GIF/WEBP, maks 2 MB</small>
            </div>
            <div class="col-12">
              <label class="form-label">Deskripsi Singkat</label>
              <textarea name="deskripsi" class="form-control" rows="3"><?= e($setting['deskripsi'] ?? '') ?></textarea>
            </div>
            <div class="col-12"><hr class="my-1"><h6 class="text-muted mt-2">Informasi Footer</h6></div>
            <div class="col-12">
              <label class="form-label">Tentang (Footer)</label>
              <textarea name="footer_tentang" class="form-control" rows="3"><?= e($setting['footer_tentang'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Alamat</label>
              <input type="text" name="footer_alamat" class="form-control" value="<?= e($setting['footer_alamat'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Email</label>
              <input type="text" name="footer_email" class="form-control" value="<?= e($setting['footer_email'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Telepon</label>
              <input type="text" name="footer_telepon" class="form-control" value="<?= e($setting['footer_telepon'] ?? '') ?>">
            </div>
            <div class="col-12"><hr class="my-1"><h6 class="text-muted mt-2">Kontak</h6></div>
            <div class="col-md-6">
              <label class="form-label">Alamat Kontak</label>
              <input type="text" name="kontak_alamat" class="form-control" value="<?= e($setting['kontak_alamat'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Email Kontak</label>
              <input type="text" name="kontak_email" class="form-control" value="<?= e($setting['kontak_email'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Telepon Kontak</label>
              <input type="text" name="kontak_telepon" class="form-control" value="<?= e($setting['kontak_telepon'] ?? '') ?>">
            </div>
          </div>
          <div class="mt-3">
            <button class="btn btn-blue"><i class="me-1" data-lucide="save"></i> Simpan Pengaturan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-soft shadow-soft">
      <div class="card-header bg-white"><h6 class="mb-0">Panduan Pengaturan</h6></div>
      <div class="card-body small text-muted">
        <ul class="ps-3 mb-0">
          <li>Nama website tampil di navbar dan tab browser.</li>
          <li>Logo tampil di navbar dan footer website publik.</li>
          <li>Informasi footer tampil di bagian bawah setiap halaman publik.</li>
          <li>Deskripsi tampil pada meta tag halaman publik.</li>
          <li>Kontak ditampilkan di halaman Kontak publik.</li>
        </ul>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
