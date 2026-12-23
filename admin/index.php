<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$page = ['title' => 'Admin | CarFit', 'description' => 'Ringkasan aktivitas dan data CarFit.'];
$adminTab = 'index';
$pageScripts = ['assets/js/admin.js'];
require __DIR__ . '/../includes/header.php';
?>
    <main id="main">
        <section class="page-header ph-compact">
            <div class="container">
                <h1>Panel admin</h1>
                <p>Ringkasan data mobil, pengguna, dan aktivitas analisis. Semua angka diambil langsung dari database.</p>
            </div>
        </section>

        <div class="container admin-main" id="adminDashboard">
            <?php require __DIR__ . '/../includes/admin_tabs.php'; ?>

            <section class="admin-stats" id="statCards" aria-live="polite">
                <div class="state state-loading" role="status"><span class="spinner" aria-hidden="true"></span>Memuat statistik…</div>
            </section>

            <section class="admin-panel">
                <div class="admin-toolbar">
                    <h2>Aktivitas analisis</h2>
                    <div class="seg" role="group" aria-label="Rentang waktu grafik">
                        <button type="button" class="seg-btn active" data-range="daily">14 hari</button>
                        <button type="button" class="seg-btn" data-range="monthly">6 bulan</button>
                    </div>
                </div>
                <div id="activityChart"></div>
            </section>

            <div class="admin-two">
                <section class="admin-panel">
                    <div class="admin-toolbar"><h2>Mobil per merek</h2></div>
                    <div id="brandChart"></div>
                </section>
                <section class="admin-panel">
                    <div class="admin-toolbar"><h2>Hasil analisis</h2></div>
                    <div id="verdictChart"></div>
                    <div class="admin-toolbar admin-toolbar-sub"><h2>Kategori mobil</h2></div>
                    <div id="bodyChart"></div>
                </section>
            </div>

            <section class="admin-panel">
                <div class="admin-toolbar"><h2>Analisis terbaru</h2></div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Mobil</th><th>Beban bulanan</th><th>Rasio</th><th>Status</th></tr></thead>
                        <tbody id="recentRows"><tr><td colspan="6">Memuat…</td></tr></tbody>
                    </table>
                </div>
            </section>

            <section class="admin-panel">
                <div class="admin-toolbar"><h2>Aktivitas terbaru</h2></div>
                <ul class="activity-list" id="activityList"><li>Memuat…</li></ul>
            </section>
        </div>
    </main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
