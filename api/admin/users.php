<?php
require __DIR__ . '/../../includes/bootstrap.php';
$method = api_start(['GET', 'POST']);
$admin = api_admin();
$db = db();

if ($method === 'GET') {
    $where = [];
    $params = [];
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], function_exists('mb_substr') ? mb_substr($q, 0, 60, 'UTF-8') : substr($q, 0, 60)) . '%';
        $where[] = "(u.name LIKE ? ESCAPE '|' OR u.email LIKE ? ESCAPE '|')";
        array_push($params, $like, $like);
    }
    if (in_array($_GET['role'] ?? '', ['user', 'admin'], true)) {
        $where[] = 'u.role = ?';
        $params[] = $_GET['role'];
    }
    if (in_array($_GET['status'] ?? '', ['active', 'inactive'], true)) {
        $where[] = 'u.status = ?';
        $params[] = $_GET['status'];
    }
    $sorts = ['newest' => 'u.id DESC', 'name' => 'u.name ASC', 'login' => 'u.last_login_at DESC, u.id DESC'];
    $order = $sorts[$_GET['sort'] ?? ''] ?? 'u.id DESC';
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $st = $db->prepare('SELECT COUNT(*) FROM users u' . $whereSql);
    $st->execute($params);
    $total = (int) $st->fetchColumn();
    $perPage = min(50, max(5, (int) ($_GET['per_page'] ?? 10)));
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

    $st = $db->prepare('SELECT u.id, u.name, u.email, u.role, u.status, u.created_at, u.last_login_at,
        (SELECT COUNT(*) FROM analysis_histories h WHERE h.user_id = u.id) AS analyses,
        (SELECT COUNT(*) FROM financial_profiles p WHERE p.user_id = u.id) AS has_profile
        FROM users u' . $whereSql . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage));
    $st->execute($params);
    $items = [];
    foreach ($st->fetchAll() as $r) {
        $items[] = [
            'id' => (int) $r['id'], 'name' => $r['name'], 'email' => $r['email'], 'role' => $r['role'], 'status' => $r['status'],
            'created_at' => iso_date($r['created_at']), 'last_login_at' => $r['last_login_at'] ? iso_date($r['last_login_at']) : null,
            'analyses' => (int) $r['analyses'], 'has_profile' => (bool) $r['has_profile'], 'is_self' => (int) $r['id'] === $admin['id'],
        ];
    }
    json_ok(['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage]);
}

$in = json_input();
$action = (string) ($in['action'] ?? '');
$id = (int) ($in['id'] ?? 0);

$st = $db->prepare('SELECT id, name, email, role, status FROM users WHERE id = ?');
$st->execute([$id]);
$target = $st->fetch();
if (!$target) {
    json_error('Pengguna tidak ditemukan.', 404);
}
$self = (int) $target['id'] === $admin['id'];
$activeAdmins = (int) $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'")->fetchColumn();
$isLastAdmin = $target['role'] === 'admin' && $target['status'] === 'active' && $activeAdmins <= 1;

switch ($action) {
    case 'set_status':
        $status = (string) ($in['status'] ?? '');
        if (!in_array($status, ['active', 'inactive'], true)) {
            json_error('Status tidak valid.', 422);
        }
        if ($self) {
            json_error('Anda tidak dapat menonaktifkan akun Anda sendiri.', 403);
        }
        if ($status === 'inactive' && $isLastAdmin) {
            json_error('Tidak dapat menonaktifkan admin aktif terakhir.', 403);
        }
        $db->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $id]);
        log_activity($admin['id'], 'user.status', 'user', $id, $target['email'] . ' → ' . $status);
        json_ok(['id' => $id, 'status' => $status]);

    case 'set_role':
        $role = (string) ($in['role'] ?? '');
        if (!in_array($role, ['user', 'admin'], true)) {
            json_error('Peran tidak valid.', 422);
        }
        if ($self) {
            json_error('Anda tidak dapat mengubah peran akun Anda sendiri.', 403);
        }
        if ($role === 'user' && $isLastAdmin) {
            json_error('Tidak dapat menurunkan admin aktif terakhir.', 403);
        }
        $db->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
        log_activity($admin['id'], 'user.role', 'user', $id, $target['email'] . ' → ' . $role);
        json_ok(['id' => $id, 'role' => $role]);

    case 'reset_password':
        if ($self) {
            json_error('Ubah sandi Anda sendiri lewat fitur akun, bukan reset.', 403);
        }
        // Sandi sementara acak: tampil sekali di layar admin, tidak disimpan dalam bentuk asli.
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $temp = '';
        for ($i = 0; $i < 10; $i++) {
            $temp .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $temp .= random_int(10, 99);
        $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($temp, PASSWORD_DEFAULT), $id]);
        log_activity($admin['id'], 'user.reset', 'user', $id, 'Reset sandi ' . $target['email']);
        json_ok(['id' => $id, 'temp_password' => $temp]);

    case 'delete':
        if ($self) {
            json_error('Anda tidak dapat menghapus akun Anda sendiri.', 403);
        }
        if ($isLastAdmin) {
            json_error('Tidak dapat menghapus admin aktif terakhir.', 403);
        }
        $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        log_activity($admin['id'], 'user.delete', 'user', null, 'Hapus pengguna ' . $target['email']);
        json_ok(['deleted' => $id]);

    default:
        json_error('Aksi tidak dikenal.', 400);
}
