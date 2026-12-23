-- Akun demo (alternatif jika tidak memakai setup.php).
--   admin@carfit.com / Admin@12345   (admin)
--   user@carfit.com  / User@12345    (pengguna)
-- Hash bcrypt di bawah kompatibel dengan password_verify() PHP.
-- GANTI sandi ini sebelum aplikasi dipakai di luar komputer lokal.
USE carfit;
INSERT IGNORE INTO users (name, email, password_hash, role, status) VALUES
  ('Administrator', 'admin@carfit.com', '$2b$12$e/zuOJH7lY02owwhxGfcLOmXbfkvyoK2pGLz6W03rj4DqMTXxca96', 'admin', 'active'),
  ('Pengguna Demo', 'user@carfit.com',  '$2b$12$bcMMmiy7x1D35q9.GjznwectiQbgnUEtrUEB.BJNTk9PFtsmjTQKG', 'user',  'active');
