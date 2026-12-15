<?php
require_once __DIR__ . '/../includes/functions.php';
$crumb = 'Kategori Sekolah';
$page_title = 'Kategori Sekolah';
$config = [
    'table' => 'kategori_sekolah',
    'title' => 'Kategori Sekolah',
    'pk'    => 'id',
    'fields' => [
        'nama_kategori' => ['label' => 'Nama Kategori', 'type' => 'text', 'required' => true],
        'keterangan'    => ['label' => 'Keterangan', 'type' => 'text'],
    ],
    'list' => [
        'select'  => 'k.id, k.nama_kategori, k.keterangan, k.created_at, (SELECT COUNT(*) FROM sekolah s WHERE s.kategori_sekolah_id = k.id) AS jumlah',
        'from'    => 'kategori_sekolah k',
        'joins'   => '',
        'columns' => [
            'nama_kategori' => ['label' => 'Nama Kategori'],
            'keterangan'    => ['label' => 'Keterangan'],
            'jumlah'        => ['label' => 'Jumlah Sekolah'],
            'created_at'    => ['label' => 'Dibuat'],
        ],
        'search' => ['k.nama_kategori', 'k.keterangan'],
        'order'  => 'k.nama_kategori ASC',
    ],
];
require __DIR__ . '/includes/crud.php';
