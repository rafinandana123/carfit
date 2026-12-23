<?php
require __DIR__ . '/../../includes/bootstrap.php';
require_once CF_ROOT . '/includes/cars.php';
$method = api_start(['GET', 'POST']);
$admin = api_admin();
$db = db();

if ($method === 'GET') {
    $rows = $db->query('SELECT b.id, b.name, b.is_base, COUNT(c.id) AS cars FROM brands b LEFT JOIN cars c ON c.brand_id = b.id GROUP BY b.id, b.name, b.is_base ORDER BY b.name')->fetchAll();
    json_ok(array_map(fn($r) => ['id' => (int) $r['id'], 'name' => $r['name'], 'is_base' => (bool) $r['is_base'], 'cars' => (int) $r['cars']], $rows));
}

$in = json_input();
$action = (string) ($in['action'] ?? '');

$brandOf = function ($id) use ($db) {
    $st = $db->prepare('SELECT b.id, b.name, b.is_base, (SELECT COUNT(*) FROM cars WHERE brand_id = b.id) AS cars FROM brands b WHERE b.id = ?');
    $st->execute([(int) $id]);
    $r = $st->fetch();
    if (!$r) {
        json_error('Merek tidak ditemukan.', 404);
    }
    return $r;
};

if ($action === 'add') {
    $name = pretty_brand($in['name'] ?? '');
    if ($name === '' || str_len($name) > 60) {
        json_error('Nama merek wajib diisi (maksimal 60 karakter).', 422);
    }
    $st = $db->prepare('SELECT 1 FROM brands WHERE name = ?');
    $st->execute([$name]);
    if ($st->fetchColumn()) {
        json_error('Merek tersebut sudah ada.', 409);
    }
    $db->prepare('INSERT INTO brands (name, is_base) VALUES (?, 0)')->execute([$name]);
    log_activity($admin['id'], 'brand.create', 'brand', (int) $db->lastInsertId(), 'Tambah merek ' . $name);
    json_ok(['name' => $name], 201);
}

if ($action === 'rename') {
    $b = $brandOf($in['id'] ?? 0);
    if ($b['is_base']) {
        json_error('Merek bawaan tidak dapat diubah.', 403);
    }
    $name = pretty_brand($in['name'] ?? '');
    if ($name === '' || str_len($name) > 60) {
        json_error('Nama merek wajib diisi (maksimal 60 karakter).', 422);
    }
    $st = $db->prepare('SELECT 1 FROM brands WHERE name = ? AND id <> ?');
    $st->execute([$name, $b['id']]);
    if ($st->fetchColumn()) {
        json_error('Merek dengan nama tersebut sudah ada.', 409);
    }
    $db->prepare('UPDATE brands SET name = ? WHERE id = ?')->execute([$name, $b['id']]);
    log_activity($admin['id'], 'brand.update', 'brand', (int) $b['id'], $b['name'] . ' → ' . $name);
    json_ok(['name' => $name]);
}

if ($action === 'delete') {
    $b = $brandOf($in['id'] ?? 0);
    if ($b['is_base']) {
        json_error('Merek bawaan tidak dapat dihapus.', 403);
    }
    if ((int) $b['cars'] > 0) {
        json_error('Merek masih dipakai oleh mobil, tidak bisa dihapus.', 409);
    }
    $db->prepare('DELETE FROM brands WHERE id = ?')->execute([$b['id']]);
    log_activity($admin['id'], 'brand.delete', 'brand', (int) $b['id'], 'Hapus merek ' . $b['name']);
    json_ok(['deleted' => (int) $b['id']]);
}

json_error('Aksi tidak dikenal.', 400);
