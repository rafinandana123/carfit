<?php
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Katalog Mobil | CarFit', 'description' => 'Jelajahi katalog mobil CarFit berdasarkan merek, kondisi, dan harga.'];
require __DIR__ . '/includes/header.php';
?>
    <main id="main">

        <section class="page-header ph-car">
            <svg class="ph-silhouette" viewBox="0 0 400 160" aria-hidden="true"><use href="#car"/></svg>
            <div class="container">
                <h1>Temukan mobil yang sesuai kebutuhan Anda.</h1>
                <p>Jelajahi kendaraan berdasarkan merek, kondisi, dan harga. Pilih mobil untuk melihat detail dan menganalisis kemampuan finansial Anda.</p>
            </div>
        </section>

        <section class="catalog-section">
            <div class="container catalog-layout">
                <aside class="catalog-filter" aria-label="Filter mobil">
                    <div class="filter-header">
                        <h3>Filter mobil</h3>
                        <button type="button" id="resetFilters">Reset</button>
                    </div>
                    <div class="filter-group">
                        <label for="searchCars">Cari mobil</label>
                        <input type="search" id="searchCars" name="q" placeholder="Nama, merek, atau tahun" maxlength="60" autocomplete="off">
                    </div>
                    <div class="filter-group">
                        <label for="brand">Merek</label>
                        <select id="brand" name="brand"><option value="">Semua Merek</option></select>
                    </div>
                    <div class="filter-group">
                        <label for="bodyType">Kategori</label>
                        <select id="bodyType" name="body_type"><option value="">Semua Kategori</option></select>
                    </div>
                    <div class="filter-group">
                        <label for="condition">Kondisi</label>
                        <select id="condition" name="condition">
                            <option value="">Semua Kondisi</option>
                            <option value="Baru">Baru</option>
                            <option value="Bekas">Bekas</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="price">Harga maksimal</label>
                        <select id="price" name="price">
                            <option value="">Semua Harga</option>
                            <option value="100000000">Rp100 Juta</option>
                            <option value="150000000">Rp150 Juta</option>
                            <option value="200000000">Rp200 Juta</option>
                            <option value="300000000">Rp300 Juta</option>
                        </select>
                    </div>
                    <button type="button" class="btn btn-primary filter-button" id="applyFilters">Terapkan Filter</button>
                </aside>

                <div class="catalog-content">
                    <div class="catalog-top">
                        <div>
                            <h2>Pilihan mobil</h2>
                            <p id="catalogCount" aria-live="polite"></p>
                        </div>
                        <select id="sortCars" aria-label="Urutkan kendaraan">
                            <option value="">Urutkan</option>
                            <option value="price-asc">Harga Terendah</option>
                            <option value="price-desc">Harga Tertinggi</option>
                            <option value="year-desc">Tahun Terbaru</option>
                        </select>
                    </div>
                    <div class="catalog-grid" id="catalogGrid"></div>
                    <p id="emptyCatalog" hidden aria-live="polite">Tidak ada mobil yang sesuai dengan filter. Coba ubah kriteria pencarian.</p>
                    <nav class="pager" id="pagination" aria-label="Halaman katalog" hidden></nav>
                </div>
            </div>
        </section>

    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
