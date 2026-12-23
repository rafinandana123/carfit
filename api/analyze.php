<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once CF_ROOT . '/includes/cars.php';
require_once CF_ROOT . '/includes/calc.php';
api_start(['POST']);
$user = api_user();
$db = db();
$in = json_input();

$st = $db->prepare('SELECT income, expenses, installments, savings, dependents, distance, purpose, method, dp, tenor FROM financial_profiles WHERE user_id = ?');
$st->execute([$user['id']]);
$profile = $st->fetch();
if (!$profile) {
    json_error('Isi dan simpan Profil Finansial terlebih dahulu.', 409);
}
foreach ($profile as $k => $v) {
    if (is_numeric($v)) {
        $profile[$k] = (int) $v;
    }
}
if ((int) $profile['income'] <= 0) {
    json_error('Penghasilan bersih harus lebih dari 0. Perbarui profil Anda.', 409);
}

$car = find_car((string) ($in['car'] ?? ''), true);
if (!$car) {
    json_error('Mobil tidak ditemukan atau belum dipublikasikan.', 404);
}

$errors = [];
$method = (string) ($in['method'] ?? '');
if (!in_array($method, ['cash', 'credit'], true)) {
    $errors['method'] = 'Pilih metode pembelian.';
}
$purpose = (string) ($in['purpose'] ?? '');
if (!isset(CF_LIMITS[$purpose])) {
    $errors['purpose'] = 'Pilih tujuan penggunaan.';
}
$distance = num_in($in['distance'] ?? null);
if ($distance === null || $distance <= 0 || $distance > 100000) {
    $errors['distance'] = 'Jarak tempuh per bulan harus lebih dari 0 km.';
}
$dp = 0.0;
$tenor = 48;
if ($method === 'credit') {
    $dp = num_in($in['dp'] ?? null);
    if ($dp === null || $dp < 0 || $dp > $car['price']) {
        $errors['dp'] = 'DP tidak boleh kurang dari 0 atau melebihi harga mobil.';
    }
    $tn = num_in($in['tenor'] ?? null);
    if ($tn === null || $tn < CF_TENOR_MIN || $tn > CF_TENOR_MAX || fmod($tn, CF_TENOR_STEP) != 0) {
        $errors['tenor'] = 'Tenor harus kelipatan 12 bulan (12–84).';
    } else {
        $tenor = (int) $tn;
    }
}
if ($errors) {
    json_error(reset($errors), 422, $errors);
}

$opts = [
    'method'   => $method,
    'dp'       => $method === 'credit' ? (int) round($dp) : 0,
    'tenor'    => $method === 'credit' ? $tenor : 0,
    'distance' => (int) round($distance),
    'purpose'  => $purpose,
];

$r = cf_calculate($car, $profile, $opts);
$r['car'] = car_brief($car);

$alts = [];
foreach (cf_rank(array_values(array_filter(published_cars(), fn($c) => $c['id'] !== $car['id'])), $profile, $opts) as $a) {
    $alts[] = cf_alt_summary($a);
}

$profSnap = [
    'income' => $profile['income'], 'expenses' => $profile['expenses'], 'installments' => $profile['installments'],
    'savings' => $profile['savings'], 'distance' => $profile['distance'], 'purpose' => $profile['purpose'],
    'method' => $profile['method'], 'dp' => $profile['dp'], 'tenor' => $profile['tenor'],
];
$signature = hash('sha256', json_encode([$car['id'], $profSnap, $opts]));

$db->beginTransaction();
try {
    // Analisis identik menggantikan yang lama (tidak ada duplikat).
    $db->prepare('DELETE FROM analysis_histories WHERE user_id = ? AND signature = ?')->execute([$user['id'], $signature]);
    $st = $db->prepare(
        'INSERT INTO analysis_histories (user_id, car_id, signature, status, monthly_load, ratio, car_snapshot, profile_snapshot, options_snapshot, result_snapshot)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    );
    $resultSnap = $r;
    unset($resultSnap['car']);
    $st->execute([
        $user['id'], $car['id'], $signature, $r['status'], (int) round($r['V']), round(min($r['B'], 999999), 2),
        json_encode($r['car']), json_encode($profSnap), json_encode($opts), json_encode($resultSnap),
    ]);
    $id = (int) $db->lastInsertId();
    // Simpan maksimal 50 riwayat terbaru per pengguna.
    $db->prepare('DELETE FROM analysis_histories WHERE user_id = ? AND id NOT IN (SELECT id FROM (SELECT id FROM analysis_histories WHERE user_id = ? ORDER BY id DESC LIMIT 50) t)')
        ->execute([$user['id'], $user['id']]);
    $db->commit();
} catch (Throwable $ex) {
    $db->rollBack();
    throw $ex;
}

json_ok(['id' => $id, 'result' => $r, 'alternatives' => $alts, 'options' => $opts, 'profile' => $profSnap], 201);
