<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$page = ['title' => 'Dashboard | CarFit', 'description' => 'Dashboard CarFit: ringkasan finansial dan rekomendasi mobil sesuai kemampuan.'];
require __DIR__ . '/includes/header.php';
?>
    <main id="main">

        <section class="cockpit">
            <div class="container">
                <div class="cockpit-top">
                    <div>
                        <h1>Rekomendasi mobil Anda</h1>
                        <p>Rekomendasi kendaraan berdasarkan kondisi keuangan dan kebutuhan penggunaan Anda.</p>
                    </div>
                    <a href="profile.php" class="btn btn-primary">Edit Profil Finansial</a>
                </div>
                <div class="finance-summary">
                    <div class="finance-card"><span class="finance-label">Penghasilan bersih</span><strong>Rp0</strong><small>per bulan</small></div>
                    <div class="finance-card"><span class="finance-label">Pengeluaran rutin</span><strong>Rp0</strong><small>per bulan</small></div>
                    <div class="finance-card"><span class="finance-label">Cicilan berjalan</span><strong>Rp0</strong><small>per bulan</small></div>
                    <div class="finance-card finance-highlight"><span class="finance-label">Pendapatan tersedia</span><strong>Rp0</strong><small>setelah pengeluaran dan cicilan</small></div>
                </div>
                <p class="dashboard-note"></p>
            </div>
        </section>

        <section class="section" data-needs-profile>
            <div class="container">
                <div class="section-heading">
                    <h2>Mobil yang paling sesuai</h2>
                    <p>Dinilai dari biaya awal, biaya bulanan, dan kondisi finansial Anda.</p>
                </div>
                <article class="recommendation-card" id="mainRecommendation"></article>
            </div>
        </section>

        <section class="section" data-needs-profile style="padding-top:1rem">
            <div class="container">
                <div class="section-heading">
                    <h2>Alternatif mobil</h2>
                    <p>Bandingkan kendaraan lain berdasarkan harga dan estimasi biaya bulanan.</p>
                </div>
                <div class="recommendation-grid" id="alternativeRecommendations"></div>
            </div>
        </section>

        <section class="section" style="padding-top:1rem">
            <div class="container">
                <div class="quick-action">
                    <div>
                        <h2>Ingin mengecek mobil tertentu?</h2>
                        <p>Pilih kendaraan dan metode pembelian untuk menghitung kemampuan membeli serta biaya kepemilikannya.</p>
                    </div>
                    <a href="analysis.php" class="btn btn-primary">Mulai Analisis</a>
                </div>
            </div>
        </section>

        <section class="section" style="padding-top:1rem">
            <div class="container">
                <div class="section-heading">
                    <h2>Riwayat analisis</h2>
                    <p>Hasil analisis yang pernah Anda lakukan di browser ini.</p>
                </div>
                <div class="history-toolbar">
                    <button type="button" id="clearHistory" class="btn btn-danger">Hapus Riwayat</button>
                </div>
                <div id="analysisHistory"></div>
            </div>
        </section>

    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
