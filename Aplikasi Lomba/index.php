<?php
require_once __DIR__ . '/includes/functions.php';
$stat  = statistik_umum();
$chart = prestasi_per_tahun();

$latestPrestasi = db()->query(
    'SELECT p.juara, p.tahun, si.nama_siswa, si.foto, sk.nama_sekolah, ko.nama_kompetisi AS kompetisi, ko.tingkat
     FROM prestasi p
     JOIN siswa si ON si.id = p.siswa_id
     JOIN sekolah sk ON sk.id = si.sekolah_id
     JOIN kompetisi ko ON ko.id = p.kompetisi_id
     ORDER BY p.created_at DESC LIMIT 6'
)->fetchAll();

$latestKompetisi = db()->query(
    "SELECT * FROM kompetisi WHERE status='Terbuka' ORDER BY created_at DESC LIMIT 4"
)->fetchAll();

$latestBerita = db()->query(
    "SELECT * FROM berita WHERE status='published' ORDER BY tanggal_publikasi DESC LIMIT 3"
)->fetchAll();

$rankSekolah = ranking_sekolah(5);
$page_title  = 'Beranda';
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<!-- ===================== HERO ===================== -->
<section class="hero">
  <!-- medal dekoratif -->
  <div class="hero-medal m1">
    <span class="d-inline-flex align-items-center gap-1"><i data-lucide="trophy"></i> <strong><?= number_format($stat['prestasi'] ?? 0) ?>+</strong></span>
    Total Prestasi
  </div>
  <div class="hero-medal m2">
    <span class="d-inline-flex align-items-center gap-1"><i data-lucide="school"></i> <strong><?= number_format($stat['sekolah'] ?? 0) ?></strong></span>
    Sekolah Terdaftar
  </div>

  <div class="container position-relative">
    <div class="row align-items-center">
      <div class="col-lg-7 hero-entrance">
        <div class="hero-kicker mb-4 anim-up">
          <span class="dot"></span> Platform Lomba &amp; Kompetisi Siswa Resmi
        </div>
        <h1 class="display-5 mb-4 anim-up anim-d1">
          Setiap Prestasi<br>
          <span style="background:linear-gradient(90deg,#60a5fa,var(--gold));-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text">
            Layak Dirayakan
          </span>
        </h1>
        <p class="lead mb-5 anim-up anim-d2">
          <?= e($setting['deskripsi'] ?? 'Sistem terpadu pencatatan, pemantauan, dan perayaan prestasi lomba siswa dari seluruh sekolah.') ?>
        </p>
        <div class="d-flex flex-wrap gap-3 anim-up anim-d3">
          <a href="<?= url('prestasi.php') ?>" class="btn btn-grad btn-lg px-5 py-3">
            <i class="me-2" data-lucide="trophy"></i> Jelajahi Prestasi
          </a>
          <a href="<?= url('kompetisi.php') ?>" class="btn btn-light-premium btn-lg px-5 py-3">
            <i class="me-2" data-lucide="award"></i> Lihat Kompetisi
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===================== STATISTIK ===================== -->
<section class="py-5 bg-white">
  <div class="container">
    <div class="row g-3">
      <?php
      $statsData = [
        ['bi-people-fill',   '#1d4ed8', '#eaf1ff', $stat['siswa_berprestasi'] ?? 0, 'Siswa Berprestasi'],
        ['bi-building-fill', '#059669', '#d1fae5', $stat['sekolah'] ?? 0,           'Sekolah Terdaftar'],
        ['bi-award-fill',    '#7c3aed', '#ede9fe', $stat['kompetisi'] ?? 0,         'Total Kompetisi'],
        ['bi-star-fill',     '#d97706', '#fef3c7', $stat['prestasi'] ?? 0,          'Total Prestasi'],
      ];
      foreach ($statsData as $i => [$ico, $color, $bg, $val, $lbl]): ?>
        <div class="col-6 col-lg-3 anim-up" style="animation-delay:<?= $i*.09 ?>s">
          <div class="stat-card">
            <div class="ic" style="background:<?= $bg ?>;color:<?= $color ?>"><i class="bi <?= $ico ?>"></i></div>
            <div class="num" data-counter="<?= (int)$val ?>"><?= number_format((int)$val) ?></div>
            <div class="lbl mt-1"><?= e($lbl) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ===================== KOMPETISI TERBUKA ===================== -->
<?php if ($latestKompetisi): ?>
<section class="py-5">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div>
        <div class="eyebrow">Aktif Sekarang</div>
        <h2 class="section-title fs-4 mb-0">Kompetisi Terbuka</h2>
      </div>
      <a href="<?= url('kompetisi.php') ?>" class="btn btn-outline-primary btn-sm d-none d-sm-inline-flex gap-1 align-items-center">
        Semua Kompetisi <i data-lucide="arrow-right"></i>
      </a>
    </div>
    <div class="row g-3">
      <?php foreach ($latestKompetisi as $i => $k): ?>
        <div class="col-sm-6 col-xl-3 anim-up" style="animation-delay:<?= $i*.07 ?>s">
          <a href="<?= url('detail-kompetisi.php?id=' . $k['id']) ?>" class="text-decoration-none">
            <div class="card-item d-flex flex-column">
              <div class="thumb img-skeleton">
                <?php if ($k['gambar']): ?>
                  <img src="<?= upload_url($k['gambar']) ?>" alt="<?= e($k['nama_kompetisi']) ?>" loading="lazy">
                <?php else: ?>
                  <i data-lucide="award"></i>
                <?php endif; ?>
                <div class="position-absolute top-0 start-0 m-2">
                  <span class="badge" style="background:rgba(10,31,68,.72);color:#fff;backdrop-filter:blur(4px)">
                    <?= e($k['tingkat']) ?>
                  </span>
                </div>
              </div>
              <div class="p-3 d-flex flex-column flex-grow-1">
                <span class="badge bg-success mb-2" style="width:max-content">● Terbuka</span>
                <h6 class="text-navy mb-1 fw-700"><?= e($k['nama_kompetisi']) ?></h6>
                <small class="text-muted mb-3"><i class="me-1" data-lucide="id-card"></i><?= e($k['penyelenggara']) ?></small>
                <div class="mt-auto d-flex justify-content-between align-items-center">
                  <span class="chip"><i class="me-1" data-lucide="calendar"></i><?= e($k['tahun']) ?></span>
                  <span class="small" style="color:var(--royal);font-weight:600">Detail →</span>
                </div>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4 d-sm-none">
      <a href="<?= url('kompetisi.php') ?>" class="btn btn-outline-primary btn-sm">Semua Kompetisi</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== PRESTASI TERBARU ===================== -->
<?php if ($latestPrestasi): ?>
<section class="py-5 bg-white">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div>
        <div class="eyebrow">Raihan Terkini</div>
        <h2 class="section-title fs-4 mb-0">Prestasi Terbaru</h2>
      </div>
      <a href="<?= url('prestasi.php') ?>" class="btn btn-outline-primary btn-sm d-none d-sm-flex gap-1 align-items-center">
        Semua Prestasi <i data-lucide="arrow-right"></i>
      </a>
    </div>
    <div class="row g-3">
      <?php
      $juaraBadge = ['Juara 1'=>'#f59e0b','Juara 2'=>'#6366f1','Juara 3'=>'#f97316','Harapan 1'=>'#10b981','Finalis'=>'#64748b'];
      foreach ($latestPrestasi as $i => $p):
        $bc = $juaraBadge[$p['juara']] ?? '#64748b';
      ?>
        <div class="col-md-6 col-lg-4 anim-up" style="animation-delay:<?= $i*.06 ?>s">
          <div class="card border-soft hover-lift p-3 d-flex flex-row gap-3 align-items-start h-100">
            <?php if ($p['foto']): ?>
              <img src="<?= upload_url($p['foto']) ?>" class="rounded-circle flex-shrink-0" style="width:52px;height:52px;object-fit:cover;border:2px solid var(--border)" alt="foto">
            <?php else: ?>
              <div class="rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center fw-700 text-white" style="width:52px;height:52px;background:linear-gradient(135deg,var(--royal),var(--navy));font-size:.85rem">
                <?= mb_substr($p['nama_siswa'], 0, 1) ?>
              </div>
            <?php endif; ?>
            <div class="flex-grow-1 min-w-0">
              <div class="fw-700 text-navy text-truncate"><?= e($p['nama_siswa']) ?></div>
              <div class="small text-muted text-truncate"><?= e($p['kompetisi']) ?></div>
              <div class="d-flex flex-wrap gap-1 mt-2">
                <span class="badge" style="background:<?= $bc ?>20;color:<?= $bc ?>;border:1px solid <?= $bc ?>40"><?= e($p['juara']) ?></span>
                <span class="chip" style="font-size:.72rem"><?= e($p['tingkat']) ?></span>
                <span class="chip chip-gold" style="font-size:.72rem"><?= e($p['tahun']) ?></span>
              </div>
              <div class="small text-muted mt-1"><i class="me-1" data-lucide="building-2"></i><?= e($p['nama_sekolah']) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== GRAFIK + PODIUM ===================== -->
<section class="py-5">
  <div class="container">
    <div class="row g-4">
      <!-- Grafik -->
      <div class="col-lg-6">
        <div class="card border-soft h-100">
          <div class="card-header d-flex align-items-center justify-content-between">
            <div>
              <div class="eyebrow">Statistik</div>
              <h6 class="mb-0 fw-700">Perkembangan Prestasi Tahunan</h6>
            </div>
            <span class="chip"><i class="me-1" data-lucide="trending-up"></i>Tren</span>
          </div>
          <div class="card-body p-3">
            <canvas id="chartPrestasi" height="260"></canvas>
          </div>
        </div>
      </div>

      <!-- Podium + ranking -->
      <div class="col-lg-6">
        <div class="card border-soft h-100">
          <div class="card-header d-flex align-items-center justify-content-between">
            <div>
              <div class="eyebrow">Leaderboard</div>
              <h6 class="mb-0 fw-700">Ranking Sekolah</h6>
            </div>
            <a href="<?= url('ranking.php') ?>" class="chip" style="cursor:pointer">Lihat Semua</a>
          </div>
          <div class="card-body p-3">
            <?php if (count($rankSekolah) >= 3): ?>
            <!-- Podium top 3 -->
            <div class="podium mb-4">
              <?php foreach ([1, 0, 2] as $pos): // urutan: 2nd, 1st, 3rd
                $r = $rankSekolah[$pos] ?? null;
                if (!$r) continue;
                $cls = ['s1','s2','s3'];
                $realPos = $pos;
              ?>
              <div class="step <?= $cls[$pos] ?> flex-grow-1">
                <?php $medalColors = ['#d9a419', '#94a3b8', '#d5926b']; ?>
                <div class="medal"><i data-lucide="medal" style="color:<?= $medalColors[$pos] ?>"></i></div>
                <div class="fw-700 text-navy" style="font-size:.8rem;line-height:1.3;margin:.4rem 0"><?= e(mb_strimwidth($r['nama_sekolah'], 0, 22, '…')) ?></div>
                <div class="small text-muted"><?= e($r['jumlah_prestasi']) ?> prestasi</div>
                <div class="rank-plate"><?= $realPos + 1 ?></div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Rank 4–5 -->
            <?php foreach (array_slice($rankSekolah, 3, 2) as $i => $r): ?>
            <div class="leader-row">
              <div class="rank-badge"><?= $i + 4 ?></div>
              <div class="flex-grow-1 min-w-0">
                <div class="fw-600 text-navy text-truncate" style="font-size:.88rem"><?= e($r['nama_sekolah']) ?></div>
                <div class="small text-muted"><?= e($r['jumlah_prestasi']) ?> prestasi · <?= e($r['nama_kategori']) ?></div>
              </div>
              <span class="chip chip-gold"><?= fmt_poin($r['total_poin']) ?> poin</span>
            </div>
            <?php endforeach; ?>
            <?php if (!$rankSekolah): ?>
              <div class="empty-state">
                <i data-lucide="chart-no-axes-combined" style="font-size:3rem;color:var(--border)"></i>
                <h6 class="mt-2">Belum ada data ranking</h6>
                <p>Tambahkan prestasi siswa untuk melihat leaderboard sekolah.</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===================== BERITA ===================== -->
<?php if ($latestBerita): ?>
<section class="py-5 bg-white">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4">
      <div>
        <div class="eyebrow">Kabar Terbaru</div>
        <h2 class="section-title fs-4 mb-0">Berita Pendidikan</h2>
      </div>
      <a href="<?= url('berita.php') ?>" class="btn btn-outline-primary btn-sm d-none d-sm-flex gap-1 align-items-center">
        Semua Berita <i data-lucide="arrow-right"></i>
      </a>
    </div>
    <div class="row g-3">
      <?php foreach ($latestBerita as $i => $n): ?>
        <div class="col-md-4 anim-up" style="animation-delay:<?= $i*.07 ?>s">
          <a href="<?= url('detail-berita.php?slug=' . urlencode($n['slug'])) ?>" class="text-decoration-none">
            <div class="card-item d-flex flex-column h-100">
              <div class="thumb img-skeleton">
                <?php if ($n['gambar']): ?>
                  <img src="<?= upload_url($n['gambar']) ?>" alt="<?= e($n['judul']) ?>" loading="lazy">
                <?php else: ?>
                  <i data-lucide="newspaper"></i>
                <?php endif; ?>
              </div>
              <div class="p-3 d-flex flex-column flex-grow-1">
                <small class="text-muted mb-2"><i class="me-1" data-lucide="calendar"></i>
                  <?= $n['tanggal_publikasi'] ? e(date('d M Y', strtotime($n['tanggal_publikasi']))) : '' ?>
                </small>
                <h6 class="text-navy fw-700 mb-2"><?= e($n['judul']) ?></h6>
                <p class="small text-muted mb-0 flex-grow-1"><?= e(mb_strimwidth($n['ringkasan'] ?? '', 0, 110, '…')) ?></p>
                <span class="small mt-3 d-inline-flex align-items-center gap-1" style="color:var(--royal);font-weight:600">
                  Baca selengkapnya <i data-lucide="arrow-right"></i>
                </span>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- chart script -->
<?php $extra_scripts = '<script>
var ctx = document.getElementById("chartPrestasi").getContext("2d");
var grad = ctx.createLinearGradient(0, 0, 0, 240);
grad.addColorStop(0, "rgba(29,78,216,.35)");
grad.addColorStop(1, "rgba(29,78,216,.0)");
new Chart(ctx, {
  type: "line",
  data: {
    labels: ' . json_encode($chart['labels'] ?? []) . ',
    datasets: [{
      label: "Prestasi",
      data: ' . json_encode($chart['data'] ?? []) . ',
      fill: true, backgroundColor: grad,
      borderColor: "#1d4ed8", pointBackgroundColor: "#0a1f44",
      pointRadius: 5, tension: .4, borderWidth: 2.5
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: "#f0f2f8" } }, x: { grid: { display: false } } },
    plugins: { legend: { display: false } }
  }
});
</script>'; ?>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
