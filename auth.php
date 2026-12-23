<?php
require __DIR__ . '/includes/bootstrap.php';
if ($u = current_user()) { redirect(home_for($u)); }
$page = ['title' => 'Masuk / Daftar | CarFit', 'description' => 'Masuk atau buat akun CarFit untuk mengelola profil finansial dan analisis kendaraan.'];
require __DIR__ . '/includes/header.php';
?>
    <main id="main">

        <section class="auth-section">
            <div class="auth-container">
                <div class="auth-intro">
                    <svg class="ph-silhouette" viewBox="0 0 400 160" aria-hidden="true"><use href="#car"/></svg>
                    <h1>Pilih mobil sesuai kemampuan.</h1>
                    <p>Simpan profil finansial dan riwayat analisis Anda, lalu bandingkan beberapa mobil dengan aturan yang sama.</p>
                    <div class="auth-benefits">
                        <div class="auth-benefit">
                            <strong>Profil finansial</strong>
                            <p>Catat pendapatan dan pengeluaran bulanan.</p>
                        </div>
                        <div class="auth-benefit">
                            <strong>Analisis kendaraan</strong>
                            <p>Bandingkan biaya pembelian dan kepemilikan.</p>
                        </div>
                        <div class="auth-benefit">
                            <strong>Hasil terukur</strong>
                            <p>Lihat status kelayakan berdasarkan aturan CarFit.</p>
                        </div>
                    </div>
                </div>

                <div class="auth-card">
                    <div class="auth-card-header">
                        <h2 id="authTitle">Masuk ke akun</h2>
                        <p id="authSubtitle">Masukkan email dan kata sandi untuk melanjutkan.</p>
                    </div>

                    <form id="loginForm" class="auth-form">
                        <div class="form-group">
                            <label for="loginEmail">Email</label>
                            <input type="email" id="loginEmail" name="email" placeholder="nama@email.com" autocomplete="email" required>
                        </div>
                        <div class="form-group">
                            <label for="loginPassword">Kata sandi</label>
                            <input type="password" id="loginPassword" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required minlength="8">
                        </div>
                        <p class="auth-message" id="loginMessage" role="status" aria-live="polite"></p>
                        <button type="submit" class="btn btn-primary auth-submit">Masuk</button>
                        <p class="auth-switch">Belum punya akun? <button type="button" id="showRegister" class="auth-link">Daftar sekarang</button></p>
                    </form>

                    <form id="registerForm" class="auth-form" hidden>
                        <div class="form-group">
                            <label for="registerName">Nama lengkap</label>
                            <input type="text" id="registerName" name="name" placeholder="Masukkan nama lengkap" autocomplete="name" required minlength="2">
                        </div>
                        <div class="form-group">
                            <label for="registerEmail">Email</label>
                            <input type="email" id="registerEmail" name="email" placeholder="nama@email.com" autocomplete="email" required>
                        </div>
                        <div class="form-group">
                            <label for="registerPassword">Kata sandi</label>
                            <input type="password" id="registerPassword" name="password" placeholder="Min. 8 karakter, huruf dan angka" autocomplete="new-password" required minlength="8">
                        </div>
                        <div class="form-group">
                            <label for="confirmPassword">Konfirmasi kata sandi</label>
                            <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Ulangi kata sandi" autocomplete="new-password" required minlength="8">
                        </div>
                        <p class="auth-message" id="registerMessage" role="status" aria-live="polite"></p>
                        <button type="submit" class="btn btn-primary auth-submit">Buat akun</button>
                        <p class="auth-switch">Sudah punya akun? <button type="button" id="showLogin" class="auth-link">Masuk</button></p>
                    </form>

                    <p class="auth-disclaimer">Kata sandi disimpan terenkripsi (hash) di database server. Gunakan kata sandi minimal 8 karakter yang mengandung huruf dan angka.</p>
                </div>
            </div>
        </section>

    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
