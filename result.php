<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();
$page = ['title' => 'Hasil Analisis | CarFit', 'description' => 'Hasil analisis kemampuan membeli dan memiliki kendaraan.'];
require __DIR__ . '/includes/header.php';
?>
    <main id="main">

        <section class="page-header ph-dark">
            <svg class="ph-silhouette" viewBox="0 0 400 160" aria-hidden="true"><use href="#car"/></svg>
            <div class="container">
                <h1>Hasil kemampuan kendaraan Anda</h1>
                <p>Perbandingan kondisi finansial Anda dengan biaya pembelian dan kepemilikan kendaraan.</p>
            </div>
        </section>

        <section class="result-section">
            <div class="container" id="resultView"></div>
        </section>

    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
