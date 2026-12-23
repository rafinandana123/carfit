<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once CF_ROOT . '/includes/cars.php';
require_once CF_ROOT . '/includes/calc.php';
api_start(['GET']);
$user = api_user();

$st = db()->prepare('SELECT income, expenses, installments, savings, distance, purpose, method, dp, tenor FROM financial_profiles WHERE user_id = ?');
$st->execute([$user['id']]);
$p = $st->fetch();
if (!$p) {
    json_error('Profil finansial belum diisi.', 409);
}

$cars = published_cars();
$ranked = array_slice(cf_rank($cars, $p, cf_options_from_profile($p)), 0, 4);
json_ok(['ranked' => $ranked, 'total_cars' => count($cars)]);
