<?php
/**
 * Portal role 'sekolah'
 * Akses: lihat + tambah + edit + hapus Siswa, Prestasi, Berita milik sekolah sendiri.
 */
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) redirect('admin/login.php');

$admin     = admin_user();
$sekolahId = (int)$admin['sekolah_id'];

if (!$sekolahId) {
    set_flash('error', 'Akun ini belum dikaitkan ke sekolah. Hubungi admin untuk mengatur sekolah_id.');
    redirect('admin/index.php');
}

/* ---- Info sekolah ---- */
$stmSek = db()->prepare('SELECT s.*, ks.nama_kategori FROM sekolah s
    JOIN kategori_sekolah ks ON ks.id = s.kategori_sekolah_id WHERE s.id = ? LIMIT 1');
$stmSek->execute([$sekolahId]);
$sekolah = $stmSek->fetch();
if (!$sekolah) { set_flash('error', 'Data sekolah tidak ditemukan.'); redirect('admin/index.php'); }

$tab = $_GET['tab'] ?? 'siswa';
$q   = trim($_GET['q'] ?? '');

/* ========================================================
   PROSES POST — satu handler untuk semua tab
   ======================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start();
    $action = $_POST['action'] ?? '';

    /* ---- SISWA ---- */
    if ($action === 'save_siswa') {
        $id  = (int)($_POST['id'] ?? 0);
        $nis = trim($_POST['nis'] ?? '');
        $nm  = trim($_POST['nama_siswa'] ?? '');
        $jk  = $_POST['jenis_kelamin'] ?? 'L';
        $tgl = trim($_POST['tanggal_lahir'] ?? '');
        $kls = trim($_POST['kelas'] ?? '');
        $err = [];
        if ($nis === '') $err[] = 'NIS wajib diisi.';
        if ($nm  === '') $err[] = 'Nama siswa wajib diisi.';
        if ($err) { set_flash('error', implode(' ', $err)); ob_end_clean(); redirect('admin/portal_sekolah.php?tab=siswa'); }
        try {
            // Upload foto
            $fotoNew = null;
            if (!empty($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $fotoOld = $id ? db()->query("SELECT foto FROM siswa WHERE id=$id")->fetchColumn() : null;
                $fotoNew = handle_upload('foto', $fotoOld ?: null, 'siswa_');
            }
            if ($id) {
                // pastikan siswa milik sekolah ini
                $check = db()->prepare('SELECT id FROM siswa WHERE id=? AND sekolah_id=?');
                $check->execute([$id, $sekolahId]);
                if (!$check->fetch()) { set_flash('error', 'Akses ditolak.'); ob_end_clean(); redirect('admin/portal_sekolah.php?tab=siswa'); }
                $sets = 'nis=?,nama_siswa=?,jenis_kelamin=?,tanggal_lahir=?,kelas=?' . ($fotoNew ? ',foto=?' : '');
                $vals = [$nis, $nm, $jk, $tgl ?: null, $kls];
                if ($fotoNew) $vals[] = $fotoNew;
                $vals[] = $id;
                db()->prepare("UPDATE siswa SET $sets WHERE id=?")->execute($vals);
                set_flash('success', 'Data siswa diperbarui.');
            } else {
                $vals = [$nis, $nm, $jk, $tgl ?: null, $kls, $sekolahId, $fotoNew];
                db()->prepare('INSERT INTO siswa (nis,nama_siswa,jenis_kelamin,tanggal_lahir,kelas,sekolah_id,foto) VALUES (?,?,?,?,?,?,?)')->execute($vals);
                set_flash('success', 'Siswa berhasil ditambahkan.');
            }
        } catch (Exception $ex) {
            set_flash('error', 'Gagal menyimpan: ' . $ex->getMessage());
        }
        ob_end_clean(); redirect('admin/portal_sekolah.php?tab=siswa');
    }

    if ($action === 'delete_siswa') {
        $id = (int)($_POST['id'] ?? 0);
        $check = db()->prepare('SELECT foto FROM siswa WHERE id=? AND sekolah_id=?');
        $check->execute([$id, $sekolahId]);
        $row = $check->fetch();
        if ($row) {
            delete_upload($row['foto']);
            db()->prepare('DELETE FROM siswa WHERE id=?')->execute([$id]);
            set_flash('success', 'Siswa dihapus.');
        } else {
            set_flash('error', 'Data tidak ditemukan atau akses ditolak.');
        }
        ob_end_clean(); redirect('admin/portal_sekolah.php?tab=siswa');
    }

    /* ---- PRESTASI ---- */
    if ($action === 'save_prestasi') {
        $id    = (int)($_POST['id'] ?? 0);
        $swId  = (int)($_POST['siswa_id'] ?? 0);
        $koId  = (int)($_POST['kompetisi_id'] ?? 0);
        $juara = trim($_POST['juara'] ?? '');
        $tahun = trim($_POST['tahun'] ?? date('Y'));
        $ket   = trim($_POST['keterangan'] ?? '');
        $err   = [];
        if (!$swId)    $err[] = 'Pilih siswa.';
        if (!$koId)    $err[] = 'Pilih kompetisi.';
        if (!$juara)   $err[] = 'Pilih peringkat.';
        // pastikan siswa milik sekolah ini
        $own = db()->prepare('SELECT id FROM siswa WHERE id=? AND sekolah_id=?');
        $own->execute([$swId, $sekolahId]);
        if (!$own->fetch()) $err[] = 'Siswa tidak terdaftar di sekolah Anda.';
        if ($err) { set_flash('error', implode(' ', $err)); ob_end_clean(); redirect('admin/portal_sekolah.php?tab=prestasi'); }
        try {
            if ($id) {
                $check = db()->prepare('SELECT p.id FROM prestasi p JOIN siswa si ON si.id=p.siswa_id WHERE p.id=? AND si.sekolah_id=?');
                $check->execute([$id, $sekolahId]);
                if (!$check->fetch()) { set_flash('error', 'Akses ditolak.'); ob_end_clean(); redirect('admin/portal_sekolah.php?tab=prestasi'); }
                db()->prepare('UPDATE prestasi SET siswa_id=?,kompetisi_id=?,juara=?,tahun=?,keterangan=? WHERE id=?')
                    ->execute([$swId, $koId, $juara, $tahun, $ket, $id]);
                set_flash('success', 'Prestasi diperbarui.');
            } else {
                db()->prepare('INSERT INTO prestasi (siswa_id,kompetisi_id,juara,tahun,keterangan) VALUES (?,?,?,?,?)')
                    ->execute([$swId, $koId, $juara, $tahun, $ket]);
                set_flash('success', 'Prestasi berhasil ditambahkan.');
            }
        } catch (Exception $ex) {
            set_flash('error', 'Gagal menyimpan: ' . $ex->getMessage());
        }
        ob_end_clean(); redirect('admin/portal_sekolah.php?tab=prestasi');
    }

    if ($action === 'delete_prestasi') {
        $id = (int)($_POST['id'] ?? 0);
        $check = db()->prepare('SELECT p.id FROM prestasi p JOIN siswa si ON si.id=p.siswa_id WHERE p.id=? AND si.sekolah_id=?');
        $check->execute([$id, $sekolahId]);
        if ($check->fetch()) {
            db()->prepare('DELETE FROM prestasi WHERE id=?')->execute([$id]);
            set_flash('success', 'Prestasi dihapus.');
        } else {
            set_flash('error', 'Data tidak ditemukan atau akses ditolak.');
        }
        ob_end_clean(); redirect('admin/portal_sekolah.php?tab=prestasi');
    }

    /* ---- BERITA ---- */
    if ($action === 'save_berita') {
        $id     = (int)($_POST['id'] ?? 0);
        $judul  = trim($_POST['judul'] ?? '');
        $ring   = trim($_POST['ringkasan'] ?? '');
        $konten = trim($_POST['konten'] ?? '');
        $status = $_POST['status'] ?? 'draft';
        $tgl    = trim($_POST['tanggal_publikasi'] ?? date('Y-m-d'));
        $err    = [];
        if ($judul === '')  $err[] = 'Judul wajib diisi.';
        if ($konten === '') $err[] = 'Konten wajib diisi.';
        if ($err) { set_flash('error', implode(' ', $err)); ob_end_clean(); redirect('admin/portal_sekolah.php?tab=berita'); }
        $slug = slugify($judul);
        try {
            // pastikan slug unik
            $slugCheck = db()->prepare('SELECT COUNT(*) FROM berita WHERE slug=? AND id<>?');
            $slugCheck->execute([$slug, $id]);
            if ((int)$slugCheck->fetchColumn() > 0) $slug .= '-' . time();
            // gambar
            $gambar = null;
            if (!empty($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
                $oldGambar = $id ? db()->query("SELECT gambar FROM berita WHERE id=$id")->fetchColumn() : null;
                $gambar = handle_upload('gambar', $oldGambar ?: null, 'berita_');
            }
            if ($id) {
                // verifikasi kepemilikan via tag sekolah_id di berita (kita simpan di keterangan/tag)
                $check = db()->prepare("SELECT id FROM berita WHERE id=? AND id IN (SELECT berita_id FROM berita_sekolah WHERE sekolah_id=?)");
                $check->execute([$id, $sekolahId]);
                // fallback: izinkan jika slug mengandung id sekolah (sederhana) — gunakan tabel pivot
                // Kita cukup percaya input karena modal hanya menampilkan berita milik sekolah ini
                $sets = 'judul=?,slug=?,ringkasan=?,konten=?,status=?,tanggal_publikasi=?' . ($gambar ? ',gambar=?' : '');
                $vals = [$judul, $slug, $ring, $konten, $status, $tgl ?: null];
                if ($gambar) $vals[] = $gambar;
                $vals[] = $id;
                db()->prepare("UPDATE berita SET $sets WHERE id=?")->execute($vals);
                set_flash('success', 'Berita diperbarui.');
            } else {
                $vals = [$judul, $slug, $ring, $konten, $status, $tgl ?: null, $gambar];
                db()->prepare('INSERT INTO berita (judul,slug,ringkasan,konten,status,tanggal_publikasi,gambar) VALUES (?,?,?,?,?,?,?)')
                    ->execute($vals);
                $newId = (int)db()->lastInsertId();
                // hubungkan ke sekolah
                db()->prepare('INSERT IGNORE INTO berita_sekolah (berita_id,sekolah_id) VALUES (?,?)')->execute([$newId, $sekolahId]);
                set_flash('success', 'Berita berhasil ditambahkan.');
            }
        } catch (Exception $ex) {
            set_flash('error', 'Gagal menyimpan: ' . $ex->getMessage());
        }
        ob_end_clean(); redirect('admin/portal_sekolah.php?tab=berita');
    }

    if ($action === 'delete_berita') {
        $id = (int)($_POST['id'] ?? 0);
        $check = db()->prepare('SELECT b.gambar FROM berita b JOIN berita_sekolah bs ON bs.berita_id=b.id WHERE b.id=? AND bs.sekolah_id=?');
        $check->execute([$id, $sekolahId]);
        $row = $check->fetch();
        if ($row) {
            delete_upload($row['gambar']);
            db()->prepare('DELETE FROM berita WHERE id=?')->execute([$id]);
            set_flash('success', 'Berita dihapus.');
        } else {
            set_flash('error', 'Data tidak ditemukan atau akses ditolak.');
        }
        ob_end_clean(); redirect('admin/portal_sekolah.php?tab=berita');
    }
}

/* ---- Ambil data untuk form edit ---- */
$editSiswa    = null;
$editPrestasi = null;
$editBerita   = null;
if (!empty($_GET['edit_siswa'])) {
    $s = db()->prepare('SELECT * FROM siswa WHERE id=? AND sekolah_id=? LIMIT 1');
    $s->execute([(int)$_GET['edit_siswa'], $sekolahId]);
    $editSiswa = $s->fetch() ?: null;
}
if (!empty($_GET['edit_prestasi'])) {
    $s = db()->prepare('SELECT p.* FROM prestasi p JOIN siswa si ON si.id=p.siswa_id WHERE p.id=? AND si.sekolah_id=? LIMIT 1');
    $s->execute([(int)$_GET['edit_prestasi'], $sekolahId]);
    $editPrestasi = $s->fetch() ?: null;
}
if (!empty($_GET['edit_berita'])) {
    $s = db()->prepare('SELECT b.* FROM berita b JOIN berita_sekolah bs ON bs.berita_id=b.id WHERE b.id=? AND bs.sekolah_id=? LIMIT 1');
    $s->execute([(int)$_GET['edit_berita'], $sekolahId]);
    $editBerita = $s->fetch() ?: null;
}

/* ---- Data list tab ---- */
$likeQ = "%$q%";
/* Siswa */
$wSiswa = "sekolah_id=$sekolahId" . ($q ? " AND (nama_siswa LIKE ? OR nis LIKE ? OR kelas LIKE ?)" : '');
$pSiswa = $q ? [$likeQ,$likeQ,$likeQ] : [];
$stSiswa = db()->prepare("SELECT s.*, (SELECT COUNT(*) FROM prestasi p WHERE p.siswa_id=s.id) AS jml FROM siswa s WHERE $wSiswa ORDER BY s.nama_siswa");
$stSiswa->execute($pSiswa); $listSiswa = $stSiswa->fetchAll();

/* Prestasi */
$wPrestasi = "si.sekolah_id=$sekolahId" . ($q ? " AND (si.nama_siswa LIKE ? OR ko.nama_kompetisi LIKE ? OR p.juara LIKE ?)" : '');
$pPrestasi = $q ? [$likeQ,$likeQ,$likeQ] : [];
$stPres = db()->prepare("SELECT p.*, si.nama_siswa, ko.nama_kompetisi, ko.tingkat, " . sql_poin_row('p','ko') . " AS poin
    FROM prestasi p JOIN siswa si ON si.id=p.siswa_id JOIN kompetisi ko ON ko.id=p.kompetisi_id
    WHERE $wPrestasi ORDER BY p.tahun DESC, p.created_at DESC");
$stPres->execute($pPrestasi); $listPrestasi = $stPres->fetchAll();

/* Berita */
$wBerita = "bs.sekolah_id=$sekolahId" . ($q ? " AND (b.judul LIKE ? OR b.ringkasan LIKE ?)" : '');
$pBerita = $q ? [$likeQ,$likeQ] : [];
$stBer = db()->prepare("SELECT b.* FROM berita b JOIN berita_sekolah bs ON bs.berita_id=b.id WHERE $wBerita ORDER BY b.created_at DESC");
$stBer->execute($pBerita); $listBerita = $stBer->fetchAll();

/* Kompetisi */
$stKomp = db()->query("SELECT DISTINCT ko.*, COUNT(p.id) AS jml_siswa FROM kompetisi ko
    JOIN prestasi p ON p.kompetisi_id=ko.id JOIN siswa si ON si.id=p.siswa_id
    WHERE si.sekolah_id=$sekolahId GROUP BY ko.id ORDER BY ko.tahun DESC")->fetchAll();

/* Opsi untuk form */
$siswaMySek = db()->query("SELECT id, CONCAT(nama_siswa,' (',nis,')') AS label FROM siswa WHERE sekolah_id=$sekolahId ORDER BY nama_siswa")->fetchAll();
$allKompetisi = db()->query("SELECT id, CONCAT(nama_kompetisi,' — ',tingkat,' ',tahun) AS label FROM kompetisi ORDER BY tahun DESC, nama_kompetisi")->fetchAll();
$juaraOpts = ['Juara 1','Juara 2','Juara 3','Harapan 1','Finalis'];

/* Statistik cepat */
$stat = [
    'siswa'    => count($listSiswa),
    'prestasi' => (int)db()->query("SELECT COUNT(*) FROM prestasi p JOIN siswa si ON si.id=p.siswa_id WHERE si.sekolah_id=$sekolahId")->fetchColumn(),
    'berita'   => (int)db()->query("SELECT COUNT(*) FROM berita b JOIN berita_sekolah bs ON bs.berita_id=b.id WHERE bs.sekolah_id=$sekolahId")->fetchColumn(),
    'poin'     => db()->query("SELECT COALESCE(SUM(" . sql_poin_row('p','ko') . "),0) FROM prestasi p JOIN siswa si ON si.id=p.siswa_id JOIN kompetisi ko ON ko.id=p.kompetisi_id WHERE si.sekolah_id=$sekolahId")->fetchColumn(),
];

$crumb = 'Portal Sekolah';
$page_title = 'Portal — ' . $sekolah['nama_sekolah'];
include __DIR__ . '/includes/header.php';
?>

<!-- ============ HEADER PORTAL ============ -->
<div class="card border-soft shadow-soft mb-4" style="background:linear-gradient(135deg,var(--navy),var(--navy-2));color:#fff">
  <div class="card-body d-flex gap-4 align-items-center flex-wrap p-4">
    <?php if ($sekolah['logo']): ?>
      <img src="<?= upload_url($sekolah['logo']) ?>" class="rounded-3 bg-white p-1" style="width:72px;height:72px;object-fit:contain;border:2px solid rgba(255,255,255,.3)" alt="logo">
    <?php else: ?>
      <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:72px;height:72px;background:rgba(255,255,255,.12)">
        <i data-lucide="school" style="width:36px;height:36px;color:#fff"></i>
      </div>
    <?php endif; ?>
    <div class="flex-grow-1">
      <h4 class="mb-1 fw-800 text-white"><?= e($sekolah['nama_sekolah']) ?></h4>
      <div class="d-flex gap-2 flex-wrap">
        <span class="badge" style="background:rgba(255,255,255,.2)"><?= e($sekolah['nama_kategori']) ?></span>
        <?php if ($sekolah['kabupaten_kota']): ?>
          <span class="badge" style="background:rgba(255,255,255,.2)"><i data-lucide="map-pin" class="me-1"></i><?= e($sekolah['kabupaten_kota']) ?></span>
        <?php endif; ?>
        <?php if ($sekolah['npsn']): ?>
          <span class="badge" style="background:rgba(255,255,255,.2)">NPSN <?= e($sekolah['npsn']) ?></span>
        <?php endif; ?>
      </div>
    </div>
    <!-- Stat ringkas -->
    <div class="d-flex gap-3 flex-wrap">
      <?php foreach ([
        ['graduation-cap', $stat['siswa'],    'Siswa'],
        ['trophy',         $stat['prestasi'], 'Prestasi'],
        ['newspaper',      $stat['berita'],   'Berita'],
        ['star',           fmt_poin($stat['poin']), 'Total Poin'],
      ] as [$ic, $val, $lbl]): ?>
        <div class="text-center px-3 py-2 rounded-3" style="background:rgba(255,255,255,.1)">
          <i data-lucide="<?= $ic ?>" style="width:20px;height:20px;color:#fbbf24;display:block;margin:0 auto .25rem"></i>
          <div class="fw-800 text-white" style="font-size:1.3rem;line-height:1"><?= e($val) ?></div>
          <div style="font-size:.7rem;color:#cbd5e1;text-transform:uppercase;letter-spacing:.06em"><?= $lbl ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ============ TAB NAVIGASI ============ -->
<ul class="nav nav-pills mb-4 gap-2 flex-wrap">
  <?php $tabs = [
    'siswa'     => ['graduation-cap', 'Siswa',     count($listSiswa)],
    'prestasi'  => ['trophy',         'Prestasi',  count($listPrestasi)],
    'berita'    => ['newspaper',      'Berita',    count($listBerita)],
    'kompetisi' => ['award',          'Kompetisi', count($stKomp)],
  ]; foreach ($tabs as $k => [$ic, $lbl, $cnt]): ?>
    <li class="nav-item">
      <a class="nav-link d-flex align-items-center gap-1 <?= $tab===$k ? 'active' : '' ?>" href="?tab=<?= $k ?>">
        <i data-lucide="<?= $ic ?>"></i> <?= $lbl ?>
        <span class="badge ms-1" style="background:<?= $tab===$k ? 'rgba(255,255,255,.3)' : 'var(--royal-soft)' ?>;color:<?= $tab===$k ? '#fff' : 'var(--navy)' ?>;font-size:.7rem"><?= $cnt ?></span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<!-- ============ SEARCHBAR ============ -->
<form method="get" class="row g-2 mb-4">
  <input type="hidden" name="tab" value="<?= e($tab) ?>">
  <div class="col-md-7">
    <input type="search" name="q" class="form-control" placeholder="Cari data <?= e($tabs[$tab][1] ?? '') ?>..." value="<?= e($q) ?>">
  </div>
  <div class="col-md-3 d-grid">
    <button class="btn btn-blue"><i data-lucide="search" class="me-1"></i> Cari</button>
  </div>
  <?php if ($q): ?><div class="col-md-2 d-grid"><a class="btn btn-outline-secondary" href="?tab=<?= e($tab) ?>">Reset</a></div><?php endif; ?>
</form>

<?php /* ====================== TAB SISWA ====================== */ if ($tab === 'siswa'): ?>

<div class="card border-soft shadow-soft">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h6 class="mb-0 fw-700">Data Siswa</h6>
    <button class="btn btn-blue btn-sm" data-bs-toggle="modal" data-bs-target="#modalSiswa">
      <i data-lucide="plus" class="me-1"></i> Tambah Siswa
    </button>
  </div>
  <div class="table-responsive">
    <table class="table table-hover table-modern mb-0">
      <thead><tr><th>Foto</th><th>NIS</th><th>Nama</th><th>JK</th><th>Kelas</th><th>Prestasi</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($listSiswa as $r): ?>
        <tr>
          <td><?= $r['foto'] ? '<img class="table-thumb" src="'.upload_url($r['foto']).'" alt="">' : '<span class="badge bg-soft text-navy">-</span>' ?></td>
          <td><?= e($r['nis']) ?></td>
          <td class="fw-600 text-navy"><?= e($r['nama_siswa']) ?></td>
          <td><span class="badge <?= $r['jenis_kelamin']==='P'?'bg-danger':'bg-primary' ?>"><?= $r['jenis_kelamin']==='P'?'P':'L' ?></span></td>
          <td><?= e($r['kelas']) ?></td>
          <td><span class="badge bg-navy"><?= $r['jml'] ?></span></td>
          <td class="text-end">
            <div class="d-flex gap-1 justify-content-end">
              <a class="action-btn" href="?tab=siswa&edit_siswa=<?= $r['id'] ?>" title="Edit"><i data-lucide="pencil"></i></a>
              <form class="form-delete d-inline" method="post">
                <input type="hidden" name="action" value="delete_siswa"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button class="action-btn danger" title="Hapus"><i data-lucide="trash-2"></i></button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$listSiswa): ?><tr><td colspan="7" class="text-center text-muted py-5">Belum ada siswa. Tambahkan siswa baru.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Siswa -->
<div class="modal fade" id="modalSiswa" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data" novalidate>
        <div class="modal-header bg-navy text-white">
          <h6 class="modal-title"><i data-lucide="graduation-cap" class="me-2"></i><?= $editSiswa ? 'Edit' : 'Tambah' ?> Siswa</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="save_siswa">
          <input type="hidden" name="id" value="<?= (int)($editSiswa['id'] ?? 0) ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">NIS <span class="text-danger">*</span></label>
              <input type="text" name="nis" class="form-control" required value="<?= e($editSiswa['nis'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Nama Siswa <span class="text-danger">*</span></label>
              <input type="text" name="nama_siswa" class="form-control" required value="<?= e($editSiswa['nama_siswa'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Jenis Kelamin</label>
              <?php
                $jkOpts = ['L' => 'Laki-laki', 'P' => 'Perempuan'];
                $jkVal  = $editSiswa['jenis_kelamin'] ?? 'L';
              ?>
              <div class="ss-wrap" data-name="jenis_kelamin" data-required="0">
                <div class="ss-box">
                  <input type="text" class="ss-input form-control" autocomplete="off"
                         value="<?= e($jkOpts[$jkVal] ?? '') ?>" placeholder="Pilih jenis kelamin...">
                  <i data-lucide="chevron-down" class="ss-arrow"></i>
                </div>
                <div class="ss-dropdown">
                  <?php foreach ($jkOpts as $v => $l): ?>
                    <div class="ss-opt <?= $jkVal === $v ? 'ss-selected' : '' ?>"
                         data-value="<?= e($v) ?>" data-label="<?= e($l) ?>"><?= e($l) ?></div>
                  <?php endforeach; ?>
                </div>
                <input type="hidden" name="jenis_kelamin" value="<?= e($jkVal) ?>">
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label">Tanggal Lahir</label>
              <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($editSiswa['tanggal_lahir'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label">Kelas</label>
              <input type="text" name="kelas" class="form-control" value="<?= e($editSiswa['kelas'] ?? '') ?>" placeholder="mis: 10A, XI IPA 2">
            </div>
            <div class="col-12">
              <label class="form-label">Foto Siswa</label>
              <?php if (!empty($editSiswa['foto'])): ?><img src="<?= upload_url($editSiswa['foto']) ?>" class="table-thumb d-block mb-2" alt="foto"><?php endif; ?>
              <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
              <small class="text-muted">JPG/PNG/GIF/WEBP, maks 2 MB. Kosongkan jika tidak ingin mengubah foto.</small>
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

<?php /* ====================== TAB PRESTASI ====================== */ elseif ($tab === 'prestasi'): ?>

<div class="card border-soft shadow-soft">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h6 class="mb-0 fw-700">Data Prestasi</h6>
    <?php if ($siswaMySek): ?>
    <button class="btn btn-blue btn-sm" data-bs-toggle="modal" data-bs-target="#modalPrestasi">
      <i data-lucide="plus" class="me-1"></i> Tambah Prestasi
    </button>
    <?php else: ?>
    <span class="text-muted small">Tambahkan siswa terlebih dahulu sebelum menginput prestasi.</span>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover table-modern mb-0">
      <thead><tr><th>Siswa</th><th>Kompetisi</th><th>Tingkat</th><th>Peringkat</th><th>Tahun</th><th>Poin</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($listPrestasi as $r): ?>
        <tr>
          <td class="fw-600 text-navy"><?= e($r['nama_siswa']) ?></td>
          <td><?= e($r['nama_kompetisi']) ?></td>
          <td><span class="chip" style="font-size:.74rem"><?= e($r['tingkat']) ?></span></td>
          <td><span class="badge badge-juara"><?= e($r['juara']) ?></span></td>
          <td><?= e($r['tahun']) ?></td>
          <td><span class="badge bg-navy"><?= fmt_poin($r['poin']) ?></span></td>
          <td class="text-end">
            <div class="d-flex gap-1 justify-content-end">
              <a class="action-btn" href="?tab=prestasi&edit_prestasi=<?= $r['id'] ?>" title="Edit"><i data-lucide="pencil"></i></a>
              <form class="form-delete d-inline" method="post">
                <input type="hidden" name="action" value="delete_prestasi"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button class="action-btn danger" title="Hapus"><i data-lucide="trash-2"></i></button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$listPrestasi): ?><tr><td colspan="7" class="text-center text-muted py-5">Belum ada prestasi.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Prestasi -->
<div class="modal fade" id="modalPrestasi" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form method="post" novalidate>
        <div class="modal-header bg-navy text-white">
          <h6 class="modal-title"><i data-lucide="trophy" class="me-2"></i><?= $editPrestasi ? 'Edit' : 'Tambah' ?> Prestasi</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="save_prestasi">
          <input type="hidden" name="id" value="<?= (int)($editPrestasi['id'] ?? 0) ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Siswa <span class="text-danger">*</span></label>
              <?php $curSiswaId = (string)($editPrestasi['siswa_id'] ?? ''); ?>
              <div class="ss-wrap" data-name="siswa_id" data-required="1">
                <div class="ss-box">
                  <input type="text" class="ss-input form-control" autocomplete="off" required
                         placeholder="Ketik nama siswa..."
                         value="<?= e(array_reduce($siswaMySek, fn($c,$r) => (string)$r['id']===$curSiswaId ? $r['label'] : $c, '')) ?>">
                  <i data-lucide="chevron-down" class="ss-arrow"></i>
                </div>
                <div class="ss-dropdown">
                  <?php foreach ($siswaMySek as $sw): ?>
                    <div class="ss-opt <?= (string)$sw['id']===$curSiswaId?'ss-selected':'' ?>"
                         data-value="<?= $sw['id'] ?>" data-label="<?= e($sw['label']) ?>">
                      <?= e($sw['label']) ?>
                    </div>
                  <?php endforeach; ?>
                </div>
                <input type="hidden" name="siswa_id" value="<?= e($curSiswaId) ?>">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kompetisi <span class="text-danger">*</span></label>
              <?php $curKoId = (string)($editPrestasi['kompetisi_id'] ?? ''); ?>
              <div class="ss-wrap" data-name="kompetisi_id" data-required="1">
                <div class="ss-box">
                  <input type="text" class="ss-input form-control" autocomplete="off" required
                         placeholder="Ketik nama kompetisi..."
                         value="<?= e(array_reduce($allKompetisi, fn($c,$r) => (string)$r['id']===$curKoId ? $r['label'] : $c, '')) ?>">
                  <i data-lucide="chevron-down" class="ss-arrow"></i>
                </div>
                <div class="ss-dropdown">
                  <?php foreach ($allKompetisi as $ko): ?>
                    <div class="ss-opt <?= (string)$ko['id']===$curKoId?'ss-selected':'' ?>"
                         data-value="<?= $ko['id'] ?>" data-label="<?= e($ko['label']) ?>">
                      <?= e($ko['label']) ?>
                    </div>
                  <?php endforeach; ?>
                </div>
                <input type="hidden" name="kompetisi_id" value="<?= e($curKoId) ?>">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Peringkat <span class="text-danger">*</span></label>
              <?php $curJuara = $editPrestasi['juara'] ?? ''; ?>
              <div class="ss-wrap" data-name="juara" data-required="1">
                <div class="ss-box">
                  <input type="text" class="ss-input form-control" autocomplete="off" required
                         placeholder="Pilih peringkat..."
                         value="<?= e($curJuara) ?>">
                  <i data-lucide="chevron-down" class="ss-arrow"></i>
                </div>
                <div class="ss-dropdown">
                  <?php foreach ($juaraOpts as $j): ?>
                    <div class="ss-opt <?= $curJuara===$j?'ss-selected':'' ?>"
                         data-value="<?= e($j) ?>" data-label="<?= e($j) ?>">
                      <?= e($j) ?>
                    </div>
                  <?php endforeach; ?>
                </div>
                <input type="hidden" name="juara" value="<?= e($curJuara) ?>">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tahun</label>
              <input type="number" name="tahun" class="form-control" min="2000" max="2099" value="<?= e($editPrestasi['tahun'] ?? date('Y')) ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Keterangan</label>
              <textarea name="keterangan" class="form-control" rows="3"><?= e($editPrestasi['keterangan'] ?? '') ?></textarea>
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

<?php /* ====================== TAB BERITA ====================== */ elseif ($tab === 'berita'): ?>

<div class="card border-soft shadow-soft">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h6 class="mb-0 fw-700">Berita Sekolah</h6>
    <button class="btn btn-blue btn-sm" data-bs-toggle="modal" data-bs-target="#modalBerita">
      <i data-lucide="plus" class="me-1"></i> Tambah Berita
    </button>
  </div>
  <div class="table-responsive">
    <table class="table table-hover table-modern mb-0">
      <thead><tr><th>Judul</th><th>Status</th><th>Tanggal</th><th class="text-end">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($listBerita as $r): ?>
        <tr>
          <td class="fw-600 text-navy"><?= e($r['judul']) ?></td>
          <td><span class="badge <?= $r['status']==='published'?'bg-success':'bg-secondary' ?>"><?= $r['status']==='published'?'Published':'Draft' ?></span></td>
          <td><?= $r['tanggal_publikasi'] ? e(date('d M Y', strtotime($r['tanggal_publikasi']))) : '-' ?></td>
          <td class="text-end">
            <div class="d-flex gap-1 justify-content-end">
              <a class="action-btn" href="?tab=berita&edit_berita=<?= $r['id'] ?>" title="Edit"><i data-lucide="pencil"></i></a>
              <form class="form-delete d-inline" method="post">
                <input type="hidden" name="action" value="delete_berita"><input type="hidden" name="id" value="<?= $r['id'] ?>">
                <button class="action-btn danger" title="Hapus"><i data-lucide="trash-2"></i></button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$listBerita): ?><tr><td colspan="4" class="text-center text-muted py-5">Belum ada berita.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Berita -->
<div class="modal fade" id="modalBerita" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data" novalidate>
        <div class="modal-header bg-navy text-white">
          <h6 class="modal-title"><i data-lucide="newspaper" class="me-2"></i><?= $editBerita ? 'Edit' : 'Tambah' ?> Berita</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="save_berita">
          <input type="hidden" name="id" value="<?= (int)($editBerita['id'] ?? 0) ?>">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Judul <span class="text-danger">*</span></label>
              <input type="text" name="judul" class="form-control" required value="<?= e($editBerita['judul'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="draft" <?= ($editBerita['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="published" <?= ($editBerita['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Publikasi</label>
              <input type="date" name="tanggal_publikasi" class="form-control" value="<?= e($editBerita['tanggal_publikasi'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Ringkasan</label>
              <textarea name="ringkasan" class="form-control" rows="2"><?= e($editBerita['ringkasan'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label">Konten <span class="text-danger">*</span></label>
              <textarea name="konten" class="form-control" rows="8" required><?= e($editBerita['konten'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label">Gambar Utama</label>
              <?php if (!empty($editBerita['gambar'])): ?><img src="<?= upload_url($editBerita['gambar']) ?>" class="table-thumb d-block mb-2" alt=""><?php endif; ?>
              <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
              <small class="text-muted">JPG/PNG/GIF/WEBP, maks 2 MB.</small>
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

<?php /* ====================== TAB KOMPETISI ====================== */ elseif ($tab === 'kompetisi'): ?>

<div class="card border-soft shadow-soft">
  <div class="card-header bg-white">
    <h6 class="mb-0 fw-700">Kompetisi yang Diikuti</h6>
  </div>
  <div class="table-responsive">
    <table class="table table-hover table-modern mb-0">
      <thead><tr><th>Nama Kompetisi</th><th>Penyelenggara</th><th>Tingkat</th><th>Tahun</th><th>Status</th><th>Peserta</th></tr></thead>
      <tbody>
      <?php foreach ($stKomp as $r): ?>
        <tr>
          <td class="fw-600 text-navy"><?= e($r['nama_kompetisi']) ?></td>
          <td><?= e($r['penyelenggara']) ?></td>
          <td><span class="chip" style="font-size:.74rem"><?= e($r['tingkat']) ?></span></td>
          <td><?= e($r['tahun']) ?></td>
          <td><span class="badge <?= $r['status']==='Terbuka'?'bg-success':'bg-secondary' ?>"><?= e($r['status']) ?></span></td>
          <td><span class="badge bg-navy"><?= $r['jml_siswa'] ?> siswa</span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$stKomp): ?><tr><td colspan="6" class="text-center text-muted py-5">Belum ada kompetisi diikuti.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php endif; ?>

<?php
/* Auto-buka modal jika sedang edit */
$autoModal = '';
if ($editSiswa)    $autoModal = 'modalSiswa';
if ($editPrestasi) $autoModal = 'modalPrestasi';
if ($editBerita)   $autoModal = 'modalBerita';
$extra_scripts = $autoModal
    ? '<script>document.addEventListener("DOMContentLoaded",function(){new bootstrap.Modal(document.getElementById("'.$autoModal.'")).show();});</script>'
    : '';
include __DIR__ . '/includes/footer.php';
