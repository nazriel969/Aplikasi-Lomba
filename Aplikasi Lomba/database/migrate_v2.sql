-- =====================================================
-- Migrasi v2: kabupaten_kota + role sekolah
-- Jalankan via phpMyAdmin → tab SQL
-- =====================================================
USE db_kompetisi_siswa;

-- 1. Tambah kolom kabupaten_kota ke tabel sekolah
ALTER TABLE sekolah
  ADD COLUMN kabupaten_kota VARCHAR(100) DEFAULT NULL
  AFTER kategori_sekolah_id;

-- 2. Update role ENUM pada tabel users (tambah 'sekolah')
ALTER TABLE users
  MODIFY COLUMN role ENUM('admin','editor','sekolah') NOT NULL DEFAULT 'admin';

-- 3. Tambah kolom sekolah_id ke tabel users
--    (hanya diisi jika role = 'sekolah')
ALTER TABLE users
  ADD COLUMN sekolah_id INT DEFAULT NULL AFTER role,
  ADD CONSTRAINT fk_user_sekolah FOREIGN KEY (sekolah_id)
    REFERENCES sekolah(id) ON UPDATE CASCADE ON DELETE SET NULL;

-- 4. Index kabupaten_kota
ALTER TABLE sekolah ADD INDEX idx_sekolah_kab (kabupaten_kota);

-- 5. Isi kabupaten_kota dengan data contoh
UPDATE sekolah SET kabupaten_kota = 'Jakarta Pusat'    WHERE id = 1;
UPDATE sekolah SET kabupaten_kota = 'Bandung'          WHERE id = 2;
UPDATE sekolah SET kabupaten_kota = 'Surabaya'         WHERE id = 3;
UPDATE sekolah SET kabupaten_kota = 'Yogyakarta'       WHERE id = 4;
UPDATE sekolah SET kabupaten_kota = 'Medan'            WHERE id = 5;
UPDATE sekolah SET kabupaten_kota = 'Semarang'         WHERE id = 6;
