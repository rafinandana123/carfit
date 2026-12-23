<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once CF_ROOT . '/includes/cars.php';
require_admin();
$page = ['title' => 'Data Mobil | Admin CarFit', 'description' => 'Kelola data mobil CarFit.'];
$adminTab = 'cars';
$pageScripts = ['assets/js/admin.js'];
require __DIR__ . '/../includes/header.php';
?>
    <main id="main">
        <section class="page-header ph-compact">
            <div class="container">
                <h1>Kelola data mobil</h1>
                <p>Atur harga, konsumsi energi, pajak, servis, foto, dan status publikasi. Perubahan dipakai oleh katalog, detail, dan analisis.</p>
            </div>
        </section>

        <div class="container admin-main" id="carsAdmin">
            <?php require __DIR__ . '/../includes/admin_tabs.php'; ?>

            <section class="admin-panel">
                <div class="admin-toolbar">
                    <h2>Daftar mobil <small id="carsTotal"></small></h2>
                    <div class="admin-toolbar-actions">
                        <input type="search" id="carSearch" placeholder="Cari merek, model, tahun…" aria-label="Cari mobil" maxlength="60">
                        <select id="brandFilter" aria-label="Filter merek"><option value="">Semua merek</option></select>
                        <select id="statusFilter" aria-label="Filter status">
                            <option value="">Semua status</option>
                            <option value="published">Dipublikasikan</option>
                            <option value="draft">Draf</option>
                        </select>
                        <select id="sortCars" aria-label="Urutkan">
                            <option value="">Merek A–Z</option>
                            <option value="newest">Terbaru ditambahkan</option>
                            <option value="price-asc">Harga terendah</option>
                            <option value="price-desc">Harga tertinggi</option>
                            <option value="year-desc">Tahun terbaru</option>
                        </select>
                        <button type="button" class="btn btn-primary" id="addCar">+ Tambah Mobil</button>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Foto</th><th>Mobil</th><th>Kategori</th><th>Harga</th><th>Konsumsi</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody id="carRows"><tr><td colspan="7">Memuat…</td></tr></tbody>
                    </table>
                </div>
                <nav class="pager" id="carPager" aria-label="Halaman data mobil" hidden></nav>
                <small class="admin-note">Pajak, servis, dan cadangan perbaikan dihitung per tahun, lalu dibagi 12 untuk biaya bulanan. Mobil berstatus draf tidak tampil di katalog dan analisis.</small>
            </section>


            <dialog id="carDialog">
                <h2 id="dialogTitle">Tambah mobil</h2>
                <form id="carForm" novalidate>
                    <input type="hidden" name="id" id="carId" value="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="brand">Merek</label>
                            <select id="brand" name="brand" required><option value="">Pilih merek…</option></select>
                        </div>
                        <div class="form-group" id="brandOtherWrap" hidden>
                            <label for="brandOther">Nama merek baru</label>
                            <input type="text" id="brandOther" name="brandOther" placeholder="Contoh: Subaru" autocomplete="off" maxlength="60">
                            <small>Setelah disimpan, merek ini otomatis tersedia di dropdown.</small>
                        </div>
                        <div class="form-group">
                            <label for="name">Model</label>
                            <input id="name" name="name" type="text" placeholder="Avanza 1.3 G M/T" required maxlength="120">
                        </div>
                        <div class="form-group">
                            <label for="year">Tahun</label>
                            <input id="year" name="year" type="number" min="1990" max="2100" required>
                        </div>
                        <div class="form-group">
                            <label for="body_type">Kategori</label>
                            <select id="body_type" name="body_type">
                                <?php foreach (CF_BODY_TYPES as $b): ?><option value="<?= e($b) ?>"><?= e($b) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="cond">Kondisi</label>
                            <select id="cond" name="cond"><option value="Bekas">Bekas</option><option value="Baru">Baru</option></select>
                        </div>
                        <div class="form-group">
                            <label for="energy">Jenis energi</label>
                            <select id="energy" name="energy"><option value="Bensin">Bensin</option><option value="Diesel">Diesel</option><option value="Listrik">Listrik</option></select>
                        </div>
                        <div class="form-group">
                            <label for="status">Status publikasi</label>
                            <select id="status" name="status"><option value="published">Dipublikasikan</option><option value="draft">Draf (disembunyikan)</option></select>
                        </div>
                        <div class="form-group photo-form-group">
                            <label for="carImage">Foto mobil</label>
                            <input type="file" id="carImage" name="carImage" accept="image/jpeg,image/png,image/webp">
                            <small>JPG, PNG, atau WebP. Maksimal 2 MB (foto besar otomatis diperkecil).</small>
                            <img id="carImagePreview" src="" alt="Pratinjau foto mobil" hidden>
                            <label class="check-inline" id="removeImageWrap" hidden><input type="checkbox" id="removeImage"> Hapus foto saat ini</label>
                        </div>
                        <div class="form-group">
                            <label for="kmpl">Konsumsi (km/L atau km/kWh)</label>
                            <input id="kmpl" name="kmpl" type="number" min="0.01" step="any" required>
                        </div>
                        <div class="form-group">
                            <label for="price">Harga mobil (Rp)</label>
                            <input id="price" name="price" type="number" min="1" step="1" required>
                        </div>
                        <div class="form-group">
                            <label for="energy_price">Harga energi (Rp per liter/kWh)</label>
                            <input id="energy_price" name="energy_price" type="number" min="0" step="any" required>
                        </div>
                        <div class="form-group">
                            <label for="tax">Pajak tahunan (Rp)</label>
                            <input id="tax" name="tax" type="number" min="0" step="1" required>
                        </div>
                        <div class="form-group">
                            <label for="service">Servis tahunan (Rp)</label>
                            <input id="service" name="service" type="number" min="0" step="1" required>
                        </div>
                        <div class="form-group">
                            <label for="reserve">Dana perbaikan tahunan (Rp)</label>
                            <input id="reserve" name="reserve" type="number" min="0" step="1" required>
                        </div>
                        <div class="form-group">
                            <label for="initial">Biaya awal lain (Rp)</label>
                            <input id="initial" name="initial" type="number" min="0" step="1" required>
                        </div>
                    </div>
                    <div class="admin-form-actions">
                        <button type="button" class="btn btn-secondary" id="cancelDialog">Batal</button>
                        <button type="submit" class="btn btn-primary" id="saveCar">Simpan</button>
                    </div>
                </form>
            </dialog>
        </div>
    </main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
