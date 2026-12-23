<?php
require __DIR__ . '/includes/bootstrap.php';
$page = ['title' => 'Detail Mobil | CarFit', 'description' => 'Lihat spesifikasi, harga, dan estimasi biaya kepemilikan mobil melalui CarFit.'];
require __DIR__ . '/includes/header.php';
?>
    <main id="main">

        <div class="container">
            <div class="breadcrumb">
                <a href="catalog.php">Katalog Mobil</a>
                <span>/</span>
                <span id="breadcrumbCar">Detail Mobil</span>
            </div>
        </div>

        <section class="detail-section">
            <div class="container">
                <div class="detail-layout">
                    <div class="detail-image" id="detailImage"></div>
                    <div class="detail-info">
                        <span class="detail-brand"></span>
                        <h1></h1>
                        <p class="detail-meta"></p>
                        <div class="detail-price"></div>
                        <p class="detail-description"></p>
                        <div class="detail-actions">
                            <a href="analysis.php" class="btn btn-primary">Analisis Kemampuan Saya</a>
                            <a href="catalog.php" class="btn btn-secondary">Kembali ke Katalog</a>
                        </div>
                    </div>
                </div>

                <section class="specification-section">
                    <div class="section-heading">
                        <h2>Spesifikasi mobil</h2>
                        <p>Data ini menjadi dasar estimasi biaya pembelian dan kepemilikan.</p>
                    </div>
                    <div class="specification-grid"></div>
                </section>

                <section class="ownership-section">
                    <div class="section-heading">
                        <h2>CarFit tidak hanya melihat harga</h2>
                        <p>Biaya membeli dan biaya memiliki dihitung terpisah agar kemampuan Anda terlihat jelas.</p>
                    </div>
                    <div class="ownership-grid">
                        <article class="ownership-card">
                            <h3>Energi</h3>
                            <p>Mengikuti jarak tempuh, konsumsi kendaraan, dan harga energi.</p>
                            <div class="ownership-formula">Jarak bulanan ÷ konsumsi × harga energi</div>
                        </article>
                        <article class="ownership-card">
                            <h3>Pajak</h3>
                            <p>Pajak tahunan dibagi menjadi pengeluaran bulanan.</p>
                            <div class="ownership-formula">Pajak tahunan ÷ 12</div>
                        </article>
                        <article class="ownership-card">
                            <h3>Servis</h3>
                            <p>Perawatan berkala dihitung sebagai pengeluaran rutin.</p>
                            <div class="ownership-formula">Servis tahunan ÷ 12</div>
                        </article>
                        <article class="ownership-card">
                            <h3>Cadangan perbaikan</h3>
                            <p>Dana untuk perbaikan di luar perawatan rutin.</p>
                            <div class="ownership-formula">Cadangan tahunan ÷ 12</div>
                        </article>
                    </div>
                </section>

                <section class="detail-cta">
                    <div class="quick-action">
                        <div>
                            <h2>Apakah mobil ini sesuai kemampuan Anda?</h2>
                            <p>Masukkan kondisi keuangan dan metode pembelian untuk mendapatkan hasil berdasarkan aturan CarFit.</p>
                        </div>
                        <a href="analysis.php" class="btn btn-primary">Mulai Analisis</a>
                    </div>
                </section>
            </div>
        </section>

    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
