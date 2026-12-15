USE db_kompetisi_siswa;
CREATE TABLE IF NOT EXISTS pesan_kontak (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  subjek VARCHAR(150) DEFAULT NULL,
  pesan TEXT NOT NULL,
  status ENUM('baru','dibaca') NOT NULL DEFAULT 'baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pesan_status (status)
) ENGINE=InnoDB;
