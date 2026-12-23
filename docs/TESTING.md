# Panduan pengujian manual

Jalankan berurutan setelah instalasi. Buka DevTools → Console dan Network; tidak boleh ada error merah.

**Akun**
1. Daftar akun baru (sandi `abc12345`) → muncul "Pendaftaran berhasil" → masuk → diarahkan ke Profil.
2. Daftar dengan email yang sama → ditolak. Sandi `abcdefgh` (tanpa angka) → ditolak.
3. Login dengan sandi salah → "Email atau kata sandi tidak sesuai". Ulangi 6× → diblokir 15 menit.
4. Klik Keluar → kembali ke halaman masuk; tombol Back tidak membuka dashboard lagi (data tidak termuat / dialihkan).

**Hak akses**
5. Tanpa login buka `/dashboard.php`, `/profile.php`, `/admin/index.php` → dialihkan ke `/auth.php`.
6. Login sebagai pengguna biasa, buka `/admin/index.php` → dialihkan ke dashboard.
7. Login sebagai pengguna, buka `/api/admin/stats.php` → JSON `403`.

**Profil, analisis, riwayat**
8. Isi profil (penghasilan 8.000.000, pengeluaran 3.000.000, cicilan 500.000, tabungan 40.000.000, 1000 km, Kerja, Kredit DP 30.000.000, tenor 48) → dashboard menampilkan rekomendasi.
9. Analisis Toyota Avanza dengan nilai di atas → hasil harus: cicilan Rp3.300.000, beban ≈ Rp4.366.667, rasio ≈ 54,6%, status **PERLU PERTIMBANGAN**.
10. Ubah tenor 50 → ditolak (kelipatan 12). DP lebih besar dari harga → ditolak.
11. Riwayat muncul di dashboard; "Lihat Hasil" membuka `result.php?id=…`; "Hapus" menghapus satu; "Hapus Riwayat" menghapus semua.
12. Login sebagai pengguna lain → riwayat dan profil **tidak** terlihat. Buka `result.php?id=` milik akun lain → "tidak ditemukan".
13. Tombol "Cetak / Simpan PDF" membuka dialog cetak tanpa navbar/footer.

**Katalog**
14. Cari "avanza", filter merek/kategori/kondisi/harga, urutkan, pagination (jika >9 mobil).

**Admin**
15. Ringkasan: angka dan grafik sesuai isi tabel (cek di phpMyAdmin); setelah membuat analisis, jumlahnya bertambah.
16. Tambah mobil dengan foto JPG < 2 MB → muncul di katalog. Edit harga → terlihat di katalog dan analisis.
17. Unggah file `.php` yang diganti nama `.jpg` → ditolak. Unggah gambar > 2 MB → diperkecil atau ditolak.
18. Ubah status ke Draf → mobil hilang dari katalog dan analisis. Hapus mobil → riwayat lama tetap bisa dibuka.
19. Pengguna: nonaktifkan akun → akun itu tidak bisa login. Reset sandi → sandi sementara tampil sekali. Admin tidak bisa menonaktifkan/menghapus dirinya.
20. Matikan MySQL (`sudo /opt/lampp/lampp stopmysql`) → halaman menampilkan pesan "Database tidak dapat dihubungi" tanpa detail internal.
21. Resize jendela (≈1100, 820, 600, 375 px): tidak ada elemen terpotong.
