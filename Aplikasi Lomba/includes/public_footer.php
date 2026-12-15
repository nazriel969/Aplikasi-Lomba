</main>
<footer class="pub-footer pt-5 pb-3 mt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-3 mb-3">
          <?php $size = 52; include __DIR__ . '/brand_mark.php'; ?>
          <div>
            <div style="font-size:1.05rem;font-weight:800;color:#fff;letter-spacing:-.01em">
              <?php
                $parts = preg_split('/\s+/', trim($setting['nama_website'] ?? ''));
                echo e(count($parts) >= 2 ? $parts[0] . ' ' . $parts[1] : ($parts[0] ?? 'Kompetisi Siswa'));
              ?>
            </div>
            <div style="font-size:.66rem;font-weight:600;color:#8da0c5;text-transform:uppercase;letter-spacing:.1em">
              Portal Prestasi Pendidikan
            </div>
          </div>
        </div>
        <p class="small mb-3"><?= e($setting['footer_tentang'] ?? '') ?></p>
        <div class="d-flex gap-2">
          <a href="#" class="d-inline-flex align-items-center justify-content-center rounded-3"
             style="width:36px;height:36px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);color:#c9d6f2;transition:all .18s" onmouseover="this.style.background='var(--royal)'" onmouseout="this.style.background='rgba(255,255,255,.08)'" aria-label="Facebook">
            <i data-lucide="facebook" style="font-size:.95rem"></i>
          </a>
          <a href="#" class="d-inline-flex align-items-center justify-content-center rounded-3"
             style="width:36px;height:36px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);color:#c9d6f2;transition:all .18s" onmouseover="this.style.background='var(--royal)'" onmouseout="this.style.background='rgba(255,255,255,.08)'" aria-label="Instagram">
            <i data-lucide="instagram" style="font-size:.95rem"></i>
          </a>
          <a href="#" class="d-inline-flex align-items-center justify-content-center rounded-3"
             style="width:36px;height:36px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);color:#c9d6f2;transition:all .18s" onmouseover="this.style.background='var(--royal)'" onmouseout="this.style.background='rgba(255,255,255,.08)'" aria-label="YouTube">
            <i data-lucide="youtube" style="font-size:.95rem"></i>
          </a>
          <a href="mailto:<?= e($setting['footer_email'] ?? '') ?>" class="d-inline-flex align-items-center justify-content-center rounded-3"
             style="width:36px;height:36px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);color:#c9d6f2;transition:all .18s" onmouseover="this.style.background='var(--royal)'" onmouseout="this.style.background='rgba(255,255,255,.08)'" aria-label="Email">
            <i data-lucide="mail" style="font-size:.95rem"></i>
          </a>
        </div>
      </div>
      <div class="col-lg-3 col-md-6">
        <h6 class="mb-3">Navigasi</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= url('kompetisi.php') ?>"><i class="small me-1" data-lucide="chevron-right"></i>Kompetisi</a></li>
          <li><a href="<?= url('prestasi.php') ?>"><i class="small me-1" data-lucide="chevron-right"></i>Prestasi Siswa</a></li>
          <li><a href="<?= url('sekolah.php') ?>"><i class="small me-1" data-lucide="chevron-right"></i>Daftar Sekolah</a></li>
          <li><a href="<?= url('ranking.php') ?>"><i class="small me-1" data-lucide="chevron-right"></i>Ranking Sekolah</a></li>
          <li><a href="<?= url('berita.php') ?>"><i class="small me-1" data-lucide="chevron-right"></i>Berita</a></li>
        </ul>
      </div>
      <div class="col-lg-5">
        <h6 class="mb-3">Kontak</h6>
        <ul class="list-unstyled small d-grid gap-2 mb-0">
          <li><i class="me-2" data-lucide="map-pin"></i><?= e($setting['footer_alamat'] ?? '') ?></li>
          <li><i class="me-2" data-lucide="mail"></i><?= e($setting['footer_email'] ?? '') ?></li>
          <li><i class="me-2" data-lucide="phone"></i><?= e($setting['footer_telepon'] ?? '') ?></li>
        </ul>
      </div>
    </div>
    <hr class="border-secondary opacity-25 mt-4">
    <div class="d-flex flex-wrap justify-content-between gap-2">
      <small>&copy; <?= date('Y') ?> <?= e($setting['nama_website'] ?? '') ?>. Semua hak dilindungi.</small>
      <small><a href="<?= url('admin/login.php') ?>"><i class="me-1" data-lucide="lock"></i>Login Admin</a></small>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.462.0/dist/umd/lucide.min.js"></script>
<script src="<?= url('assets/js/main.js') ?>"></script>
<?= $extra_scripts ?? '' ?>
<script>if (window.lucide) lucide.createIcons();</script>
</body>
</html>
