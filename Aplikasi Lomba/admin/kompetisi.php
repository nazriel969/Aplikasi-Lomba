<?php
require_once __DIR__ . '/../includes/functions.php';
$crumb = 'Data Kompetisi';
$page_title = 'Data Kompetisi';
$tingkatOpts = ['Kabupaten/Kota' => 'Kabupaten/Kota', 'Provinsi' => 'Provinsi', 'Nasional' => 'Nasional', 'Internasional' => 'Internasional'];
$config = [
    'table'  => 'kompetisi',
    'title'  => 'Kompetisi',
    'prefix' => 'kompetisi_',
    'fields' => [
        'nama_kompetisi' => ['label' => 'Nama Kompetisi', 'type' => 'text', 'required' => true],
        'penyelenggara'  => ['label' => 'Penyelenggara', 'type' => 'text'],
        'tingkat'        => ['label' => 'Tingkat', 'type' => 'select', 'required' => true, 'options' => $tingkatOpts],
        'tahun'          => ['label' => 'Tahun', 'type' => 'number', 'default' => date('Y')],
        'status'         => ['label' => 'Status', 'type' => 'select', 'required' => true,
                             'options' => ['Terbuka' => 'Terbuka', 'Ditutup' => 'Ditutup']],
        'deskripsi'      => ['label' => 'Deskripsi', 'type' => 'textarea'],
        'gambar'         => ['label' => 'Gambar', 'type' => 'image'],
    ],
    'list' => [
        'select'  => 'k.id, k.nama_kompetisi, k.penyelenggara, k.tingkat, k.tahun, k.status, k.created_at,
                     (SELECT COUNT(*) FROM prestasi p WHERE p.kompetisi_id = k.id) AS jml_prestasi',
        'from'    => 'kompetisi k',
        'joins'   => '',
        'columns' => [
            'nama_kompetisi' => ['label' => 'Nama Kompetisi'],
            'penyelenggara'  => ['label' => 'Penyelenggara'],
            'tingkat'        => ['label' => 'Tingkat', 'badge' => [
                'Kabupaten/Kota' => 'bg-secondary', 'Provinsi' => 'bg-primary',
                'Nasional' => 'bg-warning text-dark', 'Internasional' => 'bg-danger']],
            'tahun'          => ['label' => 'Tahun'],
            'status'         => ['label' => 'Status', 'badge' => ['Terbuka' => 'bg-success', 'Ditutup' => 'bg-secondary']],
            'jml_prestasi'   => ['label' => 'Prestasi'],
        ],
        'search' => ['k.nama_kompetisi', 'k.penyelenggara'],
        'order'  => 'k.tahun DESC, k.nama_kompetisi ASC',
        'filter' => ['label' => 'Tingkat', 'column' => 'k.tingkat', 'options' => $tingkatOpts],
    ],
];
require __DIR__ . '/includes/crud.php';
