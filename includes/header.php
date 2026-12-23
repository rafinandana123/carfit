<?php
/**
 * Header bersama. Variabel yang dipakai (opsional):
 *   $page = ['title' => ..., 'description' => ..., 'body_class' => ...]
 */
$page = $page ?? [];
$cfUser = current_user();
$cfData = [
    'base' => base_path(),
    'csrf' => csrf_token(),
    'user' => public_user($cfUser),
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($page['description'] ?? 'CarFit membantu Anda menganalisis kemampuan finansial sebelum membeli kendaraan.') ?>">
    <title><?= e($page['title'] ?? 'CarFit') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Sora:wght@300;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
    <script type="application/json" id="carfit-data"><?= json_encode($cfData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
</head>
<body<?= !empty($page['body_class']) ? ' class="' . e($page['body_class']) . '"' : '' ?>>
    <a class="skip-link" href="#main">Lewati ke konten</a>

    <header class="navbar">
        <div class="container navbar-inner">
            <a href="<?= e(url('index.php')) ?>" class="logo" aria-label="CarFit, beranda">Car<span>Fit</span></a>
            <button type="button" class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="siteNav">Menu</button>
            <nav class="nav-menu" id="siteNav" aria-label="Navigasi utama">
                <a href="<?= e(url('index.php')) ?>">Beranda</a>
                <a href="<?= e(url('catalog.php')) ?>">Katalog Mobil</a>
                <a href="<?= e(url('index.php#cara-kerja')) ?>">Cara Kerja</a>
            </nav>
            <div class="nav-action" id="navAction"></div>
        </div>
    </header>
