<?php
/** Pemetaan data mobil dan konstanta terkait. */
const CF_BODY_TYPES = ['MPV', 'Hatchback', 'SUV', 'Sedan', 'Pickup', 'Lainnya'];
const CF_CONDITIONS = ['Baru', 'Bekas'];
const CF_ENERGIES = ['Bensin', 'Diesel', 'Listrik'];
const CF_STATUSES = ['published', 'draft'];

function car_select_sql()
{
    return 'SELECT c.id, c.slug, c.name, c.year, c.body_type, c.cond_type, c.energy, c.price, c.kmpl, '
        . 'c.energy_price, c.tax, c.service, c.reserve, c.initial_cost, c.image, c.status, c.created_at, c.updated_at, '
        . 'b.id AS brand_id, b.name AS brand FROM cars c JOIN brands b ON b.id = c.brand_id';
}

function car_image_url($file)
{
    return $file ? url('uploads/cars/' . $file) : null;
}

/** Bentuk lengkap yang dipakai perhitungan dan API. */
function car_public(array $r)
{
    return [
        'id'           => (int) $r['id'],
        'slug'         => $r['slug'],
        'brand_id'     => (int) $r['brand_id'],
        'brand'        => $r['brand'],
        'name'         => $r['name'],
        'year'         => (int) $r['year'],
        'body_type'    => $r['body_type'],
        'cond'         => $r['cond_type'],
        'energy'       => $r['energy'],
        'price'        => (int) $r['price'],
        'kmpl'         => (float) $r['kmpl'],
        'energy_price' => (int) $r['energy_price'],
        'tax'          => (int) $r['tax'],
        'service'      => (int) $r['service'],
        'reserve'      => (int) $r['reserve'],
        'initial'      => (int) $r['initial_cost'],
        'image_url'    => car_image_url($r['image']),
        'status'       => $r['status'],
    ];
}

/** Ringkas: dipakai di hasil analisis, riwayat, dan alternatif. */
function car_brief(array $c)
{
    return [
        'id' => $c['id'], 'slug' => $c['slug'], 'brand' => $c['brand'], 'name' => $c['name'],
        'year' => $c['year'], 'cond' => $c['cond'], 'energy' => $c['energy'],
        'body_type' => $c['body_type'], 'price' => $c['price'], 'image_url' => $c['image_url'] ?? null,
    ];
}

function published_cars()
{
    $rows = db()->query(car_select_sql() . " WHERE c.status = 'published' ORDER BY c.id ASC")->fetchAll();
    return array_map('car_public', $rows);
}

function find_car($key, $onlyPublished = true)
{
    $sql = car_select_sql() . (ctype_digit((string) $key) ? ' WHERE c.id = ?' : ' WHERE c.slug = ?');
    if ($onlyPublished) {
        $sql .= " AND c.status = 'published'";
    }
    $st = db()->prepare($sql);
    $st->execute([$key]);
    $r = $st->fetch();
    return $r ? car_public($r) : null;
}

/** Escape karakter khusus LIKE (memakai '|' sebagai karakter escape). */
function like_escape($s)
{
    return str_replace(['|', '%', '_'], ['||', '|%', '|_'], $s);
}
