<?php
$crumb = 'Dashboard';
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) redirect('admin/login.php');

$stat   = statistik_umum();
$chart  = prestasi_per_tahun();
$rank   = ranking_sekolah(5);
$latestPrestasi = db()->query(
    'SELECT p.juara, p.tahun, si.nama_siswa, sk.nama_sekolah, ko.nama_kompetisi AS kompetisi, ko.tingkat
     FROM prestasi p
     JOIN siswa si ON si.id = p.siswa_id
     JOIN sekolah sk ON sk.id = si.sekolah_id
     JOIN kompetisi ko ON ko.id = p.kompetisi_id
     ORDER BY p.created_at DESC LIMIT 8'
)->fetchAll();
$latestBerita = db()->query("SELECT * FROM berita WHERE status='published' ORDER BY created_at DESC LIMIT 4")->fetchAll();
$pesanBaru = (int)db()->query("SELECT COUNT(*) FROM pesan_kontak WHERE status='baru'")->fetchColumn();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<!-- Sambutan -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <div class="eyebrow">Selamat datang kembali</div>
    <h4 class="mb-0 fw-800"><?= e(admin_user()['nama']) ?> </h4>
    <small class="text-muted">Ringkasan aktivitas kompetisi siswa hari ini.</small>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= url('admin/prestasi.php') ?>" class="btn btn-grad d-flex align-items-center gap-1">
      <i data-lucide="plus"></i> Input Prestasi
    </a>
  </div>
</div>

<!-- Kartu statistik -->
<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['graduation-cap', 'Siswa Terdaftar',        $stat['siswa'] ?? 0,            '#1d4ed8', '#eaf1ff'],
    ['trophy',         'Siswa Berprestasi',       $stat['siswa_berprestasi'] ?? 0, '#059669', '#d1fae5'],
    ['building-2',     'Sekolah',                 $stat['sekolah'] ?? 0,          '#7c3aed', '#ede9fe'],
    ['award',          'Kompetisi',               $stat['kompetisi'] ?? 0,        '#db2777', '#fce7f3'],
    ['medal',          'Total Prestasi',          $stat['prestasi'] ?? 0,         '#d97706', '#fef3c7'],
    ['mail',           'Pesan Baru',              $pesanBaru,                     '#0ea5e9', '#e0f2fe'],
  ];
  foreach ($cards as $i => [$ico, $lbl, $val, $color, $bg]): ?>
    <div class="col-sm-6 col-xl-4 col-xxl-2 anim-up" style="animation-delay:<?= $i*.06 ?>s">
      <div class="dashboard-card">
        <div class="ic" style="background:<?= $bg ?>;color:<?= $color ?>">
          <i data-lucide="<?= $ico ?>"></i>
        </div>
        <div class="flex-grow-1 min-w-0">
          <div class="num" data-counter="<?= (int)$val ?>"><?= number_format((int)$val) ?></div>
          <div class="lbl"><?= e($lbl) ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <!-- Grafik -->
  <div class="col-lg-8">
    <div class="card border-soft h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <div class="eyebrow">Statistik</div>
          <h6 class="mb-0 fw-700">Perkembangan Prestasi per Tahun</h6>
        </div>
        <span class="chip"><i class="me-1" data-lucide="trending-up"></i>Tren Naik</span>
      </div>
      <div class="card-body p-3"><canvas id="chartPrestasi" height="250"></canvas></div>
    </div>
  </div>

  <!-- Ranking sekolah -->
  <div class="col-lg-4">
    <div class="card border-soft h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <div class="eyebrow">Leaderboard</div>
          <h6 class="mb-0 fw-700">Top 5 Sekolah</h6>
        </div>
        <a class="chip" href="<?= url('admin/bobot.php') ?>">Detail</a>
      </div>
      <div class="card-body p-2">
        <?php if (!$rank): ?>
          <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="#c3cede" stroke-width="1.2"><path d="M8 21h8M12 17v4M7 4h10v4a5 5 0 0 1-10 0V4Z"/><path d="M7 6H4a3 3 0 0 0 3 3M17 6h3a3 3 0 0 1-3 3"/></svg>
            <h6>Belum ada data</h6>
            <p>Ranking muncul otomatis setelah ada prestasi tercatat.</p>
          </div>
        <?php endif; ?>
        <?php foreach ($rank as $i => $r): ?>
          <div class="leader-row">
            <div class="rank-badge" style="<?= $i === 0 ? 'background:linear-gradient(135deg,#e9b625,#a97c0a);color:#fff' : '' ?>"><?= $i + 1 ?></div>
            <div class="flex-grow-1 min-w-0">
              <div class="fw-700 text-navy text-truncate" style="font-size:.86rem"><?= e($r['nama_sekolah']) ?></div>
              <div class="small text-muted"><?= e($r['jumlah_prestasi']) ?> prestasi · <?= e($r['nama_kategori']) ?></div>
            </div>
            <span class="chip chip-gold"><?= fmt_poin($r['total_poin']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Prestasi terbaru -->
  <div class="col-12">
    <div class="card border-soft">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <div class="eyebrow">Aktivitas</div>
          <h6 class="mb-0 fw-700">Prestasi Terbaru</h6>
        </div>
        <a class="chip" href="<?= url('admin/prestasi.php') ?>">Kelola Prestasi</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover table-modern mb-0">
          <thead><tr><th>Siswa</th><th>Kompetisi</th><th>Tingkat</th><th>Peringkat</th><th>Tahun</th><th>Sekolah</th></tr></thead>
          <tbody>
          <?php foreach ($latestPrestasi as $p): ?>
            <tr>
              <td class="fw-600 text-navy"><?= e($p['nama_siswa']) ?></td>
              <td><?= e($p['kompetisi']) ?></td>
              <td><span class="chip" style="font-size:.72rem"><?= e($p['tingkat']) ?></span></td>
              <td><span class="badge badge-juara"><?= e($p['juara']) ?></span></td>
              <td class="text-muted"><?= e($p['tahun']) ?></td>
              <td class="text-muted"><?= e($p['nama_sekolah']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$latestPrestasi): ?>
            <tr><td colspan="6">
              <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="#c3cede" stroke-width="1.2"><circle cx="12" cy="8" r="5"/><path d="M8 13l-2 8 6-3 6 3-2-8"/></svg>
                <h6>Belum ada prestasi</h6><p>Mulai input prestasi siswa untuk melihat ringkasan.</p>
              </div>
            </td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Berita terbaru -->
  <div class="col-12">
    <div class="card border-soft">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <div class="eyebrow">Konten</div>
          <h6 class="mb-0 fw-700">Berita Terbaru</h6>
        </div>
        <a class="chip" href="<?= url('admin/berita.php') ?>">Kelola Berita</a>
      </div>
      <div class="list-group list-group-flush">
        <?php foreach ($latestBerita as $n): ?>
          <div class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <strong class="text-navy"><?= e($n['judul']) ?></strong>
              <div class="text-muted small"><?= $n['tanggal_publikasi'] ? e(date('d M Y', strtotime($n['tanggal_publikasi']))) : '-' ?></div>
            </div>
            <span class="badge bg-success">Published</span>
          </div>
        <?php endforeach; ?>
        <?php if (!$latestBerita): ?>
          <div class="list-group-item"><div class="empty-state"><h6>Belum ada berita</h6></div></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php $extra_scripts = '<script>
var ctx = document.getElementById("chartPrestasi").getContext("2d");
var grad = ctx.createLinearGradient(0, 0, 0, 230);
grad.addColorStop(0, "rgba(29,78,216,.32)");
grad.addColorStop(1, "rgba(29,78,216,.0)");
new Chart(ctx, {
  type: "bar",
  data: {
    labels: ' . json_encode($chart['labels'] ?? []) . ',
    datasets: [{
      label: "Jumlah Prestasi",
      data: ' . json_encode($chart['data'] ?? []) . ',
      backgroundColor: grad,
      borderColor: "#1d4ed8", borderWidth: 2, borderRadius: 10,
      hoverBackgroundColor: "#1d4ed8"
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: "#f0f2f8" } }, x: { grid: { display: false } } },
    plugins: { legend: { display: false } }
  }
});
</script>'; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
