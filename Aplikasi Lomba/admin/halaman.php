<?php
require_once __DIR__ . '/../includes/functions.php';
$crumb = 'Kelola Halaman';
$page_title = 'Kelola Halaman Website';
$config = [
    'table'  => 'halaman',
    'title'  => 'Halaman',
    'fields' => [
        'judul'  => ['label' => 'Judul Halaman', 'type' => 'text', 'required' => true],
        'slug'   => ['label' => 'Slug (kosongkan untuk otomatis)', 'type' => 'text', 'readonly' => true, 'slug_from' => 'judul'],
        'konten' => ['label' => 'Konten', 'type' => 'textarea', 'rows' => 10, 'required' => true],
        'status' => ['label' => 'Status', 'type' => 'select', 'required' => true,
                     'options' => ['published' => 'Published', 'draft' => 'Draft']],
    ],
    'list' => [
        'select'  => 'h.id, h.judul, h.slug, h.status, h.updated_at',
        'from'    => 'halaman h',
        'joins'   => '',
        'columns' => [
            'judul'  => ['label' => 'Judul'],
            'slug'   => ['label' => 'Slug'],
            'status' => ['label' => 'Status', 'badge' => ['published' => 'bg-success', 'draft' => 'bg-secondary']],
            'updated_at' => ['label' => 'Diperbarui'],
        ],
        'search' => ['h.judul', 'h.slug'],
        'order'  => 'h.judul ASC',
        'filter' => ['label' => 'Status', 'column' => 'h.status', 'options' => ['published' => 'Published', 'draft' => 'Draft']],
    ],
];
require __DIR__ . '/includes/crud.php';
