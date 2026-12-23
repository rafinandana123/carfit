<?php $adminTab = $adminTab ?? ''; ?>
<nav class="admin-tabs" aria-label="Menu admin">
    <a href="<?= e(url('admin/index.php')) ?>" <?= $adminTab === 'index' ? 'class="active" aria-current="page"' : '' ?>>Ringkasan</a>
    <a href="<?= e(url('admin/cars.php')) ?>" <?= $adminTab === 'cars' ? 'class="active" aria-current="page"' : '' ?>>Data Mobil</a>
    <a href="<?= e(url('admin/brands.php')) ?>" <?= $adminTab === 'brands' ? 'class="active" aria-current="page"' : '' ?>>Merek</a>
    <a href="<?= e(url('admin/users.php')) ?>" <?= $adminTab === 'users' ? 'class="active" aria-current="page"' : '' ?>>Pengguna</a>
</nav>
