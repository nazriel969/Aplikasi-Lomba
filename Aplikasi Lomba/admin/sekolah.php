<?php
require_once __DIR__ . '/../includes/functions.php';
$crumb = 'Data Sekolah';
$page_title = 'Data Sekolah';

// Opsi filter kabupaten/kota unik
$kabFilter = [];
foreach (db()->query('SELECT DISTINCT kabupaten_kota FROM sekolah WHERE kabupaten_kota IS NOT NULL AND kabupaten_kota <> "" ORDER BY kabupaten_kota') as $r) {
    $kabFilter[$r['kabupaten_kota']] = $r['kabupaten_kota'];
}

$config = [
    'table'  => 'sekolah',
    'title'  => 'Sekolah',
    'prefix' => 'sekolah_',
    'fields' => [
        'nama_sekolah'       => ['label' => 'Nama Sekolah',   'type' => 'text', 'required' => true],
        'npsn'               => ['label' => 'NPSN',           'type' => 'text'],
        'kategori_sekolah_id'=> ['label' => 'Kategori',       'type' => 'select', 'required' => true,
                                 'sql' => 'SELECT id AS v, nama_kategori AS t FROM kategori_sekolah ORDER BY nama_kategori'],
        'kabupaten_kota'     => ['label' => 'Kabupaten/Kota', 'type' => 'text'],
        'kepala_sekolah'     => ['label' => 'Kepala Sekolah', 'type' => 'text'],
        'telepon'            => ['label' => 'Telepon',        'type' => 'text'],
        'email'              => ['label' => 'Email',          'type' => 'text'],
        'website'            => ['label' => 'Website',        'type' => 'text'],
        'alamat'             => ['label' => 'Alamat',         'type' => 'textarea', 'rows' => 3],
        'deskripsi'          => ['label' => 'Deskripsi / Profil', 'type' => 'textarea'],
        'logo'               => ['label' => 'Logo Sekolah',   'type' => 'image'],
    ],
    'list' => [
        'select'  => 's.id, s.logo, s.nama_sekolah, s.npsn, ks.nama_kategori AS kategori,
                     s.kabupaten_kota, s.alamat, s.created_at',
        'from'    => 'sekolah s',
        'joins'   => 'JOIN kategori_sekolah ks ON ks.id = s.kategori_sekolah_id',
        'columns' => [
            'logo'           => ['label' => 'Logo', 'render' => fn($r) => $r['logo']
                ? '<img class="table-thumb" src="' . upload_url($r['logo']) . '" alt="logo">'
                : '<span class="badge bg-soft text-navy">-</span>'],
            'nama_sekolah'   => ['label' => 'Nama Sekolah'],
            'npsn'           => ['label' => 'NPSN'],
            'kategori'       => ['label' => 'Kategori', 'badge' => []],
            'kabupaten_kota' => ['label' => 'Kabupaten/Kota'],
            'created_at'     => ['label' => 'Dibuat'],
        ],
        'search' => ['s.nama_sekolah', 's.npsn', 'ks.nama_kategori', 's.alamat', 's.kabupaten_kota'],
        'order'  => 's.nama_sekolah ASC',
        'filter' => ['label' => 'Kabupaten/Kota', 'column' => 's.kabupaten_kota', 'options' => $kabFilter],
    ],
];
require __DIR__ . '/includes/crud.php';
