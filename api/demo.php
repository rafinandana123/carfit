<?php
// Contoh perhitungan publik untuk hero beranda (profil contoh, bukan data pengguna).
require __DIR__ . '/../includes/bootstrap.php';
require_once CF_ROOT . '/includes/cars.php';
require_once CF_ROOT . '/includes/calc.php';
api_start(['GET']);

$car = find_car('avanza-2020', true);
if (!$car) {
    $all = published_cars();
    $car = $all[0] ?? null;
}
if (!$car) {
    json_ok(null);
}
$p = CF_DEFAULT_PROFILE;
$r = cf_calculate($car, $p, cf_options_from_profile($p));
$r['car'] = car_brief($car);
json_ok(['result' => $r, 'tenor' => (int) $p['tenor']]);
