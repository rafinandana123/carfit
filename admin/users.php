<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$page = ['title' => 'Pengguna | Admin CarFit', 'description' => 'Kelola akun pengguna CarFit.'];
$adminTab = 'users';
$pageScripts = ['assets/js/admin.js'];
require __DIR__ . '/../includes/header.php';
?>
    <main id="main">
        <section class="page-header ph-compact">
            <div class="container">
                <h1>Kelola pengguna</h1>
                <p>Lihat akun terdaftar, ubah peran, nonaktifkan akun, atau reset kata sandi.</p>
            </div>
        </section>

        <div class="container admin-main" id="usersAdmin">
            <?php require __DIR__ . '/../includes/admin_tabs.php'; ?>

            <section class="admin-panel">
                <div class="admin-toolbar">
                    <h2>Daftar pengguna <small id="usersTotal"></small></h2>
                    <div class="admin-toolbar-actions">
                        <input type="search" id="userSearch" placeholder="Cari nama atau email…" aria-label="Cari pengguna" maxlength="60">
                        <select id="roleFilter" aria-label="Filter peran">
                            <option value="">Semua peran</option><option value="user">Pengguna</option><option value="admin">Admin</option>
                        </select>
                        <select id="userStatusFilter" aria-label="Filter status">
                            <option value="">Semua status</option><option value="active">Aktif</option><option value="inactive">Nonaktif</option>
                        </select>
                        <select id="userSort" aria-label="Urutkan">
                            <option value="">Terbaru</option><option value="name">Nama A–Z</option><option value="login">Login terakhir</option>
                        </select>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Pengguna</th><th>Peran</th><th>Status</th><th>Profil</th><th>Analisis</th><th>Login terakhir</th><th>Aksi</th></tr></thead>
                        <tbody id="userRows"><tr><td colspan="7">Memuat…</td></tr></tbody>
                    </table>
                </div>
                <nav class="pager" id="userPager" aria-label="Halaman pengguna" hidden></nav>
                <small class="admin-note">Akun Anda sendiri dan admin aktif terakhir tidak dapat dinonaktifkan, diturunkan, atau dihapus. Menghapus pengguna ikut menghapus profil dan riwayat analisisnya.</small>
            </section>
        </div>
    </main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
