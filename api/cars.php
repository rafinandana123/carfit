<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once CF_ROOT . '/includes/cars.php';
api_start(['GET']);
$db = db();

// ---- Detail satu mobil
if (isset($_GET['slug']) || isset($_GET['id'])) {
    $key = (string) ($_GET['slug'] ?? $_GET['id']);
    if ($key === '' || strlen($key) > 120) {
        json_error('Mobil tidak ditemukan.', 404);
    }
    $car = find_car($key, true);
    if (!$car) {
        json_error('Mobil tidak ditemukan.', 404);
    }
    json_ok($car);
}

// ---- Daftar dengan pencarian, filter, urutan, pagination
$where = ["c.status = 'published'"];
$params = [];

$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $q = function_exists('mb_substr') ? mb_substr($q, 0, 60, 'UTF-8') : substr($q, 0, 60);
    $like = '%' . like_escape($q) . '%';
    $where[] = "(c.name LIKE ? ESCAPE '|' OR b.name LIKE ? ESCAPE '|' OR CAST(c.year AS CHAR) LIKE ? ESCAPE '|')";
    array_push($params, $like, $like, $like);
}
$brand = trim((string) ($_GET['brand'] ?? ''));
if ($brand !== '') {
    $where[] = 'b.name = ?';
    $params[] = $brand;
}
$cond = (string) ($_GET['cond'] ?? '');
if (in_array($cond, CF_CONDITIONS, true)) {
    $where[] = 'c.cond_type = ?';
    $params[] = $cond;
}
$body = (string) ($_GET['body_type'] ?? '');
if (in_array($body, CF_BODY_TYPES, true)) {
    $where[] = 'c.body_type = ?';
    $params[] = $body;
}
$maxPrice = (int) ($_GET['max_price'] ?? 0);
if ($maxPrice > 0) {
    $where[] = 'c.price <= ?';
    $params[] = $maxPrice;
}

$sorts = [
    'price-asc'  => 'c.price ASC, c.id ASC',
    'price-desc' => 'c.price DESC, c.id ASC',
    'year-desc'  => 'c.year DESC, c.id ASC',
];
$orderBy = $sorts[$_GET['sort'] ?? ''] ?? 'c.id ASC';
$whereSql = ' WHERE ' . implode(' AND ', $where);

$st = $db->prepare('SELECT COUNT(*) FROM cars c JOIN brands b ON b.id = c.brand_id' . $whereSql);
$st->execute($params);
$total = (int) $st->fetchColumn();

$all = ($_GET['mode'] ?? '') === 'all';
$perPage = $all ? max($total, 1) : min(50, max(1, (int) ($_GET['per_page'] ?? 9)));
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;

$st = $db->prepare(car_select_sql() . $whereSql . ' ORDER BY ' . $orderBy . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset);
$st->execute($params);
$items = array_map('car_public', $st->fetchAll());

$brands = $db->query("SELECT DISTINCT b.name FROM brands b JOIN cars c ON c.brand_id = b.id WHERE c.status = 'published' ORDER BY b.name")->fetchAll(PDO::FETCH_COLUMN);
$bodies = $db->query("SELECT DISTINCT body_type FROM cars WHERE status = 'published' ORDER BY body_type")->fetchAll(PDO::FETCH_COLUMN);

json_ok([
    'items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => $pages,
    'brands' => $brands, 'body_types' => $bodies,
]);
