<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$page = ['title' => 'Merek | Admin CarFit', 'description' => 'Kelola merek mobil CarFit.'];
$adminTab = 'brands';
$pageScripts = ['assets/js/admin.js'];
require __DIR__ . '/../includes/header.php';
?>
    <main id="main">
        <section class="page-header ph-compact">
            <div class="container">
                <h1>Kelola merek</h1>
                <p>Tambah, ubah nama, atau hapus merek mobil. Perubahan nama merek ikut memperbarui semua mobil yang memakainya.</p>
            </div>
        </section>

        <div class="container admin-main" id="brandsAdmin">
            <?php require __DIR__ . '/../includes/admin_tabs.php'; ?>

            <section class="admin-panel">
                <div class="admin-toolbar">
                    <h2>Daftar merek <small id="brandsTotal"></small></h2>
                    <div class="admin-toolbar-actions">
                        <input type="search" id="brandSearch" placeholder="Cari merek…" aria-label="Cari merek" maxlength="60">
                        <select id="brandSource" aria-label="Filter sumber">
                            <option value="">Semua sumber</option>
                            <option value="base">Bawaan</option>
                            <option value="custom">Tambahan admin</option>
                        </select>
                        <form class="brand-add" id="addBrandForm">
                            <input type="text" id="newBrand" placeholder="Tambah merek baru…" aria-label="Nama merek baru" autocomplete="off" maxlength="60">
                            <button type="submit" class="btn btn-primary">Tambah</button>
                        </form>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Merek</th><th>Jumlah mobil</th><th>Sumber</th><th>Aksi</th></tr></thead>
                        <tbody id="brandRows"><tr><td colspan="4">Memuat…</td></tr></tbody>
                    </table>
                </div>
                <nav class="pager" id="brandPager" aria-label="Halaman merek" hidden></nav>
                <small class="admin-note">Merek bawaan tidak dapat diubah atau dihapus. Merek tambahan hanya bisa dihapus jika tidak dipakai mobil.</small>
            </section>
        </div>
    </main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
