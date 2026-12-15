<?php
require_once __DIR__ . '/includes/functions.php';
$page_title = 'Ranking Sekolah';

$chart = prestasi_per_tahun();
$total = (int)db()->query("SELECT COUNT(DISTINCT sk.id) FROM sekolah sk JOIN siswa si ON si.sekolah_id=sk.id JOIN prestasi p ON p.siswa_id=si.id")->fetchColumn();
[$page, $perPage, $offset, $tot, $totPages, $links] = paginate($total ?: 1, 10, (int)($_GET['p'] ?? 1));

$sql = 'SELECT sk.id, sk.nama_sekolah, ks.nama_kategori, sk.logo,
               COUNT(p.id) AS jml,
               COUNT(DISTINCT p.siswa_id) AS siswa_berprestasi,
               ' . sql_poin('p', 'ko') . ' AS poin
        FROM sekolah sk
        JOIN kategori_sekolah ks ON ks.id = sk.kategori_sekolah_id
        JOIN siswa si ON si.sekolah_id = sk.id
        JOIN prestasi p ON p.siswa_id = si.id
        JOIN kompetisi ko ON ko.id = p.kompetisi_id
        GROUP BY sk.id, sk.nama_sekolah, ks.nama_kategori, sk.logo
        ORDER BY poin DESC, jml DESC
        LIMIT ' . $perPage . ' OFFSET ' . $offset;
$rows = db()->query($sql)->fetchAll();
?>
<?php include __DIR__ . '/includes/public_header.php'; ?>

<section class="detail-hero py-5">
  <div class="container">
    <h1 class="h3 fw-bold">Ranking Sekolah</h1>
    <p class="mb-0 text-white-50">Peringkat sekolah berdasarkan poin prestasi yang dihitung otomatis dari konfigurasi bobot.</p>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <?php if (count($rows) >= 3 && $page === 1): ?>
    <!-- Podium top 3 -->
    <div class="row justify-content-center mb-5">
      <div class="col-lg-10">
        <div class="podium">
          <?php foreach ([1, 0, 2] as $pos):
              $r = $rows[$pos] ?? null;
              if (!$r) continue;
              $cls = ['s1', 's2', 's3'];
          ?>
          <div class="step <?= $cls[$pos] ?> flex-grow-1">
            <div class="medal"><i data-lucide="medal" style="color:<?= ['#d9a419', '#94a3b8', '#d5926b'][$pos] ?>"></i></div>
            <div class="fw-700 text-navy" style="font-size:.85rem;line-height:1.3;margin:.5rem 0">
              <a class="text-decoration-none text-navy" href="<?= url('profil-sekolah.php?id=' . $r['id']) ?>"><?= e($r['nama_sekolah']) ?></a>
            </div>
            <div class="small text-muted"><?= e($r['jml']) ?> prestasi · <?= e($r['siswa_berprestasi']) ?> siswa</div>
            <div class="mt-2"><span class="chip chip-gold"><?= fmt_poin($r['poin']) ?> poin</span></div>
            <div class="rank-plate"><?= $pos + 1 ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-soft shadow-soft">
          <div class="table-responsive">
            <table class="table table-hover table-modern align-middle mb-0">
              <thead><tr>
                <th>#</th><th>Sekolah</th><th>Kategori</th><th>Prestasi</th><th>Siswa</th><th>Poin</th>
              </tr></thead>
              <tbody>
                <?php $start = $offset; ?>
                <?php foreach ($rows as $i => $r): ?>
                <tr>
                  <td>
                    <?php $no = $start + $i + 1; ?>
                    <?php if ($no === 1): ?>
                      <i data-lucide="medal" style="width:20px;height:20px;color:#d9a419"></i>
                    <?php elseif ($no === 2): ?>
                      <i data-lucide="medal" style="width:20px;height:20px;color:#94a3b8"></i>
                    <?php elseif ($no === 3): ?>
                      <i data-lucide="medal" style="width:20px;height:20px;color:#d5926b"></i>
                    <?php else: ?><?= $no ?><?php endif; ?>
                  </td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <?php if ($r['logo']): ?>
                        <img src="<?= upload_url($r['logo']) ?>" class="rounded" style="width:36px;height:36px;object-fit:cover" alt="">
                      <?php else: ?>
                        <div class="rounded bg-soft d-flex align-items-center justify-content-center" style="width:36px;height:36px;color:var(--blue)"><i data-lucide="school"></i></div>
                      <?php endif; ?>
                      <a class="text-decoration-none fw-semibold text-navy" href="<?= url('profil-sekolah.php?id=' . $r['id']) ?>"><?= e($r['nama_sekolah']) ?></a>
                    </div>
                  </td>
                  <td><span class="chip"><?= e($r['nama_kategori']) ?></span></td>
                  <td><?= e($r['jml']) ?></td>
                  <td><?= e($r['siswa_berprestasi']) ?></td>
                  <td><span class="badge bg-navy fs-6"><?= fmt_poin($r['poin']) ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                  <tr><td colspan="6">
                    <div class="empty-state">
                      <svg viewBox="0 0 24 24" fill="none" stroke="#c3cede" stroke-width="1.2"><path d="M8 21h8M12 17v4M7 4h10v4a5 5 0 0 1-10 0V4Z"/></svg>
                      <h6>Belum ada data ranking</h6>
                      <p>Ranking sekolah muncul otomatis setelah prestasi siswa tercatat di sistem.</p>
                    </div>
                  </td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php if ($totPages > 1): ?><div class="mt-4"><?= $links ?></div><?php endif; ?>
      </div>
      <div class="col-lg-4">
        <div class="card border-soft shadow-soft">
          <div class="card-header bg-white"><h6 class="mb-0">Perkembangan Prestasi Tahunan</h6></div>
          <div class="card-body"><canvas id="chartPrestasi" height="260"></canvas></div>
        </div>
      </div>
    </div>
  </div>
</section>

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
      label: "Prestasi",
      data: ' . json_encode($chart['data'] ?? []) . ',
      backgroundColor: grad,
      borderColor: "#1d4ed8", borderWidth: 2, borderRadius: 10,
      hoverBackgroundColor: "#1d4ed8"
    }]
  },
  options: {
    responsive:true, maintainAspectRatio:false,
    scales:{y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:"#f0f2f8"}},x:{grid:{display:false}}},
    plugins:{legend:{display:false}}
  }
});
</script>'; ?>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
