<?php $pageScripts = $pageScripts ?? []; ?>

    <footer class="footer">
        <div class="container footer-main">
            <div>
                <a href="<?= e(url('index.php')) ?>" class="logo" aria-label="CarFit, beranda">Car<span>Fit</span></a>
                <p>Alat bantu menilai apakah sebuah mobil sesuai dengan kemampuan finansial Anda, dari dana awal sampai biaya bulanan.</p>
            </div>
            <div>
                <h4>Navigasi</h4>
                <div class="footer-links">
                    <a href="<?= e(url('index.php')) ?>">Beranda</a>
                    <a href="<?= e(url('catalog.php')) ?>">Katalog Mobil</a>
                    <a href="<?= e(url('index.php#cara-kerja')) ?>">Cara Kerja</a>
                    <a href="<?= e(url('profile.php')) ?>">Profil Finansial</a>
                </div>
            </div>
            <div>
                <h4>Kontak</h4>
                <address class="footer-contact">
                    <div><span>Alamat</span>Jl. Setia Budi No. 85</div>
                    <div><span>Telepon</span><a href="tel:+62351462986">(0351) 462986</a></div>
                    <div><span>Email</span>carfirprojet@unipma.com</div>
                </address>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container"><p>© 2026 CarFit. All rights reserved.</p></div>
        </div>
    </footer>

    <script src="<?= e(asset('assets/js/main.js')) ?>" defer></script>
<?php foreach ($pageScripts as $s): ?>
    <script src="<?= e(asset($s)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
