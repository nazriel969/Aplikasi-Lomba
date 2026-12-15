-- =====================================================
-- Migrasi v3: tabel pivot berita_sekolah
-- Jalankan via phpMyAdmin → tab SQL
-- =====================================================
USE db_kompetisi_siswa;

CREATE TABLE IF NOT EXISTS berita_sekolah (
  berita_id  INT NOT NULL,
  sekolah_id INT NOT NULL,
  PRIMARY KEY (berita_id, sekolah_id),
  CONSTRAINT fk_bs_berita  FOREIGN KEY (berita_id)  REFERENCES berita(id)  ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_bs_sekolah FOREIGN KEY (sekolah_id) REFERENCES sekolah(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
