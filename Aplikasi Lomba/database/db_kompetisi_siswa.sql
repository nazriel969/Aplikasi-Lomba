-- =====================================================
-- Sistem Lomba dan Kompetisi Siswa Terintegrasi
-- Database : db_kompetisi_siswa
-- Engine   : MySQL / MariaDB (XAMPP)
-- Import melalui phpMyAdmin
-- =====================================================

CREATE DATABASE IF NOT EXISTS db_kompetisi_siswa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_kompetisi_siswa;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS prestasi, kompetisi, siswa, sekolah, kategori_sekolah, berita, berita_sekolah, halaman, bobot_prestasi, pengaturan_website, users, pesan_kontak;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- Tabel users (login CMS, password plain text untuk demo)
-- -----------------------------------------------------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(100) NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  email VARCHAR(100),
  role ENUM('admin','editor','sekolah') NOT NULL DEFAULT 'admin',
  sekolah_id INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_username (username)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel kategori_sekolah
-- -----------------------------------------------------
CREATE TABLE kategori_sekolah (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(50) NOT NULL,
  keterangan VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel sekolah
-- -----------------------------------------------------
CREATE TABLE sekolah (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_sekolah VARCHAR(150) NOT NULL,
  npsn VARCHAR(20) DEFAULT NULL,
  kategori_sekolah_id INT NOT NULL,
  alamat TEXT,
  telepon VARCHAR(30),
  email VARCHAR(100),
  website VARCHAR(150),
  kepala_sekolah VARCHAR(100),
  kabupaten_kota VARCHAR(100) DEFAULT NULL,
  logo VARCHAR(255) DEFAULT NULL,
  deskripsi TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_sekolah_kategori (kategori_sekolah_id),
  INDEX idx_sekolah_nama (nama_sekolah),
  CONSTRAINT fk_sekolah_kategori FOREIGN KEY (kategori_sekolah_id)
    REFERENCES kategori_sekolah(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel siswa
-- -----------------------------------------------------
CREATE TABLE siswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nis VARCHAR(30) NOT NULL,
  nama_siswa VARCHAR(120) NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL DEFAULT 'L',
  tanggal_lahir DATE DEFAULT NULL,
  kelas VARCHAR(20) DEFAULT NULL,
  sekolah_id INT NOT NULL,
  foto VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_siswa_sekolah (sekolah_id),
  INDEX idx_siswa_nama (nama_siswa),
  CONSTRAINT fk_siswa_sekolah FOREIGN KEY (sekolah_id)
    REFERENCES sekolah(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel kompetisi
-- -----------------------------------------------------
CREATE TABLE kompetisi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kompetisi VARCHAR(200) NOT NULL,
  penyelenggara VARCHAR(150),
  tingkat ENUM('Kabupaten/Kota','Provinsi','Nasional','Internasional') NOT NULL DEFAULT 'Kabupaten/Kota',
  tahun YEAR NOT NULL DEFAULT 2024,
  deskripsi TEXT,
  status ENUM('Terbuka','Ditutup') NOT NULL DEFAULT 'Terbuka',
  gambar VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_kompetisi_tingkat (tingkat),
  INDEX idx_kompetisi_tahun (tahun),
  INDEX idx_kompetisi_status (status)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel bobot_prestasi (konfigurasi kalkulasi poin)
-- jenis 'tingkat' : bobot per tingkat kompetisi
-- jenis 'juara'   : bobot per peringkat juara
-- Poin = bobot_juara * bobot_tingkat
-- -----------------------------------------------------
CREATE TABLE bobot_prestasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jenis ENUM('tingkat','juara') NOT NULL,
  nama VARCHAR(60) NOT NULL,
  bobot DECIMAL(6,2) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_bobot (jenis, nama)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel prestasi
-- -----------------------------------------------------
CREATE TABLE prestasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  siswa_id INT NOT NULL,
  kompetisi_id INT NOT NULL,
  juara VARCHAR(50) NOT NULL,
  tahun YEAR NOT NULL DEFAULT 2024,
  keterangan TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_prestasi_siswa (siswa_id),
  INDEX idx_prestasi_kompetisi (kompetisi_id),
  INDEX idx_prestasi_tahun (tahun),
  CONSTRAINT fk_prestasi_siswa FOREIGN KEY (siswa_id)
    REFERENCES siswa(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_prestasi_kompetisi FOREIGN KEY (kompetisi_id)
    REFERENCES kompetisi(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel berita
-- -----------------------------------------------------
CREATE TABLE berita (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  ringkasan VARCHAR(500),
  konten TEXT,
  gambar VARCHAR(255) DEFAULT NULL,
  status ENUM('published','draft') NOT NULL DEFAULT 'draft',
  tanggal_publikasi DATE DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_berita_status (status),
  INDEX idx_berita_tanggal (tanggal_publikasi)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel halaman (halaman statis website)
-- -----------------------------------------------------
CREATE TABLE halaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  konten TEXT,
  status ENUM('published','draft') NOT NULL DEFAULT 'draft',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel pengaturan_website
-- -----------------------------------------------------
CREATE TABLE pengaturan_website (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_website VARCHAR(150) NOT NULL DEFAULT 'Sistem Lomba dan Kompetisi Siswa',
  deskripsi TEXT,
  logo VARCHAR(255) DEFAULT NULL,
  footer_alamat VARCHAR(255),
  footer_email VARCHAR(100),
  footer_telepon VARCHAR(30),
  footer_tentang TEXT,
  kontak_alamat VARCHAR(255),
  kontak_email VARCHAR(100),
  kontak_telepon VARCHAR(30),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabel pesan_kontak (pesan dari form kontak publik)
-- -----------------------------------------------------
CREATE TABLE pesan_kontak (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  subjek VARCHAR(150) DEFAULT NULL,
  pesan TEXT NOT NULL,
  status ENUM('baru','dibaca') NOT NULL DEFAULT 'baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pesan_status (status)
) ENGINE=InnoDB;

-- =====================================================
-- DATA AWAL (SEED)
-- =====================================================

INSERT INTO users (username, password, nama_lengkap, email, role) VALUES
('admin', 'admin123', 'Administrator', 'admin@kompetisi.sch.id', 'admin');

INSERT INTO kategori_sekolah (nama_kategori, keterangan) VALUES
('SD', 'Sekolah Dasar'),
('SMP', 'Sekolah Menengah Pertama'),
('SMA', 'Sekolah Menengah Atas'),
('SMK', 'Sekolah Menengah Kejuruan');

INSERT INTO bobot_prestasi (jenis, nama, bobot) VALUES
('tingkat', 'Kabupaten/Kota', 1.00),
('tingkat', 'Provinsi', 2.00),
('tingkat', 'Nasional', 3.00),
('tingkat', 'Internasional', 4.00),
('juara', 'Juara 1', 5.00),
('juara', 'Juara 2', 3.00),
('juara', 'Juara 3', 2.00),
('juara', 'Harapan 1', 1.00),
('juara', 'Finalis', 0.50);

INSERT INTO sekolah (nama_sekolah, npsn, kategori_sekolah_id, alamat, telepon, email, website, kepala_sekolah, deskripsi) VALUES
('SD Negeri 1 Harapan', '10102001', 1, 'Jl. Pendidikan No. 10, Jakarta', '021-5551001', 'sdn1@harapan.sch.id', 'sdn1harapan.sch.id', 'Dra. Siti Aminah', 'Sekolah dasar negeri dengan tradisi kuat lomba literasi dan sains.'),
('SMP Negeri 2 Cendekia', '20102002', 2, 'Jl. Cendekia No. 5, Bandung', '022-5551002', 'smp2@cendekia.sch.id', 'smp2cendekia.sch.id', 'Drs. Budi Santoso', 'Sekolah menengah pertama unggulan olimpiade matematika dan IPA.'),
('SMA Negeri 3 Prestasi', '30102003', 3, 'Jl. Prestasi No. 88, Surabaya', '031-5551003', 'sma3@prestasi.sch.id', 'sma3prestasi.sch.id', 'Drs. Hendra Wijaya', 'Sekolah menengah atas dengan fokus riset muda dan debat bahasa.'),
('SMK Negeri 4 Teknologi', '40102004', 4, 'Jl. Teknologi No. 21, Yogyakarta', '0274-5551004', 'smk4@teknologi.sch.id', 'smk4teknologi.sch.id', 'Ir. Rahmat Hidayat', 'Sekolah kejuruan unggulan lomba robotik dan jaringan komputer.'),
('SMA Negeri 5 Bintang', '30102005', 3, 'Jl. Bintang No. 7, Medan', '061-5551005', 'sma5@bintang.sch.id', 'sma5bintang.sch.id', 'Dra. Ratna Dewi', 'Sekolah dengan program olahraga dan seni berprestasi.'),
('SMP Negeri 6 Ceria', '20102006', 2, 'Jl. Ceria No. 15, Semarang', '024-5551006', 'smp6@ceria.sch.id', 'smp6ceria.sch.id', 'Drs. Agus Setiawan', 'Sekolah menengah pertama aktif dalam lomba seni dan bahasa.');

INSERT INTO siswa (nis, nama_siswa, jenis_kelamin, tanggal_lahir, kelas, sekolah_id) VALUES
('2020001', 'Adinda Putri Maharani', 'P', '2009-04-12', '8A', 2),
('2020002', 'Bayu Pratama', 'L', '2009-08-21', '8B', 2),
('2020003', 'Citra Ayu Lestari', 'P', '2008-11-02', '9A', 2),
('2020004', 'Dimas Ramadhan', 'L', '2007-03-15', 'XI IPA 1', 3),
('2020005', 'Elsa Nurjanah', 'P', '2007-06-30', 'XI IPA 2', 3),
('2020006', 'Farhan Maulana', 'L', '2006-09-09', 'XII IPA 1', 3),
('2020007', 'Gita Permata Sari', 'P', '2010-01-25', '6A', 1),
('2020008', 'Hendra Saputra', 'L', '2010-05-17', '6B', 1),
('2020009', 'Intan Cahyani', 'P', '2006-12-11', 'XII RPL', 4),
('2020010', 'Joko Prasetyo', 'L', '2007-02-08', 'XI TKJ', 4),
('2020011', 'Kirana Salsabila', 'P', '2007-07-19', 'XI IPS 1', 5),
('2020012', 'Lukman Hakim', 'L', '2006-10-05', 'XII IPA 2', 3),
('2020013', 'Maya Anggraini', 'P', '2009-09-14', '9B', 6),
('2020014', 'Nanda Riski Pratama', 'L', '2009-03-03', '9A', 6);

INSERT INTO kompetisi (nama_kompetisi, penyelenggara, tingkat, tahun, deskripsi, status) VALUES
('Olimpiade Matematika Junior', 'Kemdikbud', 'Nasional', 2022, 'Kompetisi matematika tingkat nasional untuk siswa SMP.', 'Ditutup'),
('Lomba Robotik Line Follower', 'Kementristek', 'Nasional', 2023, 'Kompetisi robot line follower untuk siswa SMK.', 'Ditutup'),
('Karya Ilmiah Remaja', 'LIPI', 'Provinsi', 2023, 'Lomba penelitian ilmiah pelajar SMA.', 'Ditutup'),
('Festival Seni Siswa', 'Dinas Pendidikan', 'Kabupaten/Kota', 2024, 'Lomba seni, musik, dan tari antar sekolah.', 'Terbuka'),
('Olimpiade Sains Nasional (OSN)', 'Kemdikbud', 'Nasional', 2024, 'Olimpiade sains bidang fisika, kimia, biologi, dan matematika.', 'Terbuka'),
('English Debate Competition', 'British Council', 'Internasional', 2024, 'Debat bahasa Inggris antar sekolah Asia Tenggara.', 'Terbuka'),
('Lomba Literasi Digital', 'Kominfo', 'Provinsi', 2025, 'Kompetisi literasi digital dan pembuatan konten edukatif.', 'Terbuka'),
('Turnamen Futsal Pelajar', 'PSSI Pelajar', 'Kabupaten/Kota', 2025, 'Turnamen futsal pelajar tingkat kota.', 'Terbuka');

INSERT INTO prestasi (siswa_id, kompetisi_id, juara, tahun, keterangan) VALUES
(1, 1, 'Juara 1', 2022, 'Perolehan skor tertinggi individual.'),
(2, 1, 'Juara 3', 2022, 'Perolehan medali perunggu.'),
(3, 1, 'Harapan 1', 2022, 'Juara harapan pertama.'),
(4, 3, 'Juara 1', 2023, 'Penelitian tentang bioplastik dari kulit pisang.'),
(5, 3, 'Juara 2', 2023, 'Penelitian pemanfaatan limbah kopi.'),
(9, 2, 'Juara 1', 2023, 'Robot tercepat kategori line follower.'),
(10, 2, 'Juara 2', 2023, 'Tim robotik runner-up nasional.'),
(7, 4, 'Juara 1', 2024, 'Juara 1 kategori tari daerah.'),
(8, 4, 'Juara 2', 2024, 'Juara 2 lomba paduan suara.'),
(4, 5, 'Juara 2', 2024, 'Medali perak bidang fisika.'),
(6, 5, 'Juara 3', 2024, 'Medali perunggu bidang kimia.'),
(12, 5, 'Finalis', 2024, 'Finalis bidang biologi.'),
(6, 6, 'Juara 1', 2024, 'Best speaker kategori internasional.'),
(11, 6, 'Juara 3', 2024, 'Tim debat meraih peringkat tiga Asia Tenggara.'),
(13, 8, 'Juara 1', 2025, 'Pencetak gol terbanyak sekaligus juara turnamen.'),
(14, 8, 'Juara 2', 2025, 'Runner-up turnamen futsal.'),
(13, 7, 'Juara 2', 2025, 'Konten video edukatif terbaik kedua.'),
(5, 7, 'Juara 1', 2025, 'Blog literasi digital terbaik.'),
(1, 5, 'Finalis', 2024, 'Finalis OSN matematika tingkat nasional.'),
(3, 3, 'Juara 3', 2023, 'Penelitian tentang energi terbarukan.');

INSERT INTO berita (judul, slug, ringkasan, konten, status, tanggal_publikasi) VALUES
('Siswa Raih Emas di Olimpiade Sains Nasional 2024', 'siswa-raih-emas-osn-2024', 'Siswa SMA Negeri 3 Prestasi meraih medali perak OSN bidang fisika.', 'Tim olimpiade SMA Negeri 3 Prestasi kembali mengharumkan nama daerah melalui perolehan medali di Olimpiade Sains Nasional 2024. Persiapan intensif selama enam bulan bersama pembina membawa hasil memuaskan. Kepala sekolah berharap capaian ini memotivasi siswa lain untuk terus berlatih.', 'published', '2024-11-10'),
('Tim Robotik SMK Negeri 4 Juara 1 Nasional', 'tim-robotik-smk4-juara-1', 'Robot line follower rancangan siswa SMK Negeri 4 Teknologi tercepat di ajang nasional.', 'Tim robotik SMK Negeri 4 Teknologi berhasil meraih juara pertama kategori line follower. Robot yang dirakit dari komponen lokal menempuh lintasan dengan waktu tercepat. Prestasi ini menjadi buah kerja ekstrakurikuler yang rutin berlatih setiap pekan.', 'published', '2023-09-22'),
('Festival Seni Siswa Resmi Dibuka', 'festival-seni-siswa-dibuka', 'Pendaftaran Festival Seni Siswa 2024 telah dibuka untuk semua jenjang.', 'Dinas Pendidikan membuka pendaftaran Festival Seni Siswa 2024. Kompetisi mencakup tari daerah, musik, dan paduan suara. Setiap sekolah dapat mengirimkan maksimal dua delegasi per kategori. Informasi lengkap dapat dilihat pada halaman daftar kompetisi.', 'published', '2024-02-05'),
('Lomba Literasi Digital 2025 Dimulai', 'lomba-literasi-digital-2025', 'Kompetisi literasi digital tingkat provinsi tahun 2025 dimulai bulan Maret.', 'Kompetisi literasi digital 2025 mengangkat tema konten edukatif. Peserta dinilai dari kualitas konten, orisinalitas, dan dampak penyebaran. Pendaftaran dilakukan melalui sekolah masing-masing.', 'published', '2025-03-01'),
('Delegasi Debat Meraih Peringkat 3 Internasional', 'delegasi-debat-peringkat-3', 'Tim debat bahasa Inggris sukses di kompetisi tingkat internasional.', 'Tim debat bahasa Inggris berhasil menembus babak final dan meraih peringkat tiga di ajang internasional. Ini menjadi bukti bahwa siswa Indonesia mampu bersaing di panggung dunia.', 'draft', '2024-12-15');

INSERT INTO halaman (judul, slug, konten, status) VALUES
('Tentang Website', 'tentang', 'Sistem Lomba dan Kompetisi Siswa Terintegrasi adalah platform yang menghimpun seluruh informasi kompetisi dan prestasi siswa dari berbagai sekolah.\n\nWebsite ini memuat daftar kompetisi, rekam prestasi siswa, profil sekolah, serta berita seputar dunia lomba pelajar. Seluruh data dikelola melalui CMS admin dan ditampilkan secara terintegrasi.\n\nSistem kalkulasi prestasi menggunakan konfigurasi bobot per tingkat kompetisi dan peringkat juara yang dapat disesuaikan, sehingga peringkat sekolah dihitung secara otomatis dan transparan.', 'published'),
('Kontak', 'kontak', 'Silakan hubungi kami melalui formulir kontak di bawah ini untuk pertanyaan seputar kompetisi, pendaftaran, atau kerja sama.', 'published');

INSERT INTO pengaturan_website (id, nama_website, deskripsi, footer_alamat, footer_email, footer_telepon, footer_tentang, kontak_alamat, kontak_email, kontak_telepon) VALUES
(1, 'Sistem Lomba dan Kompetisi Siswa Terintegrasi', 'Platform terpadu informasi lomba, kompetisi, dan prestasi siswa antar sekolah.',
 'Jl. Pendidikan Nasional No. 1, Jakarta, Indonesia', 'info@kompetisi.sch.id', '021-5550100',
 'Portal resmi informasi lomba dan prestasi siswa. Mengelola data kompetisi, prestasi, dan profil sekolah dalam satu sistem terintegrasi.',
 'Jl. Pendidikan Nasional No. 1, Jakarta, Indonesia', 'info@kompetisi.sch.id', '021-5550100');
