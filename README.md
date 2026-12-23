# CarFit — Pilih Mobil Sesuai Kemampuan

Aplikasi web untuk menilai apakah sebuah mobil sesuai dengan kemampuan finansial: dana awal,
cicilan, dan biaya kepemilikan bulanan dibandingkan dengan penghasilan.

**Teknologi:** HTML5, CSS3, JavaScript (Fetch API), PHP 8 (PDO), MariaDB/MySQL, Apache.
Tanpa framework. Tampilan dan rumus dari proyek awal dipertahankan.

## Instalasi di LAMPP (Linux)

1. **Ekstrak** folder `carfit` ke `/opt/lampp/htdocs/` sehingga ada `/opt/lampp/htdocs/carfit/index.php`.
2. **Jalankan** Apache dan MySQL:
   ```bash
   sudo /opt/lampp/lampp start
   ```
3. **Izin folder upload** (penting di Linux, Apache berjalan sebagai user `daemon`):
   ```bash
   sudo chown -R daemon:daemon /opt/lampp/htdocs/carfit/uploads
   sudo chmod -R 755 /opt/lampp/htdocs/carfit/uploads
   ```
4. **Buka wizard** `http://localhost/carfit/setup.php`:
   semua poin pemeriksaan harus hijau → isi nama/email/sandi admin → **Pasang CarFit**.
   Wizard membuat database `carfit`, tabel, data awal (17 merek, 10 mobil), dan akun admin.
5. **Buka** `http://localhost/carfit/` lalu masuk. Setelah selesai, sebaiknya hapus `setup.php`.

Windows/macOS (XAMPP): sama, foldernya `C:\xampp\htdocs\carfit` / `/Applications/XAMPP/htdocs/carfit`;
langkah izin folder biasanya tidak diperlukan di Windows.

### Alternatif tanpa wizard (phpMyAdmin)
Impor berurutan: `database/schema.sql` → `database/seed.sql` → `database/seed_users.sql`
(akun demo di bawah). Ganti sandi bawaan sebelum dipakai di luar komputer lokal.

### Konfigurasi koneksi database
Bawaan: host `127.0.0.1`, port `3306`, database `carfit`, user `root`, sandi kosong (default LAMPP/XAMPP).
Untuk mengubah, salin `config/config.local.example.php` menjadi `config/config.local.php` dan edit.
Folder aplikasi di `htdocs` dikenali otomatis (tidak harus bernama `carfit`).
Set `'debug' => true` di config.local.php hanya saat pengembangan.

## Akun demo
| Peran | Email | Sandi |
|---|---|---|
| Admin | `admin@carfit.com` | `Admin@12345` (atau yang Anda isi di wizard) |
| Pengguna | `user@carfit.com` | `User@12345` |

Akun baru bisa dibuat lewat **Daftar** di halaman masuk (sandi min. 8 karakter, huruf + angka).

## Fitur
**Pengunjung:** beranda dengan contoh perhitungan nyata dari server, katalog (cari, filter merek/kategori/kondisi/harga,
urutan, pagination), detail mobil.
**Pengguna:** registrasi, login/logout (session PHP), profil finansial, dashboard rekomendasi, analisis
(tunai/kredit, DP, tenor 12–84 bulan, bunga flat 8%/tahun, tujuan kerja/keluarga/hobi), visualisasi komposisi biaya,
hasil dengan status Sesuai / Perlu Pertimbangan / Belum Sesuai, riwayat tersimpan per akun (lihat, analisis ulang, hapus),
cetak/simpan PDF lewat dialog cetak browser.
**Admin:** ringkasan (statistik dan grafik dari database: analisis per hari/bulan, mobil per merek, hasil analisis,
kategori), CRUD mobil dengan upload foto dan status publikasi (dipublikasikan/draf), pencarian/filter/urutan/pagination,
kelola merek, kelola pengguna (nonaktifkan, ubah peran, reset sandi, hapus), log aktivitas admin.

## Struktur proyek
```
carfit/
├─ index.php catalog.php detail.php auth.php      halaman publik
├─ profile.php dashboard.php analysis.php result.php   halaman pengguna (wajib login)
├─ setup.php                                      wizard instalasi (hanya dari localhost)
├─ admin/        index.php cars.php users.php     halaman admin (wajib role admin)
├─ api/          auth, cars, demo, profile, recommendations, analyze, history
│  └─ admin/     stats, cars, brands, users
├─ includes/     bootstrap, calc (rumus), cars, upload, header, footer, admin_tabs
├─ config/       config.php, config.local.example.php
├─ database/     schema.sql, seed.sql, seed_users.sql
├─ assets/       css/style.css, js/main.js, js/admin.js, images/
├─ uploads/cars/ foto mobil (skrip tidak boleh dijalankan di sini)
└─ docs/         DATABASE.md, TESTING.md
```

## Keamanan yang diterapkan
- Sandi: `password_hash()` / `password_verify()`; tidak ada kredensial di JavaScript.
- Autentikasi dan hak akses diperiksa **di server** (halaman dan API); `localStorage` tidak dipakai untuk autentikasi.
- Semua query memakai **PDO prepared statements** (native, bukan emulasi).
- XSS: output PHP lewat `htmlspecialchars`, output JS lewat `esc()`; CSP ketat (`script-src 'self'`).
- CSRF: token per sesi, wajib di header `X-CSRF-Token` untuk semua permintaan non-GET.
- Sesi: cookie `HttpOnly`, `SameSite=Lax`, `session_regenerate_id` saat login, mode strict.
- Brute-force: maks. 5 gagal/email dan 30/IP per 15 menit.
- Upload foto: batas 2 MB, validasi MIME (finfo) + isi gambar, nama acak, disimpan ulang lewat GD,
  `.htaccess` melarang eksekusi skrip di `uploads/`.
- Kalkulasi dan riwayat dihitung di server; pengguna hanya bisa melihat/menghapus riwayat miliknya.
- Pesan error ke pengguna tidak membocorkan detail internal (detail masuk log PHP).
- Folder `config/`, `includes/`, `database/`, `docs/` diblokir dari akses web (`.htaccess`).

## Catatan
- Perhitungan adalah **simulasi** (bunga sederhana/flat 8%), bukan penawaran lembaga pembiayaan.
  Batas rasio 30/25/10% adalah parameter internal CarFit, bukan standar OJK/BI.
- Fitur tambahan opsional (komparasi mobil, favorit) belum dibuat; PDF memakai fitur cetak browser.
- `.htaccess` membutuhkan `AllowOverride All` (bawaan XAMPP/LAMPP). Jika dimatikan, proteksi folder
  tidak aktif; pastikan setelan Apache Anda mengizinkannya.
