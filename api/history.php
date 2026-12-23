<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once CF_ROOT . '/includes/cars.php';
require_once CF_ROOT . '/includes/calc.php';
$method = api_start(['GET', 'POST']);
$user = api_user();
$db = db();

if ($method === 'GET') {
    // ---- Detail satu riwayat (milik pengguna yang login saja)
    if (isset($_GET['id'])) {
        $st = $db->prepare('SELECT id, car_id, created_at, car_snapshot, profile_snapshot, options_snapshot, result_snapshot FROM analysis_histories WHERE id = ? AND user_id = ?');
        $st->execute([(int) $_GET['id'], $user['id']]);
        $h = $st->fetch();
        if (!$h) {
            json_error('Hasil analisis tidak ditemukan atau sudah dihapus.', 404);
        }
        $car = json_decode($h['car_snapshot'], true) ?: [];
        $profile = json_decode($h['profile_snapshot'], true) ?: [];
        $opts = json_decode($h['options_snapshot'], true) ?: [];
        $result = json_decode($h['result_snapshot'], true) ?: [];
        $result['car'] = $car;

        // Alternatif dihitung dari data mobil terbaru dengan profil dan opsi yang sama.
        $others = array_values(array_filter(published_cars(), fn($c) => $c['id'] !== (int) ($car['id'] ?? 0)));
        $alts = array_map('cf_alt_summary', cf_rank($others, $profile, $opts));

        json_ok([
            'id' => (int) $h['id'], 'date' => iso_date($h['created_at']), 'result' => $result,
            'alternatives' => $alts, 'options' => $opts, 'profile' => $profile,
        ]);
    }

    // ---- Daftar riwayat
    $st = $db->prepare('SELECT id, created_at, car_snapshot, options_snapshot, result_snapshot FROM analysis_histories WHERE user_id = ? ORDER BY id DESC LIMIT 50');
    $st->execute([$user['id']]);
    $items = [];
    foreach ($st->fetchAll() as $h) {
        $car = json_decode($h['car_snapshot'], true) ?: [];
        $opts = json_decode($h['options_snapshot'], true) ?: [];
        $res = json_decode($h['result_snapshot'], true) ?: [];
        $items[] = [
            'id' => (int) $h['id'], 'date' => iso_date($h['created_at']),
            'car' => ['slug' => $car['slug'] ?? '', 'brand' => $car['brand'] ?? '', 'name' => $car['name'] ?? '', 'year' => $car['year'] ?? ''],
            'options' => ['method' => $opts['method'] ?? 'credit', 'purpose' => $opts['purpose'] ?? 'kerja'],
            'result' => ['status' => $res['status'] ?? 'BELUM SESUAI', 'V' => $res['V'] ?? 0, 'B' => $res['B'] ?? 0],
        ];
    }
    json_ok($items);
}

// ---- Hapus
$in = json_input();
$action = (string) ($in['action'] ?? '');
if ($action === 'delete') {
    $st = $db->prepare('DELETE FROM analysis_histories WHERE id = ? AND user_id = ?');
    $st->execute([(int) ($in['id'] ?? 0), $user['id']]);
    if ($st->rowCount() === 0) {
        json_error('Riwayat tidak ditemukan.', 404);
    }
    json_ok(['deleted' => 1]);
}
if ($action === 'clear') {
    $st = $db->prepare('DELETE FROM analysis_histories WHERE user_id = ?');
    $st->execute([$user['id']]);
    json_ok(['deleted' => $st->rowCount()]);
}
json_error('Aksi tidak dikenal.', 400);
