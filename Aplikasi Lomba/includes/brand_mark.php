<?php
/**
 * Brand mark website publik.
 * Jika admin mengunggah logo -> tampil dalam tile gradient.
 * Jika belum -> SVG trophy premium default.
 * Ukuran via $size (px).
 */
$size = $size ?? 40;
$showTile = $showTile ?? true; // bungkus logo upload dalam tile
?>
<?php if (!empty($setting['logo'])): ?>
  <span class="brand-tile" style="width:<?= (int)$size ?>px;height:<?= (int)$size ?>px">
    <img src="<?= upload_url($setting['logo']) ?>" alt="Logo <?= e($setting['nama_website'] ?? '') ?>">
  </span>
<?php else: ?>
  <svg class="brand-mark" width="<?= (int)$size ?>" height="<?= (int)$size ?>" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Logo kompetisi siswa">
    <!-- latar lencana -->
    <defs>
      <linearGradient id="bmG1" x1="0" y1="0" x2="64" y2="64">
        <stop offset="0" stop-color="#1d4ed8"/>
        <stop offset="1" stop-color="#0a1f44"/>
      </linearGradient>
      <linearGradient id="bmGold" x1="20" y1="8" x2="52" y2="40">
        <stop offset="0" stop-color="#f5d061"/>
        <stop offset="1" stop-color="#d9a419"/>
      </linearGradient>
    </defs>
    <path d="M14 6 h28 l12 12 v34 a6 6 0 0 1 -6 6 h-34 a6 6 0 0 1 -6 -6 v-40 a6 6 0 0 1 6 -6 z" fill="url(#bmG1)"/>
    <path d="M42 6 l12 12 h-10 a2 2 0 0 1 -2 -2 v-10 z" fill="#d9a419" opacity=".9"/>
    <!-- piala -->
    <path d="M25 24 h14 v6 a7 7 0 0 1 -14 0 v-6 z" fill="url(#bmGold)"/>
    <path d="M25 26 h-3 a4 4 0 0 0 4 4.6 M39 26 h3 a4 4 0 0 1 -4 4.6" stroke="#f5d061" stroke-width="2" stroke-linecap="round"/>
    <path d="M31 36 h2 v4 h-2 z" fill="#d9a419"/>
    <path d="M27 41 h10 v2.4 h-10 z" fill="#f5d061"/>
    <!-- bintang -->
    <path d="M32 14 l1.8 3.6 4 .6 -2.9 2.8 .7 4 -3.6 -1.9 -3.6 1.9 .7 -4 -2.9 -2.8 4 -.6 z" fill="#fff" opacity=".92"/>
  </svg>
<?php endif; ?>
