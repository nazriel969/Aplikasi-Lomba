<?php
require_once __DIR__ . '/../includes/functions.php';
$crumb = 'Data Siswa';
$page_title = 'Data Siswa';

// Opsi filter sekolah: id => nama (untuk dropdown filter tabel)
$sekolahFilter = [];
foreach (db()->query('SELECT id, nama_sekolah FROM sekolah ORDER BY nama_sekolah') as $srow) {
    $sekolahFilter[$srow['id']] = $srow['nama_sekolah'];
}

$config = [
    'table'  => 'siswa',
    'title'  => 'Siswa',
    'prefix' => 'siswa_',
    'fields' => [
        'nis'           => ['label' => 'NIS',          'type' => 'text', 'required' => true],
        'nama_siswa'    => ['label' => 'Nama Siswa',   'type' => 'text', 'required' => true],
        'jenis_kelamin' => ['label' => 'Jenis Kelamin','type' => 'select', 'required' => true,
                            'options' => ['L' => 'Laki-laki', 'P' => 'Perempuan']],
        'tanggal_lahir' => ['label' => 'Tanggal Lahir','type' => 'date'],
        'kelas'         => ['label' => 'Kelas',        'type' => 'text'],
        'sekolah_id'    => ['label' => 'Sekolah',      'type' => 'select', 'required' => true,
                            'sql' => 'SELECT id AS v, CONCAT(nama_sekolah, IF(kabupaten_kota IS NOT NULL AND kabupaten_kota <> "", CONCAT(" — ", kabupaten_kota), "")) AS t FROM sekolah ORDER BY nama_sekolah'],
        'foto'          => ['label' => 'Foto Siswa',   'type' => 'image'],
    ],
    'list' => [
        'select'  => 's.id, s.foto, s.nis, s.nama_siswa, s.jenis_kelamin, s.kelas,
                     sk.nama_sekolah AS sekolah, sk.kabupaten_kota,
                     (SELECT COUNT(*) FROM prestasi p WHERE p.siswa_id = s.id) AS jml_prestasi',
        'from'    => 'siswa s',
        'joins'   => 'JOIN sekolah sk ON sk.id = s.sekolah_id',
        'columns' => [
            'foto'          => ['label' => 'Foto', 'render' => fn($r) => $r['foto']
                ? '<img class="table-thumb" src="' . upload_url($r['foto']) . '" alt="foto">'
                : '<span class="badge bg-soft text-navy">-</span>'],
            'nis'           => ['label' => 'NIS'],
            'nama_siswa'    => ['label' => 'Nama Siswa'],
            'jenis_kelamin' => ['label' => 'JK', 'render' => fn($r) =>
                '<span class="badge ' . ($r['jenis_kelamin'] === 'P' ? 'bg-danger' : 'bg-primary') . '">' .
                ($r['jenis_kelamin'] === 'P' ? 'Perempuan' : 'Laki-laki') . '</span>'],
            'kelas'         => ['label' => 'Kelas'],
            'sekolah'       => ['label' => 'Sekolah', 'render' => fn($r) =>
                '<div>' . e($r['sekolah']) . '</div>' .
                ($r['kabupaten_kota'] ? '<small class="text-muted">' . e($r['kabupaten_kota']) . '</small>' : '')],
            'jml_prestasi'  => ['label' => 'Prestasi'],
        ],
        'search' => ['s.nama_siswa', 's.nis', 'sk.nama_sekolah', 's.kelas', 'sk.kabupaten_kota'],
        'order'  => 's.nama_siswa ASC',
        'filter' => ['label' => 'Sekolah', 'column' => 'sk.id', 'options' => $sekolahFilter],
    ],
];
require __DIR__ . '/includes/crud.php';
