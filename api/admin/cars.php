<?php
require __DIR__ . '/../../includes/bootstrap.php';
require_once CF_ROOT . '/includes/cars.php';
require_once CF_ROOT . '/includes/upload.php';
$method = api_start(['GET', 'POST']);
$admin = api_admin();
$db = db();

if ($method === 'GET') {
    $where = [];
    $params = [];
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . like_escape(function_exists('mb_substr') ? mb_substr($q, 0, 60, 'UTF-8') : substr($q, 0, 60)) . '%';
        $where[] = "(c.name LIKE ? ESCAPE '|' OR b.name LIKE ? ESCAPE '|' OR CAST(c.year AS CHAR) LIKE ? ESCAPE '|')";
        array_push($params, $like, $like, $like);
    }
    if (($b = trim((string) ($_GET['brand'] ?? ''))) !== '') {
        $where[] = 'b.name = ?';
        $params[] = $b;
    }
    if (in_array($_GET['status'] ?? '', CF_STATUSES, true)) {
        $where[] = 'c.status = ?';
        $params[] = $_GET['status'];
    }
    $sorts = [
        'newest' => 'c.id DESC', 'price-asc' => 'c.price ASC, c.id ASC', 'price-desc' => 'c.price DESC, c.id ASC',
        'name' => 'b.name ASC, c.name ASC', 'year-desc' => 'c.year DESC, c.id ASC',
    ];
    $order = $sorts[$_GET['sort'] ?? ''] ?? 'b.name ASC, c.name ASC';
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $st = $db->prepare('SELECT COUNT(*) FROM cars c JOIN brands b ON b.id = c.brand_id' . $whereSql);
    $st->execute($params);
    $total = (int) $st->fetchColumn();
    $perPage = min(50, max(5, (int) ($_GET['per_page'] ?? 10)));
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

    $st = $db->prepare(car_select_sql() . $whereSql . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage));
    $st->execute($params);
    $items = array_map('car_public', $st->fetchAll());
    $brands = $db->query('SELECT name FROM brands ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);

    json_ok(['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage, 'brands' => $brands, 'body_types' => CF_BODY_TYPES]);
}

$in = request_input();
$action = (string) ($in['action'] ?? '');

// ---------------------------------------------------------------- Hapus
if ($action === 'delete') {
    $id = (int) ($in['id'] ?? 0);
    $st = $db->prepare('SELECT c.name, c.image, b.name AS brand FROM cars c JOIN brands b ON b.id = c.brand_id WHERE c.id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        json_error('Mobil tidak ditemukan.', 404);
    }
    $db->prepare('DELETE FROM cars WHERE id = ?')->execute([$id]);
    delete_car_image($row['image']);
    log_activity($admin['id'], 'car.delete', 'car', $id, 'Hapus ' . $row['brand'] . ' ' . $row['name']);
    json_ok(['deleted' => $id]);
}

// ------------------------------------------------------ Ubah status publikasi
if ($action === 'toggle_status') {
    $id = (int) ($in['id'] ?? 0);
    $st = $db->prepare("UPDATE cars SET status = IF(status = 'published', 'draft', 'published') WHERE id = ?");
    $st->execute([$id]);
    $car = find_car((string) $id, false);
    if (!$car) {
        json_error('Mobil tidak ditemukan.', 404);
    }
    log_activity($admin['id'], 'car.status', 'car', $id, $car['brand'] . ' ' . $car['name'] . ' → ' . $car['status']);
    json_ok($car);
}

if ($action !== 'save') {
    json_error('Aksi tidak dikenal.', 400);
}

// ------------------------------------------------------------ Tambah / Edit
$id = (int) ($in['id'] ?? 0);
$existing = null;
if ($id > 0) {
    $existing = find_car((string) $id, false);
    if (!$existing) {
        json_error('Mobil tidak ditemukan.', 404);
    }
}

$errors = [];
$brandName = pretty_brand($in['brand'] ?? '');
if ($brandName === '' || str_len($brandName) > 60) {
    $errors['brand'] = 'Pilih atau isi nama merek (maksimal 60 karakter).';
}
$name = trim(preg_replace('/\s+/u', ' ', (string) ($in['name'] ?? '')));
if (str_len($name) < 2 || str_len($name) > 120) {
    $errors['name'] = 'Nama model harus 2–120 karakter.';
}
$year = num_in($in['year'] ?? null);
if ($year === null || $year < 1990 || $year > (int) date('Y') + 2 || floor($year) != $year) {
    $errors['year'] = 'Tahun harus antara 1990 dan ' . ((int) date('Y') + 2) . '.';
}
$bodyType = (string) ($in['body_type'] ?? 'Lainnya');
if (!in_array($bodyType, CF_BODY_TYPES, true)) {
    $errors['body_type'] = 'Kategori tidak valid.';
}
$cond = (string) ($in['cond'] ?? '');
if (!in_array($cond, CF_CONDITIONS, true)) {
    $errors['cond'] = 'Kondisi tidak valid.';
}
$energy = (string) ($in['energy'] ?? '');
if (!in_array($energy, CF_ENERGIES, true)) {
    $errors['energy'] = 'Jenis energi tidak valid.';
}
$status = (string) ($in['status'] ?? 'published');
if (!in_array($status, CF_STATUSES, true)) {
    $errors['status'] = 'Status tidak valid.';
}

$money = function ($key, $label, $min, $max) use ($in, &$errors) {
    $v = num_in($in[$key] ?? null);
    if ($v === null || $v < $min || $v > $max) {
        $errors[$key] = $label . ' harus berupa angka ' . ($min > 0 ? 'lebih dari 0' : 'tidak negatif') . '.';
        return 0;
    }
    return $v;
};
$price = (int) round($money('price', 'Harga mobil', 1, 1.0e11));
$kmpl = round($money('kmpl', 'Konsumsi', 0.01, 9999), 2);
$energyPrice = (int) round($money('energy_price', 'Harga energi', 0, 1.0e7));
$tax = (int) round($money('tax', 'Pajak tahunan', 0, 1.0e10));
$service = (int) round($money('service', 'Servis tahunan', 0, 1.0e10));
$reserve = (int) round($money('reserve', 'Dana perbaikan', 0, 1.0e10));
$initial = (int) round($money('initial', 'Biaya awal lain', 0, 1.0e10));

if ($errors) {
    json_error(reset($errors), 422, $errors);
}

// ---- Foto
$newImage = null;
if (!empty($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    try {
        $newImage = save_car_image($_FILES['image']);
    } catch (InvalidArgumentException $ex) {
        json_error($ex->getMessage(), 422, ['image' => $ex->getMessage()]);
    }
}
$removeImage = !empty($in['remove_image']) && $in['remove_image'] !== '0';

$db->beginTransaction();
try {
    // Merek: pakai yang sudah ada (tanpa membedakan huruf besar/kecil) atau buat baru.
    $st = $db->prepare('SELECT id, name FROM brands WHERE name = ?');
    $st->execute([$brandName]);
    $b = $st->fetch();
    if (!$b) {
        $db->prepare('INSERT INTO brands (name, is_base) VALUES (?, 0)')->execute([$brandName]);
        $brandId = (int) $db->lastInsertId();
    } else {
        $brandId = (int) $b['id'];
        $brandName = $b['name'];
    }

    $oldImage = $existing ? ($existing['image_url'] ? basename($existing['image_url']) : null) : null;
    $image = $oldImage;
    if ($newImage) {
        $image = $newImage;
    } elseif ($removeImage) {
        $image = null;
    }

    if ($existing) {
        $db->prepare('UPDATE cars SET brand_id=?, name=?, year=?, body_type=?, cond_type=?, energy=?, price=?, kmpl=?, energy_price=?, tax=?, service=?, reserve=?, initial_cost=?, image=?, status=? WHERE id=?')
            ->execute([$brandId, $name, (int) $year, $bodyType, $cond, $energy, $price, $kmpl, $energyPrice, $tax, $service, $reserve, $initial, $image, $status, $id]);
        $savedId = $id;
    } else {
        $base = slugify($brandName . '-' . $name . '-' . (int) $year);
        $base = $base !== '' ? substr($base, 0, 100) : 'mobil';
        $slug = $base;
        $n = 2;
        $chk = $db->prepare('SELECT 1 FROM cars WHERE slug = ?');
        while (true) {
            $chk->execute([$slug]);
            if (!$chk->fetchColumn()) {
                break;
            }
            $slug = $base . '-' . $n++;
        }
        $db->prepare('INSERT INTO cars (slug, brand_id, name, year, body_type, cond_type, energy, price, kmpl, energy_price, tax, service, reserve, initial_cost, image, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$slug, $brandId, $name, (int) $year, $bodyType, $cond, $energy, $price, $kmpl, $energyPrice, $tax, $service, $reserve, $initial, $image, $status]);
        $savedId = (int) $db->lastInsertId();
    }
    $db->commit();
} catch (Throwable $ex) {
    $db->rollBack();
    if ($newImage) {
        delete_car_image($newImage);
    }
    throw $ex;
}

// Hapus file lama hanya setelah transaksi berhasil.
if (isset($oldImage) && $oldImage && $oldImage !== $image) {
    delete_car_image($oldImage);
}
log_activity($admin['id'], $existing ? 'car.update' : 'car.create', 'car', $savedId, ($existing ? 'Ubah ' : 'Tambah ') . $brandName . ' ' . $name . ' ' . (int) $year);
json_ok(find_car((string) $savedId, false), $existing ? 200 : 201);
