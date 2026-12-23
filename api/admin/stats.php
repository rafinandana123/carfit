<?php
require __DIR__ . '/../../includes/bootstrap.php';
api_start(['GET']);
api_admin();
$db = db();

$one = function ($sql) use ($db) {
    return $db->query($sql)->fetchColumn();
};

$totals = [
    'cars'       => (int) $one('SELECT COUNT(*) FROM cars'),
    'published'  => (int) $one("SELECT COUNT(*) FROM cars WHERE status = 'published'"),
    'draft'      => (int) $one("SELECT COUNT(*) FROM cars WHERE status = 'draft'"),
    'users'      => (int) $one("SELECT COUNT(*) FROM users WHERE role = 'user'"),
    'users_active' => (int) $one("SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'active'"),
    'analyses'   => (int) $one('SELECT COUNT(*) FROM analysis_histories'),
    'analyses_7d' => (int) $one('SELECT COUNT(*) FROM analysis_histories WHERE created_at >= (NOW() - INTERVAL 7 DAY)'),
    'avg_price'  => (float) $one("SELECT COALESCE(AVG(price), 0) FROM cars WHERE status = 'published'"),
    'brands'     => (int) $one('SELECT COUNT(DISTINCT brand_id) FROM cars'),
];

// ---- Aktivitas harian (14 hari terakhir), hari tanpa data diisi 0
$rows = $db->query('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM analysis_histories WHERE created_at >= (CURDATE() - INTERVAL 13 DAY) GROUP BY DATE(created_at)')->fetchAll();
$byDay = [];
foreach ($rows as $r) {
    $byDay[$r['d']] = (int) $r['n'];
}
$daily = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $daily[] = ['label' => date('d/m', strtotime($d)), 'date' => $d, 'count' => $byDay[$d] ?? 0];
}

// ---- Aktivitas bulanan (6 bulan terakhir)
$rows = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n FROM analysis_histories WHERE created_at >= DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01') GROUP BY ym")->fetchAll();
$byMonth = [];
foreach ($rows as $r) {
    $byMonth[$r['ym']] = (int) $r['n'];
}
$monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$monthly = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime(date('Y-m-01') . " -$i month");
    $ym = date('Y-m', $ts);
    $monthly[] = ['label' => $monthNames[(int) date('n', $ts) - 1] . ' ' . date('y', $ts), 'date' => $ym, 'count' => $byMonth[$ym] ?? 0];
}

$brands = [];
foreach ($db->query('SELECT b.name, COUNT(c.id) AS n, AVG(c.price) AS avg_price FROM brands b JOIN cars c ON c.brand_id = b.id GROUP BY b.id, b.name ORDER BY n DESC, b.name ASC')->fetchAll() as $r) {
    $brands[] = ['name' => $r['name'], 'count' => (int) $r['n'], 'avg_price' => (float) $r['avg_price']];
}
$bodies = [];
foreach ($db->query('SELECT body_type, COUNT(*) AS n FROM cars GROUP BY body_type ORDER BY n DESC')->fetchAll() as $r) {
    $bodies[] = ['name' => $r['body_type'], 'count' => (int) $r['n']];
}
$verdicts = ['SESUAI' => 0, 'PERLU PERTIMBANGAN' => 0, 'BELUM SESUAI' => 0];
foreach ($db->query('SELECT status, COUNT(*) AS n FROM analysis_histories GROUP BY status')->fetchAll() as $r) {
    $verdicts[$r['status']] = (int) $r['n'];
}

$recent = [];
$st = $db->query('SELECT h.id, h.created_at, h.status, h.monthly_load, h.ratio, h.car_snapshot, u.name AS user_name FROM analysis_histories h JOIN users u ON u.id = h.user_id ORDER BY h.id DESC LIMIT 8');
foreach ($st->fetchAll() as $r) {
    $car = json_decode($r['car_snapshot'], true) ?: [];
    $recent[] = [
        'id' => (int) $r['id'], 'date' => iso_date($r['created_at']), 'user' => $r['user_name'],
        'car' => trim(($car['brand'] ?? '') . ' ' . ($car['name'] ?? '')), 'price' => (int) ($car['price'] ?? 0),
        'monthly_load' => (int) $r['monthly_load'], 'ratio' => (float) $r['ratio'], 'status' => $r['status'],
    ];
}

$activity = [];
$st = $db->query('SELECT l.id, l.action, l.detail, l.created_at, u.name AS user_name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 12');
foreach ($st->fetchAll() as $r) {
    $activity[] = ['id' => (int) $r['id'], 'action' => $r['action'], 'detail' => $r['detail'], 'date' => iso_date($r['created_at']), 'user' => $r['user_name'] ?: 'Sistem'];
}

json_ok([
    'totals' => $totals, 'daily' => $daily, 'monthly' => $monthly, 'brands' => $brands,
    'body_types' => $bodies, 'verdicts' => $verdicts, 'recent' => $recent, 'activity' => $activity,
]);
