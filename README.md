# CarFit – Sistem Rekomendasi Mobil

## Identitas Mahasiswa

| Keterangan | Informasi |
|---|---|
| Nama | Adewidya Rafi Nandana |
| NIM | **2405101057** |
| Kelas | **5D** |
| Program Studi | Teknik Informatika |
| Universitas | Universitas PGRI Madiun |
| Mata Kuliah | Pemrograman Web Dasar |
| Tahun Akademik | 2025/2026 |

## 1. Deskripsi Aplikasi

**CarFit** merupakan aplikasi berbasis web yang dikembangkan untuk membantu pengguna mendapatkan rekomendasi mobil berdasarkan kebutuhan dan kondisi finansial pengguna.

Aplikasi ini menyediakan fitur katalog mobil, analisis kesesuaian mobil, serta pengelolaan data melalui halaman administrator. CarFit dikembangkan menggunakan PHP Native dan MySQL sebagai sistem pengelolaan basis datanya.

Proyek ini dibuat sebagai pemenuhan tugas Ujian Akhir Semester (UAS) mata kuliah Pemrograman Web Dasar.

## 2. Teknologi yang Digunakan

Teknologi yang digunakan dalam pengembangan aplikasi CarFit:

- **HTML5** – Membuat struktur halaman web.
- **CSS3** – Mengatur tampilan dan desain antarmuka.
- **JavaScript** – Mendukung interaksi pada halaman web.
- **PHP Native** – Mengembangkan proses backend dan logika aplikasi.
- **MySQL/MariaDB** – Mengelola basis data.
- **Apache** – Menjalankan aplikasi melalui web server.
- **XAMPP** – Lingkungan pengembangan lokal.

## 3. Fitur Aplikasi

Beberapa fitur yang tersedia pada CarFit:

### Pengguna
- Halaman beranda.
- Registrasi dan login pengguna.
- Katalog mobil.
- Detail informasi mobil.
- Profil pengguna.
- Analisis kesesuaian mobil berdasarkan kebutuhan dan kondisi finansial.
- Hasil rekomendasi mobil.
- Riwayat analisis.

### Administrator
- Dashboard administrator.
- Pengelolaan data mobil.
- Pengelolaan merek mobil.
- Pengelolaan pengguna.
- Pemantauan aktivitas dan statistik aplikasi.

## 4. Struktur Folder

```text
carfit/
├── admin/          # Halaman administrator
├── api/            # Endpoint aplikasi
├── assets/         # CSS, JavaScript, dan aset tampilan
├── config/         # Konfigurasi aplikasi dan database
├── database/       # File SQL database
├── docs/           # Dokumentasi proyek
├── includes/       # Komponen PHP yang digunakan bersama
├── screenshots/    # Dokumentasi tangkapan layar aplikasi
├── uploads/        # File unggahan aplikasi
├── .gitignore
├── .htaccess
├── README.md
├── index.php
├── auth.php
├── catalog.php
├── detail.php
├── dashboard.php
├── analysis.php
├── result.php
└── profile.php
```

## 5. Persyaratan Menjalankan Aplikasi

Sebelum menjalankan aplikasi, pastikan perangkat sudah memiliki:

- XAMPP atau web server sejenis.
- PHP 8.2 atau versi yang kompatibel.
- MySQL/MariaDB.
- Browser web.

## 6. Cara Instalasi dan Menjalankan Aplikasi

1. Clone repository CarFit:

   ```bash
   git clone https://github.com/rafinandana123/carfit.git
   ```

2. Pindahkan folder `carfit` ke direktori web server XAMPP.

   Contoh pada Linux:

   ```bash
   sudo cp -r carfit /opt/lampp/htdocs/
   ```

3. Jalankan Apache dan MySQL melalui XAMPP.

4. Buka phpMyAdmin melalui browser:

   ```text
   http://localhost/phpmyadmin
   ```

5. Buat database dengan nama:

   ```text
   carfit
   ```

6. Import file SQL dari folder `database/` sesuai urutan dan petunjuk yang tersedia pada proyek.

7. Sesuaikan konfigurasi database pada file konfigurasi lokal. Gunakan file contoh konfigurasi apabila tersedia.

8. Pastikan konfigurasi koneksi database sudah sesuai dengan pengaturan MySQL lokal.

9. Buka aplikasi melalui browser:

   ```text
   http://localhost/carfit/
   ```

## 7. Database

Database aplikasi menggunakan MySQL/MariaDB.

File database tersedia pada folder `database/`, yang mencakup struktur tabel dan data awal aplikasi.

Database digunakan untuk menyimpan data seperti:

- Data pengguna.
- Data merek mobil.
- Data mobil.
- Profil finansial pengguna.
- Riwayat analisis.
- Log aktivitas.
- Data pendukung aplikasi lainnya.

## 8. Dokumentasi Screenshot

Dokumentasi tampilan aplikasi tersedia pada folder:

```text
screenshots/
```
[Lihat](./screenshots/)

Folder tersebut berisi tangkapan layar aplikasi CarFit yang menunjukkan tampilan dan fitur utama sistem.

## 9. Repository GitHub

Source code aplikasi dapat diakses melalui:

https://github.com/rafinandana123/carfit

## 10. Penutup

CarFit dikembangkan sebagai proyek pembelajaran dalam penerapan konsep pemrograman web, pengolahan database, serta integrasi frontend dan backend menggunakan PHP Native dan MySQL.

Melalui proyek ini, diharapkan mahasiswa dapat memahami proses pengembangan aplikasi web secara terintegrasi, mulai dari perancangan antarmuka hingga pengelolaan data.
