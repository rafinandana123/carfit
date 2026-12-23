<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once CF_ROOT . '/includes/calc.php';
$method = api_start(['GET', 'POST']);
$user = api_user();
$db = db();

function profile_row($db, $uid)
{
    $st = $db->prepare('SELECT income, expenses, installments, savings, dependents, distance, purpose, method, dp, tenor FROM financial_profiles WHERE user_id = ?');
    $st->execute([$uid]);
    $r = $st->fetch();
    if (!$r) {
        return null;
    }
    foreach (['income', 'expenses', 'installments', 'savings', 'dependents', 'distance', 'dp', 'tenor'] as $k) {
        $r[$k] = (int) $r[$k];
    }
    return $r;
}

if ($method === 'GET') {
    json_ok(profile_row($db, $user['id']));
}

$in = json_input();
$errors = [];
$MAX = 1.0e12;

$field = function ($key, $label, $min, $required = true) use ($in, &$errors, $MAX) {
    $v = num_in($in[$key] ?? null);
    if ($v === null) {
        if ($required) {
            $errors[$key] = $label . ' harus berupa angka.';
        }
        return 0;
    }
    if ($v < $min) {
        $errors[$key] = $label . ($min > 0 ? ' harus lebih dari 0.' : ' tidak boleh negatif.');
    } elseif ($v > $MAX) {
        $errors[$key] = $label . ' terlalu besar.';
    }
    return (int) round($v);
};

$income = $field('income', 'Penghasilan bersih', 1);
$expenses = $field('expenses', 'Pengeluaran rutin', 0);
$installments = $field('installments', 'Cicilan berjalan', 0);
$savings = $field('savings', 'Tabungan', 0);
$dependents = $field('dependents', 'Jumlah tanggungan', 0, false);
$distance = $field('distance', 'Jarak perjalanan', 0);

$purpose = (string) ($in['purpose'] ?? '');
if (!isset(CF_LIMITS[$purpose])) {
    $errors['purpose'] = 'Pilih tujuan penggunaan mobil.';
}
$pmethod = (string) ($in['method'] ?? '');
if (!in_array($pmethod, ['cash', 'credit'], true)) {
    $errors['method'] = 'Pilih metode pembelian.';
}

$dp = 0;
$tenor = 48;
if ($pmethod === 'credit') {
    $dp = $field('dp', 'Uang muka (DP)', 0);
    $tn = num_in($in['tenor'] ?? null);
    if ($tn === null || $tn < CF_TENOR_MIN || $tn > CF_TENOR_MAX || fmod($tn, CF_TENOR_STEP) != 0) {
        $errors['tenor'] = 'Tenor harus kelipatan 12 bulan, antara 12–84 bulan.';
    } else {
        $tenor = (int) $tn;
    }
}
if ($dependents > 60000) {
    $errors['dependents'] = 'Jumlah tanggungan tidak wajar.';
}

if ($errors) {
    json_error(reset($errors), 422, $errors);
}

$st = $db->prepare(
    'INSERT INTO financial_profiles (user_id, income, expenses, installments, savings, dependents, distance, purpose, method, dp, tenor)
     VALUES (?,?,?,?,?,?,?,?,?,?,?)
     ON DUPLICATE KEY UPDATE income = VALUES(income), expenses = VALUES(expenses), installments = VALUES(installments),
       savings = VALUES(savings), dependents = VALUES(dependents), distance = VALUES(distance), purpose = VALUES(purpose),
       method = VALUES(method), dp = VALUES(dp), tenor = VALUES(tenor)'
);
$st->execute([$user['id'], $income, $expenses, $installments, $savings, $dependents, $distance, $purpose, $pmethod, $dp, $tenor]);
log_activity($user['id'], 'profile.save', 'profile', $user['id'], 'Profil finansial diperbarui');
json_ok(profile_row($db, $user['id']));
