# Struktur database `carfit`

| Tabel | Isi | Relasi |
|---|---|---|
| `users` | akun, hash sandi, role (`user`/`admin`), status (`active`/`inactive`) | — |
| `brands` | merek; `is_base=1` untuk merek bawaan | — |
| `cars` | data mobil, `status` (`published`/`draft`), nama file foto | `brand_id` → `brands` (RESTRICT) |
| `financial_profiles` | satu profil per pengguna | `user_id` → `users` (CASCADE) |
| `analysis_histories` | riwayat; menyimpan snapshot mobil, profil, opsi, hasil (JSON) | `user_id` → `users` (CASCADE), `car_id` → `cars` (SET NULL) |
| `activity_logs` | log aktivitas penting | `user_id` → `users` (SET NULL) |
| `login_attempts` | pembatasan percobaan login | — |

Catatan desain:
- Riwayat menyimpan **snapshot**, sehingga mengubah/menghapus mobil tidak mengubah hasil lama.
- `analysis_histories.signature` (SHA-256) mencegah riwayat identik ganda; maks. 50 riwayat per pengguna.
- Pajak, servis, dan cadangan perbaikan disimpan per tahun; dibagi 12 saat dihitung.
- Indeks: `cars(status, price)`, `analysis_histories(user_id, created_at)`, `(created_at)`, `(status)`.
