<?php
require __DIR__ . '/../includes/bootstrap.php';
$method = api_start(['GET', 'POST']);

if ($method === 'GET') {
    $u = current_user();
    json_ok(['user' => public_user($u), 'csrf' => csrf_token()]);
}

$in = json_input();
$action = (string) ($in['action'] ?? '');
$db = db();

function password_problem($pw)
{
    if (strlen($pw) < 8) {
        return 'Kata sandi minimal 8 karakter.';
    }
    if (strlen($pw) > 72) {
        return 'Kata sandi maksimal 72 karakter.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Kata sandi harus mengandung huruf dan angka.';
    }
    return null;
}

switch ($action) {
    case 'register':
        $name = trim(preg_replace('/\s+/u', ' ', (string) ($in['name'] ?? '')));
        $email = strtolower(trim((string) ($in['email'] ?? '')));
        $pw = (string) ($in['password'] ?? '');
        $confirm = (string) ($in['confirm'] ?? '');
        $errors = [];
        if (str_len($name) < 2 || str_len($name) > 80) {
            $errors['name'] = 'Nama harus 2–80 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if ($p = password_problem($pw)) {
            $errors['password'] = $p;
        }
        if ($pw !== $confirm) {
            $errors['confirm'] = 'Konfirmasi kata sandi tidak sama.';
        }
        if ($errors) {
            json_error(reset($errors), 422, $errors);
        }
        $st = $db->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) {
            json_error('Email sudah terdaftar. Silakan masuk.', 409, ['email' => 'Email sudah terdaftar.']);
        }
        try {
            $st = $db->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?,?,?,'user','active')");
            $st->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                json_error('Email sudah terdaftar. Silakan masuk.', 409);
            }
            throw $ex;
        }
        log_activity((int) $db->lastInsertId(), 'user.register', 'user', (int) $db->lastInsertId(), $email);
        json_ok(['email' => $email], 201);

    case 'login':
        $email = strtolower(trim((string) ($in['email'] ?? '')));
        $pw = (string) ($in['password'] ?? '');
        if ($email === '' || $pw === '' || strlen($email) > 150 || strlen($pw) > 200) {
            json_error('Email dan kata sandi wajib diisi.', 422);
        }
        $ip = client_ip();

        // Batasi percobaan login (anti brute-force): 5 per email / 30 per IP dalam 15 menit.
        $st = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
        $st->execute([$email]);
        $byEmail = (int) $st->fetchColumn();
        $st = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
        $st->execute([$ip]);
        $byIp = (int) $st->fetchColumn();
        if ($byEmail >= 5 || $byIp >= 30) {
            json_error('Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.', 429);
        }

        $st = $db->prepare('SELECT id, name, email, password_hash, role, status FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        // Selalu menjalankan password_verify agar waktu respons tidak membocorkan keberadaan email.
        $hash = $u ? $u['password_hash'] : password_hash('tidak-dipakai', PASSWORD_DEFAULT);
        $okPw = password_verify($pw, $hash);

        if (!$u || !$okPw) {
            $db->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
            $db->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
            json_error('Email atau kata sandi tidak sesuai.', 401);
        }
        if ($u['status'] !== 'active') {
            json_error('Akun Anda dinonaktifkan. Hubungi administrator.', 403);
        }

        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        }
        $db->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
        $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$u['id']]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $u['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        log_activity((int) $u['id'], 'user.login', 'user', (int) $u['id'], $email);

        $user = ['id' => (int) $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
        json_ok(['user' => $user, 'redirect' => url(home_for($user)), 'csrf' => $_SESSION['csrf']]);

    case 'logout':
        $u = current_user();
        if ($u) {
            log_activity($u['id'], 'user.logout', 'user', $u['id'], $u['email']);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        json_ok(['redirect' => url('auth.php')]);

    default:
        json_error('Aksi tidak dikenal.', 400);
}
