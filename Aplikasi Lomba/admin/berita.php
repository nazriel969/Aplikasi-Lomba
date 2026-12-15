<?php
require_once __DIR__ . '/../includes/functions.php';
$crumb = 'Kelola Berita';
$page_title = 'Kelola Berita';
$config = [
    'table'  => 'berita',
    'title'  => 'Berita',
    'prefix' => 'berita_',
    'fields' => [
        'judul'        => ['label' => 'Judul', 'type' => 'text', 'required' => true],
        'slug'         => ['label' => 'Slug (kosongkan untuk otomatis)', 'type' => 'text', 'slug_from' => null, 'readonly' => true],
        'ringkasan'    => ['label' => 'Ringkasan', 'type' => 'textarea', 'rows' => 2],
        'konten'       => ['label' => 'Isi Berita', 'type' => 'textarea', 'rows' => 8, 'required' => true],
        'status'       => ['label' => 'Status', 'type' => 'select', 'required' => true,
                           'options' => ['published' => 'Published', 'draft' => 'Draft']],
        'tanggal_publikasi' => ['label' => 'Tanggal Publikasi', 'type' => 'date', 'default' => date('Y-m-d')],
        'gambar'       => ['label' => 'Gambar Utama', 'type' => 'image'],
    ],
    'list' => [
        'select'  => 'b.id, b.judul, b.slug, b.status, b.tanggal_publikasi, b.gambar, b.created_at',
        'from'    => 'berita b',
        'joins'   => '',
        'columns' => [
            'judul'   => ['label' => 'Judul'],
            'slug'    => ['label' => 'Slug'],
            'status'  => ['label' => 'Status', 'badge' => ['published' => 'bg-success', 'draft' => 'bg-secondary']],
            'tanggal_publikasi' => ['label' => 'Publikasi'],
        ],
        'search' => ['b.judul', 'b.slug', 'b.ringkasan'],
        'order'  => 'b.created_at DESC',
        'filter' => ['label' => 'Status', 'column' => 'b.status', 'options' => ['published' => 'Published', 'draft' => 'Draft']],
    ],
];
// slug otomatis dari judul saat simpan
$config['fields']['slug']['slug_from'] = 'judul';
require __DIR__ . '/includes/crud.php';
