<?php
require_once __DIR__ . '/../includes/functions.php';
$crumb = 'Data Prestasi';
$page_title = 'Data Prestasi';
$juaraOpts = ['Juara 1' => 'Juara 1', 'Juara 2' => 'Juara 2', 'Juara 3' => 'Juara 3',
              'Harapan 1' => 'Harapan 1', 'Finalis' => 'Finalis'];
$config = [
    'table'  => 'prestasi',
    'title'  => 'Prestasi',
    'fields' => [
        'siswa_id'     => ['label' => 'Siswa', 'type' => 'select', 'required' => true,
                           'sql' => 'SELECT id AS v, CONCAT(nama_siswa, " (", nis, ")") AS t FROM siswa ORDER BY nama_siswa'],
        'kompetisi_id' => ['label' => 'Kompetisi', 'type' => 'select', 'required' => true,
                           'sql' => 'SELECT id AS v, CONCAT(nama_kompetisi, " - ", tingkat, " ", tahun) AS t FROM kompetisi ORDER BY tahun DESC, nama_kompetisi'],
        'juara'        => ['label' => 'Peringkat', 'type' => 'select', 'required' => true, 'options' => $juaraOpts],
        'tahun'        => ['label' => 'Tahun', 'type' => 'number', 'default' => date('Y')],
        'keterangan'   => ['label' => 'Keterangan', 'type' => 'textarea', 'rows' => 3],
    ],
    'list' => [
        'select'  => 'p.id, p.juara, p.tahun, si.nama_siswa AS siswa, ko.nama_kompetisi AS kompetisi,
                     ko.tingkat AS tingkat, sk.nama_sekolah AS sekolah, p.created_at,
                     ' . sql_poin_row('p', 'ko') . ' AS poin',
        'from'    => 'prestasi p',
        'joins'   => 'JOIN siswa si ON si.id = p.siswa_id
                     JOIN sekolah sk ON sk.id = si.sekolah_id
                     JOIN kompetisi ko ON ko.id = p.kompetisi_id',
        'columns' => [
            'siswa'     => ['label' => 'Siswa'],
            'sekolah'   => ['label' => 'Sekolah'],
            'kompetisi' => ['label' => 'Kompetisi'],
            'tingkat'   => ['label' => 'Tingkat'],
            'juara'     => ['label' => 'Peringkat', 'badge' => ['Juara 1' => 'bg-success', 'Juara 2' => 'bg-primary',
                            'Juara 3' => 'bg-warning text-dark', 'Harapan 1' => 'bg-info text-dark', 'Finalis' => 'bg-secondary']],
            'tahun'     => ['label' => 'Tahun'],
            'poin'      => ['label' => 'Poin', 'render' => fn($r) => '<span class="badge bg-navy">' . fmt_poin($r['poin']) . '</span>'],
        ],
        'search' => ['si.nama_siswa', 'ko.nama_kompetisi', 'sk.nama_sekolah', 'p.juara'],
        'order'  => 'p.tahun DESC, p.created_at DESC',
        'filter' => ['label' => 'Peringkat', 'column' => 'p.juara', 'options' => $juaraOpts],
    ],
];
require __DIR__ . '/includes/crud.php';
