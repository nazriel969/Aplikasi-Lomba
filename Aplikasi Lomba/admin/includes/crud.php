<?php
/**
 * CRUD Engine untuk halaman CMS.
 * ob_start() di awal mencegah "headers already sent" dari warning PHP.
 */
ob_start();
require_once __DIR__ . '/header.php';

$table   = $config['table'];
$fields  = $config['fields'];
$listCfg = $config['list'];
$prefix  = $config['prefix'] ?? 'img_';
$pk      = $config['pk'] ?? 'id';
$base    = basename($_SERVER['PHP_SELF']);

/* ============ PROSES POST ============ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $stmt = db()->prepare("SELECT * FROM {$table} WHERE {$pk} = ? LIMIT 1");
        $stmt->execute([(int)($_POST['id'] ?? 0)]);
        if ($row = $stmt->fetch()) {
            foreach ($fields as $name => $spec) {
                if (($spec['type'] ?? '') === 'image') delete_upload($row[$name] ?? null);
            }
        }
        try {
            db()->prepare("DELETE FROM {$table} WHERE {$pk} = ?")->execute([(int)($_POST['id'] ?? 0)]);
            set_flash('success', 'Data berhasil dihapus.');
        } catch (Exception $ex) {
            set_flash('error', 'Data tidak dapat dihapus karena masih dipakai data lain.');
        }
        ob_end_clean();
        redirect('admin/' . $base);
    }

    if ($action === 'save') {
        $id     = (int)($_POST['id'] ?? 0);
        $data   = [];
        $errors = [];

        foreach ($fields as $name => $spec) {
            $type     = $spec['type']     ?? 'text';
            $required = $spec['required'] ?? false;   // <-- safe default

            if ($type === 'image') {
                try {
                    $old = $id ? db()->query("SELECT `{$name}` FROM `{$table}` WHERE `{$pk}`=" . (int)$id)->fetchColumn() : null;
                    $up  = handle_upload($name, $old ?: null, $prefix);
                    if ($up !== null) $data[$name] = $up;
                } catch (RuntimeException $ex) {
                    $errors[] = $ex->getMessage();
                }
                continue;
            }

            $val = trim((string)($_POST[$name] ?? ''));
            if ($required && $val === '') {
                $errors[] = ($spec['label'] ?? $name) . ' wajib diisi.';
                continue;
            }
            if ($val === '' && isset($spec['default'])) $val = (string)$spec['default'];
            $data[$name] = $val;
        }

        // Auto slug dari judul (hanya bila field slug kosong)
        foreach ($fields as $name => $spec) {
            if (!empty($spec['slug_from'])) {
                $cur = trim((string)($data[$name] ?? ''));
                if ($cur === '' && isset($data[$spec['slug_from']])) {
                    $slug  = slugify($data[$spec['slug_from']]);
                    $check = db()->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$name}` = ? AND `{$pk}` <> ?");
                    $check->execute([$slug, $id]);
                    if ((int)$check->fetchColumn() > 0) $slug .= '-' . time();
                    $data[$name] = $slug;
                }
            }
        }

        if ($errors) {
            set_flash('error', implode(' ', $errors));
        } else {
            try {
                if ($id) {
                    if ($data) {
                        $sets = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
                        $stmt = db()->prepare("UPDATE `{$table}` SET $sets WHERE `{$pk}` = ?");
                        $stmt->execute([...array_values($data), $id]);
                    }
                    set_flash('success', 'Data berhasil diperbarui.');
                } else {
                    if ($data) {
                        $cols  = '`' . implode('`, `', array_keys($data)) . '`';
                        $marks = implode(', ', array_fill(0, count($data), '?'));
                        $stmt  = db()->prepare("INSERT INTO `{$table}` ($cols) VALUES ($marks)");
                        $stmt->execute(array_values($data));
                        set_flash('success', 'Data berhasil ditambahkan.');
                    } else {
                        set_flash('error', 'Tidak ada data yang bisa disimpan.');
                    }
                }
            } catch (Exception $ex) {
                set_flash('error', 'Gagal menyimpan data. Periksa kembali isian form.');
            }
        }
        ob_end_clean();
        redirect('admin/' . $base);
    }
}

/* ============ AMBIL DATA UNTUK FORM EDIT ============ */
$editRow = null;
if (!empty($_GET['edit'])) {
    $stmt = db()->prepare("SELECT * FROM {$table} WHERE {$pk} = ? LIMIT 1");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch();
    if (!$editRow) $editRow = null;
}

/* ============ QUERY DAFTAR ============ */
$q      = trim($_GET['q'] ?? '');
$f      = $_GET['f'] ?? '';
$where  = ['1=1'];
$params = [];
if (!empty($listCfg['where'])) $where[] = '(' . $listCfg['where'] . ')';
if ($q !== '' && !empty($listCfg['search'])) {
    $or = [];
    foreach ($listCfg['search'] as $col) { $or[] = "$col LIKE ?"; $params[] = "%$q%"; }
    $where[] = '(' . implode(' OR ', $or) . ')';
}
if ($f !== '' && !empty($listCfg['filter'])) {
    $where[] = $listCfg['filter']['column'] . ' = ?';
    $params[] = $f;
}
$whereSql = implode(' AND ', $where);
$fromSql  = $listCfg['from'] . ' ' . ($listCfg['joins'] ?? '');

$total = db()->prepare("SELECT COUNT(*) FROM {$fromSql} WHERE $whereSql");
$total->execute($params);
[$page, $perPage, $offset, $tot, $totPages, $pageLinks] = paginate((int)$total->fetchColumn(), 10, (int)($_GET['p'] ?? 1));

$stmt = db()->prepare(
    "SELECT {$listCfg['select']} FROM {$fromSql} WHERE $whereSql ORDER BY {$listCfg['order']} LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

/* Opsi select (query per field) */
$selectOptions = [];
foreach ($fields as $name => $spec) {
    if ($spec['type'] === 'select' && !empty($spec['sql'])) {
        $selectOptions[$name] = [];
        foreach (db()->query($spec['sql'])->fetchAll() as $o) {
            $selectOptions[$name][$o['v']] = $o['t'];
        }
    }
}
?>
<div class="card border-soft shadow-soft">
  <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center">
    <form class="d-flex gap-2 flex-grow-1" method="get">
      <?php if (!empty($listCfg['filter'])): ?>
        <select name="f" class="form-select" style="max-width:200px" onchange="this.form.submit()">
          <option value=""><?= e($listCfg['filter']['label']) ?>: Semua</option>
          <?php foreach ($listCfg['filter']['options'] as $val => $lbl): ?>
            <option value="<?= e($val) ?>" <?= $f === (string)$val ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <input type="search" name="q" class="form-control" style="max-width:260px"
             placeholder="Cari data..." value="<?= e($q) ?>">
      <button class="btn btn-outline-secondary"><i data-lucide="search"></i></button>
      <?php if ($q !== '' || $f !== ''): ?>
        <a class="btn btn-outline-danger" href="<?= url('admin/' . $base) ?>"><i data-lucide="x"></i></a>
      <?php endif; ?>
    </form>
    <button class="btn btn-blue" data-bs-toggle="modal" data-bs-target="#crudModal">
      <i class="me-1" data-lucide="plus"></i> Tambah <?= e($config['title']) ?>
    </button>
  </div>

  <div class="table-responsive">
    <table class="table table-hover table-modern mb-0">
      <thead><tr>
        <th>#</th>
        <?php foreach ($listCfg['columns'] as $col => $c): ?>
          <th><?= e($c['label']) ?></th>
        <?php endforeach; ?>
        <th class="text-end">Aksi</th>
      </tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="<?= count($listCfg['columns']) + 2 ?>">
          <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="#c3cede" stroke-width="1.2">
              <path d="M3 7h18M3 12h18M3 17h10"/>
              <circle cx="17.5" cy="17.5" r="2.5" stroke-dasharray="2 2"/>
            </svg>
            <h6>Belum ada data <?= e(strtolower($config['title'])) ?></h6>
            <p>Tambahkan data baru menggunakan tombol "Tambah <?= e($config['title']) ?>" di atas.</p>
          </div>
        </td></tr>
      <?php endif; ?>
      <?php $no = $offset; foreach ($rows as $row): $no++; ?>
        <tr>
          <td class="text-muted"><?= $no ?></td>
          <?php foreach ($listCfg['columns'] as $col => $c): ?>
            <td>
              <?php
                $v = $row[$col] ?? null;
                if (!empty($c['render'])) {
                    echo $c['render']($row);
                } elseif (!empty($c['badge'])) {
                    $cls = $c['badge'][$v] ?? 'bg-secondary';
                    echo '<span class="badge ' . $cls . '">' . e($v) . '</span>';
                } elseif ($col === 'created_at' || $col === 'updated_at' || $col === 'tanggal_publikasi') {
                    echo $v ? e(date('d M Y', strtotime($v))) : '-';
                } else {
                    echo e($v) ?: '-';
                }
              ?>
            </td>
          <?php endforeach; ?>
          <td class="text-end">
            <div class="d-flex gap-1 justify-content-end">
              <a class="action-btn" title="Edit"
                 href="<?= url('admin/' . $base) ?>?edit=<?= (int)$row[$pk] ?>">
                <i data-lucide="pencil" style="font-size:.85rem"></i>
              </a>
              <form class="form-delete d-inline" method="post">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$row[$pk] ?>">
                <button class="action-btn danger" title="Hapus"><i data-lucide="trash-2" style="font-size:.85rem"></i></button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
    <small class="text-muted">Menampilkan <?= count($rows) ?> dari <?= number_format($tot) ?> data</small>
    <?= $pageLinks ?>
  </div>
</div>

<!-- ==================== MODAL FORM ==================== -->
<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form method="post" enctype="multipart/form-data" novalidate>
        <div class="modal-header bg-navy text-white">
          <h6 class="modal-title"><i class="me-2" data-lucide="pencil"></i>
            <?= $editRow ? 'Edit' : 'Tambah' ?> <?= e($config['title']) ?></h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="<?= (int)($editRow[$pk] ?? 0) ?>">
          <div class="row g-3">
            <?php foreach ($fields as $name => $spec):
              $ftype   = $spec['type']     ?? 'text';
              $freq    = !empty($spec['required'] ?? false);
              $val     = $editRow[$name] ?? ($spec['default'] ?? '');
              $id_     = 'f_' . $name;
            ?>
            <div class="<?= $ftype === 'textarea' ? 'col-12' : 'col-md-6' ?>">
              <label class="form-label" for="<?= $id_ ?>">
                <?= e($spec['label'] ?? $name) ?> <?= $freq ? '<span class="text-danger">*</span>' : '' ?>
              </label>

              <?php if ($ftype === 'textarea'): ?>
                <textarea class="form-control" id="<?= $id_ ?>" name="<?= e($name) ?>"
                          rows="<?= $spec['rows'] ?? 5 ?>"><?= e($val) ?></textarea>

              <?php elseif ($ftype === 'select'):
                $opts    = $spec['options'] ?? ($selectOptions[$name] ?? []);
                $curVal  = (string)$val;
                $curText = '';
                foreach ($opts as $ov => $ol) { if ((string)$ov === $curVal) { $curText = $ol; break; } }
              ?>
                <!-- Searchable Select -->
                <div class="ss-wrap" data-name="<?= e($name) ?>" data-required="<?= $freq ? '1' : '0' ?>">
                  <div class="ss-box">
                    <input type="text"
                           class="ss-input form-control"
                           placeholder="Ketik untuk mencari <?= e(strtolower($spec['label'] ?? $name)) ?>..."
                           value="<?= e($curText) ?>"
                           autocomplete="off"
                           <?= $freq ? 'required' : '' ?>>
                    <i data-lucide="chevron-down" class="ss-arrow"></i>
                  </div>
                  <div class="ss-dropdown" role="listbox">
                    <?php foreach ($opts as $ov => $ol): ?>
                      <div class="ss-opt <?= (string)$ov === $curVal ? 'ss-selected' : '' ?>"
                           data-value="<?= e($ov) ?>"
                           data-label="<?= e($ol) ?>"
                           role="option">
                        <?= e($ol) ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                  <!-- hidden input yang dikirim ke server -->
                  <input type="hidden" name="<?= e($name) ?>" value="<?= e($curVal) ?>">
                </div>

              <?php elseif ($ftype === 'image'): ?>
                <?php if (!empty($val)): ?>
                  <div class="mb-2">
                    <img src="<?= upload_url($val) ?>" class="table-thumb" alt="gambar saat ini">
                    <small class="text-muted d-block mt-1">Gambar saat ini. Biarkan kosong jika tidak ingin mengganti.</small>
                  </div>
                <?php endif; ?>
                <input type="file" class="form-control" id="<?= $id_ ?>" name="<?= e($name) ?>"
                       accept="image/jpeg,image/png,image/gif,image/webp" data-preview="pv_<?= $name ?>">
                <small class="text-muted" id="pv_<?= $name ?>">JPG/PNG/GIF/WEBP, maks 2 MB</small>

              <?php else: ?>
                <input type="<?= e($ftype) ?>" class="form-control" id="<?= $id_ ?>" name="<?= e($name) ?>"
                       value="<?= e($val) ?>" <?= $freq ? 'required' : '' ?>>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-blue"><i class="me-1" data-lucide="save"></i> Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$extra_scripts = $editRow ? '<script>document.addEventListener("DOMContentLoaded",function(){new bootstrap.Modal(document.getElementById("crudModal")).show();});</script>' : '';
require_once __DIR__ . '/footer.php';
