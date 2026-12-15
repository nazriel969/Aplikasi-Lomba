# Sistem Lomba dan Kompetisi Siswa Terintegrasi

Platform web terpadu untuk mengelola dan menampilkan informasi kompetisi, prestasi, serta profil sekolah dan siswa.

---

## Teknologi

| Komponen | Detail |
|---|---|
| Backend | PHP Native (8.1+) |
| Database | MySQL via PDO |
| Frontend | Bootstrap 5 + Bootstrap Icons + Chart.js |
| Server lokal | XAMPP |

---

## Cara Instalasi di XAMPP

### 1. Pastikan XAMPP terinstal

Unduh dari https://www.apachefriends.org jika belum.

### 2. Letakkan folder project

Salin seluruh folder project ke:

```
D:\XAMPP\htdocs\Aplikasi Lomba\
```

(atau sesuaikan dengan lokasi `htdocs` XAMPP Anda)

### 3. Jalankan Apache dan MySQL

Buka **XAMPP Control Panel**, klik **Start** pada baris:
- **Apache**
- **MySQL**

### 4. Import database

1. Buka browser, akses: `http://localhost/phpmyadmin`
2. Klik **New** (kiri atas) → buat database baru **tidak diperlukan** karena SQL sudah mengandung perintah `CREATE DATABASE`.
3. Klik tab **Import** di phpMyAdmin.
4. Pilih file: `database/db_kompetisi_siswa.sql`
5. Klik **Go / Kirim**.

Database `db_kompetisi_siswa` akan terbuat beserta seluruh tabel dan data contoh.

### 5. Konfigurasi koneksi database (opsional)

Buka `includes/config.php`. Ubah nilai berikut jika diperlukan:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_kompetisi_siswa');
define('DB_USER', 'root');
define('DB_PASS', '');  // kosong untuk XAMPP default
```

### 6. Buka website

| Halaman | URL |
|---|---|
| Website Publik (Beranda) | `http://localhost/Aplikasi%20Lomba/` |
| Login CMS Admin | `http://localhost/Aplikasi%20Lomba/admin/login.php` |

> Jika folder mengandung spasi, Anda juga bisa mengakses via: `http://localhost/Aplikasi Lomba/`

---

## Login CMS Admin

| Field | Nilai |
|---|---|
| **Username** | `admin` |
| **Password** | `admin123` |

---

## Role Pengguna CMS

Sistem memiliki tiga role dengan hak akses yang berbeda. Role diatur oleh **Admin** melalui menu **Kelola Pengguna**.

---

### 🔴 Admin

> Akun penuh. Bertanggung jawab atas seluruh sistem.

**Bisa mengakses:**

| Menu | Keterangan |
|---|---|
| Dashboard | Statistik lengkap, grafik, ranking, data terkini |
| Data Siswa | Tambah, edit, hapus, cari, filter siswa |
| Data Sekolah | Tambah, edit, hapus sekolah + kabupaten/kota |
| Kategori Sekolah | Kelola kategori SD/SMP/SMA/SMK |
| Kompetisi | Tambah, edit, hapus kompetisi |
| Prestasi | Input dan kelola prestasi siswa |
| Bobot & Kalkulasi | Ubah bobot poin per tingkat dan peringkat |
| Berita | Tambah, edit, hapus, publish berita |
| Halaman Website | Kelola halaman statis (Tentang, dsb.) |
| Pesan Masuk | Baca dan hapus pesan dari form kontak |
| **Kelola Pengguna** | Buat, edit, hapus akun Admin / Editor / Sekolah |
| **Pengaturan Website** | Ubah nama, logo, deskripsi, info footer & kontak |

**Tidak bisa dilakukan Editor dan Sekolah:**
- Membuat atau menghapus akun pengguna
- Mengubah pengaturan website (nama, logo, footer)

---

### 🔵 Editor

> Akun operasional. Mengelola data dan konten sehari-hari tanpa mengubah konfigurasi sistem.

**Bisa mengakses:**

| Menu | Keterangan |
|---|---|
| Dashboard | Statistik lengkap |
| Data Siswa | Tambah, edit, hapus siswa |
| Data Sekolah | Tambah, edit, hapus sekolah |
| Kategori Sekolah | Tambah, edit, hapus kategori |
| Kompetisi | Tambah, edit, hapus kompetisi |
| Prestasi | Input dan kelola prestasi |
| Bobot & Kalkulasi | Ubah bobot poin |
| Berita | Tambah, edit, hapus, publish berita |
| Halaman Website | Kelola halaman statis |
| Pesan Masuk | Baca pesan kontak |

**Tidak bisa diakses Editor:**
- Kelola Pengguna (buat/hapus akun)
- Pengaturan Website (nama, logo, footer)

> Jika Editor mencoba membuka halaman yang diblokir via URL langsung, sistem otomatis redirect ke Dashboard disertai pesan error.

---

### 🟢 Sekolah

> Akun terbatas untuk pihak sekolah. Hanya mengelola data milik sekolahnya sendiri.

Setelah login, user role Sekolah langsung diarahkan ke **Portal Sekolah** — tampilan khusus terpisah dari dashboard admin umum.

**Bisa mengakses di Portal Sekolah:**

| Tab | Yang Bisa Dilakukan |
|---|---|
| **Beranda Portal** | Lihat profil sekolah + statistik ringkas (siswa, prestasi, berita, total poin) |
| **Siswa** | Tambah, edit, hapus siswa milik sekolah sendiri + upload foto |
| **Prestasi** | Input, edit, hapus prestasi — siswa yang bisa dipilih hanya siswa sekolah sendiri |
| **Berita** | Tulis, edit, hapus berita tentang sekolah sendiri (draft/published) |
| **Kompetisi** | Lihat (read-only) daftar kompetisi yang sudah diikuti siswa sekolahnya |

**Batasan penting:**
- Tidak bisa melihat atau mengubah data sekolah lain sama sekali
- Tidak bisa mengakses dashboard admin, data global, pengaturan, atau kelola pengguna
- Setiap operasi simpan/hapus diverifikasi di sisi server — tidak bisa dimanipulasi via URL

---

### Perbandingan ringkas

| Fitur | Admin | Editor | Sekolah |
|---|---|---|---|
| Dashboard admin | ✅ | ✅ | ❌ |
| Data Siswa (semua sekolah) | ✅ | ✅ | ❌ |
| Data Sekolah | ✅ | ✅ | ❌ |
| Kompetisi & Prestasi global | ✅ | ✅ | ❌ |
| Berita & Halaman | ✅ | ✅ | ❌ |
| Bobot & Kalkulasi | ✅ | ✅ | ❌ |
| Pesan Masuk | ✅ | ✅ | ❌ |
| Pengaturan Website | ✅ | ❌ | ❌ |
| Kelola Pengguna | ✅ | ❌ | ❌ |
| Portal Sekolah (data sendiri) | ❌ | ❌ | ✅ |

---

### Cara membuat akun baru

1. Login sebagai **Admin**.
2. Buka sidebar → **Sistem → Kelola Pengguna**.
3. Klik **Tambah User**.
4. Isi username, password, nama lengkap, dan pilih role.
5. Jika role **Sekolah**, pilih sekolah yang akan dikaitkan ke akun ini.
6. Klik **Simpan**.

User baru langsung bisa login di `admin/login.php` dengan username dan password yang sudah diisi.

---

## Struktur Folder

```
Aplikasi Lomba/
├── admin/                   ← Halaman CMS (dilindungi login)
│   ├── includes/
│   │   ├── header.php       ← Header + sidebar admin
│   │   ├── footer.php       ← Footer + script admin
│   │   └── crud.php         ← CRUD engine reusable
│   ├── index.php            ← Dashboard admin
│   ├── login.php            ← Halaman login
│   ├── logout.php
│   ├── siswa.php            ← CRUD siswa
│   ├── sekolah.php          ← CRUD sekolah
│   ├── kategori.php         ← CRUD kategori sekolah
│   ├── kompetisi.php        ← CRUD kompetisi
│   ├── prestasi.php         ← CRUD prestasi
│   ├── bobot.php            ← Konfigurasi bobot kalkulasi
│   ├── berita.php           ← CRUD berita
│   ├── halaman.php          ← CRUD halaman statis
│   └── pengaturan.php       ← Pengaturan website
├── includes/                ← Komponen inti
│   ├── config.php           ← Konfigurasi global + BASE_URL
│   ├── db.php               ← Koneksi PDO (singleton)
│   ├── functions.php        ← Fungsi bantu (kalkulasi, upload, dsb.)
│   ├── public_header.php    ← Navbar publik
│   └── public_footer.php    ← Footer publik
├── assets/
│   ├── css/style.css        ← Tema utama
│   └── js/main.js           ← Interaksi JS
├── uploads/                 ← File gambar yang diupload
├── database/
│   └── db_kompetisi_siswa.sql  ← SQL database
├── index.php                ← Beranda publik
├── kompetisi.php            ← Daftar kompetisi
├── detail-kompetisi.php
├── prestasi.php             ← Daftar prestasi
├── detail-prestasi.php
├── sekolah.php              ← Daftar sekolah
├── profil-sekolah.php
├── ranking.php              ← Ranking sekolah
├── berita.php               ← Daftar berita
├── detail-berita.php
├── tentang.php              ← Halaman tentang
└── kontak.php               ← Halaman kontak
```

---

## Fitur CMS Admin

- **Dashboard** – statistik lengkap + grafik + ranking sekolah + data terkini
- **CRUD Siswa** – tambah, edit, hapus, cari, filter, paginas, upload foto
- **CRUD Sekolah** – dengan upload logo
- **CRUD Kategori Sekolah**
- **CRUD Kompetisi** – dengan gambar dan status buka/tutup
- **CRUD Prestasi** – otomatis hitung poin berdasarkan bobot
- **Bobot & Kalkulasi** – konfigurasi bobot tingkat dan juara yang fleksibel
- **CRUD Berita** – slug otomatis dari judul, status published/draft
- **CRUD Halaman** – halaman statis website (tentang, kontak, dll.)
- **Pengaturan Website** – nama, logo, deskripsi, info footer & kontak

---

## Kalkulasi Poin Prestasi

Sistem menghitung poin setiap prestasi secara otomatis menggunakan rumus:

```
Poin = Bobot Juara × Bobot Tingkat
```

Kedua nilai bobot diambil dari tabel `bobot_prestasi` di database dan **dapat diubah admin** kapan saja melalui menu **Bobot & Kalkulasi** di CMS, tanpa perlu menyentuh kode.

---

### Bobot default

**Bobot Tingkat Kompetisi**

| Tingkat | Bobot |
|---|---|
| Kabupaten/Kota | 1 |
| Provinsi | 2 |
| Nasional | 3 |
| Internasional | 4 |

**Bobot Peringkat Juara**

| Peringkat | Bobot |
|---|---|
| Juara 1 | 5 |
| Juara 2 | 3 |
| Juara 3 | 2 |
| Harapan 1 | 1 |
| Finalis | 0.5 |

---

### Contoh perhitungan

| Prestasi | Bobot Juara | Bobot Tingkat | Poin |
|---|---|---|---|
| Juara 1 Internasional | 5 | 4 | **20** |
| Juara 1 Nasional | 5 | 3 | **15** |
| Juara 2 Nasional | 3 | 3 | **9** |
| Juara 1 Provinsi | 5 | 2 | **10** |
| Juara 3 Kabupaten/Kota | 2 | 1 | **2** |
| Finalis Nasional | 0.5 | 3 | **1.5** |

---

### Bagaimana poin digunakan

- **Poin per prestasi** — ditampilkan di halaman detail prestasi, daftar prestasi, dan detail kompetisi.
- **Total poin siswa** — jumlah seluruh poin dari semua prestasi yang diraih siswa tersebut.
- **Total poin sekolah** — jumlah poin dari semua prestasi seluruh siswa yang terdaftar di sekolah tersebut. Dipakai untuk menentukan peringkat di halaman Ranking.
- **Ranking sekolah** — sekolah diurutkan dari total poin tertinggi ke terendah. Jika total poin sama, sekolah dengan jumlah prestasi terbanyak menempati peringkat lebih tinggi.

---

### Cara mengubah bobot

1. Login ke CMS Admin (`admin/login.php`).
2. Buka menu **Bobot & Kalkulasi** di sidebar.
3. Ubah nilai bobot pada kolom input di tabel.
4. Klik **Simpan Bobot**.

Ranking sekolah dan poin prestasi seluruh halaman publik langsung diperbarui menggunakan nilai bobot baru — tidak ada data yang perlu dihitung ulang secara manual karena kalkulasi dilakukan langsung via SQL saat halaman dimuat.

---

### Implementasi teknis

Kalkulasi poin ada di `includes/functions.php`:

```php
// Poin satu prestasi (PHP)
function hitung_poin(string $tingkat, string $juara): float
{
    $b = get_bobot();                        // ambil bobot dari DB
    return round(($b['juara'][$juara] ?? 0) * ($b['tingkat'][$tingkat] ?? 0), 2);
}

// SQL per baris — untuk SELECT tanpa GROUP BY
function sql_poin_row(string $ap = 'p', string $ak = 'k'): string
{
    return "COALESCE(
        (SELECT bobot FROM bobot_prestasi WHERE jenis='juara'   AND nama = {$ap}.juara   LIMIT 1) *
        (SELECT bobot FROM bobot_prestasi WHERE jenis='tingkat' AND nama = {$ak}.tingkat LIMIT 1),
    0)";
}

// SQL aggregate — untuk SELECT dengan GROUP BY (ranking sekolah)
function sql_poin(string $ap = 'p', string $ak = 'k'): string
{
    return "COALESCE(SUM(
        (SELECT bobot FROM bobot_prestasi WHERE jenis='juara'   AND nama = {$ap}.juara) *
        (SELECT bobot FROM bobot_prestasi WHERE jenis='tingkat' AND nama = {$ak}.tingkat)
    ), 0)";
}
```

> **Catatan:** `sql_poin_row()` dipakai di halaman daftar prestasi dan admin CRUD (query tanpa GROUP BY).  
> `sql_poin()` dipakai di `ranking_sekolah()` dan profil sekolah (query dengan GROUP BY/agregasi).


---

## Keamanan

- Semua query menggunakan **prepared statements PDO** (mencegah SQL injection)
- Halaman CMS dilindungi **session PHP** (redirect ke login jika belum auth)
- Upload gambar: hanya ekstensi gambar, validasi `getimagesize()`, maks 2 MB
- Folder `includes/` dan `database/` diblokir via `.htaccess`
- Error database tidak ditampilkan ke pengunjung publik

---

## Catatan

- Project menggunakan path absolut + deteksi `BASE_URL` otomatis, cocok untuk folder dengan nama apa pun di htdocs.
- Password admin disimpan plain text sesuai kebutuhan demo.
- Chart menggunakan **Chart.js 4** (CDN) tanpa dependensi tambahan.
