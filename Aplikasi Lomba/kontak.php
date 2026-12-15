<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Kontak';
$setting = get_setting();

$success = false;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subjek = trim($_POST['subjek'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if ($nama === '' || $pesan === '') {
        $error = 'Nama dan pesan wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Alamat email tidak valid.';
    } elseif (mb_strlen($pesan) > 3000) {
        $error = 'Pesan maksimal 3000 karakter.';
    } else {
        try {
            $stmt = db()->prepare('INSERT INTO pesan_kontak (nama, email, subjek, pesan) VALUES (?,?,?,?)');
            $stmt->execute([$nama, $email, $subjek ?: null, $pesan]);
            $success = true;
        } catch (Exception $ex) {
            $error = 'Tabel pesan_kontak belum ada. Jalankan query berikut di phpMyAdmin (lihat database/db_kompetisi_siswa.sql):';
        }
    }
}
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <h1 class="h3 fw-bold">Kontak</h1>
    <p class="mb-0 text-white-50">Hubungi kami untuk pertanyaan seputar sistem ini.</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <div class="row g-4 justify-content-center">
      <div class="col-lg-6">
        <div class="card border-soft shadow-soft h-100">
          <div class="card-header bg-white"><h5 class="mb-0 text-navy">Informasi Kontak</h5></div>
          <div class="card-body">
            <ul class="list-unstyled d-grid gap-3 mb-0">
              <li class="d-flex gap-3">
                <div class="ic bg-soft rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-blue" style="width:44px;height:44px"><i data-lucide="map-pin"></i></div>
                <div><strong class="d-block">Alamat</strong><span class="text-muted"><?= e($setting['kontak_alamat'] ?? '-') ?></span></div>
              </li>
              <li class="d-flex gap-3">
                <div class="ic bg-soft rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-blue" style="width:44px;height:44px"><i data-lucide="mail"></i></div>
                <div><strong class="d-block">Email</strong><span class="text-muted"><?= e($setting['kontak_email'] ?? '-') ?></span></div>
              </li>
              <li class="d-flex gap-3">
                <div class="ic bg-soft rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 text-blue" style="width:44px;height:44px"><i data-lucide="phone"></i></div>
                <div><strong class="d-block">Telepon</strong><span class="text-muted"><?= e($setting['kontak_telepon'] ?? '-') ?></span></div>
              </li>
            </ul>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card border-soft shadow-soft h-100">
          <div class="card-header bg-white"><h5 class="mb-0 text-navy">Kirim Pesan</h5></div>
          <div class="card-body">
            <?php if ($success): ?>
              <div class="alert alert-success"><i class="me-1" data-lucide="circle-check"></i>Pesan berhasil terkirim! Kami akan menghubungi Anda melalui email.</div>
            <?php elseif ($error): ?>
              <div class="alert alert-danger"><i class="me-1" data-lucide="circle-alert"></i><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" novalidate>
              <div class="mb-3"><label class="form-label">Nama <span class="text-danger">*</span></label>
                <input type="text" name="nama" class="form-control" maxlength="100" required value="<?= e($_POST['nama'] ?? '') ?>"></div>
              <div class="mb-3"><label class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" maxlength="100" required value="<?= e($_POST['email'] ?? '') ?>"></div>
              <div class="mb-3"><label class="form-label">Subjek</label>
                <input type="text" name="subjek" class="form-control" maxlength="150" value="<?= e($_POST['subjek'] ?? '') ?>"></div>
              <div class="mb-3"><label class="form-label">Pesan <span class="text-danger">*</span></label>
                <textarea name="pesan" class="form-control" rows="4" maxlength="3000" required><?= e($_POST['pesan'] ?? '') ?></textarea></div>
              <button type="submit" class="btn btn-blue"><i class="me-1" data-lucide="send"></i> Kirim Pesan</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
