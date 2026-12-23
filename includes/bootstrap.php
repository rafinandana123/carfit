<?php
/**
 * Bootstrap CarFit: konfigurasi, sesi, koneksi PDO, CSRF, guard akses, helper.
 * Di-include oleh semua halaman dan endpoint API.
 */
if (defined('CF_BOOTSTRAPPED')) {
    return;
}
define('CF_BOOTSTRAPPED', true);
define('CF_ROOT', dirname(__DIR__));

class DbUnavailable extends RuntimeException {}

/* ------------------------------------------------------------ Konfigurasi */
$cfCfg = require CF_ROOT . '/config/config.php';
$cfLocal = CF_ROOT . '/config/config.local.php';
if (is_file($cfLocal)) {
    $cfCfg = array_replace_recursive($cfCfg, require $cfLocal);
}
$GLOBALS['cf_config'] = $cfCfg;
unset($cfCfg, $cfLocal);

function config($key, $default = null)
{
    $v = $GLOBALS['cf_config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) {
            return $default;
        }
        $v = $v[$part];
    }
    return $v;
}

date_default_timezone_set(config('timezone', 'Asia/Jakarta'));
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');

/* --------------------------------------------------------------- Helper dasar */
function is_api()
{
    return strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false;
}

function e($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path()
{
    static $b = null;
    if ($b !== null) {
        return $b;
    }
    $cfg = config('base_url');
    if ($cfg !== null) {
        $t = trim((string) $cfg, '/');
        return $b = ($t === '' ? '' : '/' . $t);
    }
    $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $root = realpath(CF_ROOT);
    if ($doc && $root && strpos($root, $doc) === 0) {
        return $b = rtrim(str_replace('\\', '/', substr($root, strlen($doc))), '/');
    }
    return $b = '';
}

function url($path = '')
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset($path)
{
    $file = CF_ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url($path) . '?v=' . $v;
}

function redirect($path)
{
    header('Location: ' . url($path));
    exit;
}

function str_len($s)
{
    return function_exists('mb_strlen') ? mb_strlen((string) $s, 'UTF-8') : strlen((string) $s);
}

function client_ip()
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function iso_date($s)
{
    $t = strtotime((string) $s);
    return $t ? date(DATE_ATOM, $t) : null;
}

/* ----------------------------------------------------------------- Respons JSON */
function json_response($payload, $status = 200)
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

function json_ok($data = null, $status = 200)
{
    json_response(['ok' => true, 'data' => $data], $status);
}

function json_error($message, $status = 400, $fields = null)
{
    $out = ['ok' => false, 'error' => $message];
    if ($fields) {
        $out['fields'] = $fields;
    }
    json_response($out, $status);
}

function json_input()
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) {
        return [];
    }
    $d = json_decode($raw, true);
    if (!is_array($d)) {
        json_error('Format data tidak valid.', 400);
    }
    return $d;
}

/** Baca input dari JSON atau form (multipart / urlencoded). */
function request_input()
{
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    return stripos($ct, 'application/json') !== false ? json_input() : $_POST;
}

/* ----------------------------------------------------------------- Penanganan error */
set_exception_handler(function ($e) {
    error_log('[CarFit] ' . $e);
    $isDb = $e instanceof DbUnavailable;
    $status = $isDb ? 503 : 500;
    $msg = $isDb
        ? 'Database tidak dapat dihubungi. Pastikan MariaDB berjalan, lalu buka setup.php.'
        : 'Terjadi kesalahan pada server.';
    if (config('debug')) {
        $msg .= ' [' . $e->getMessage() . ']';
    }
    if (is_api()) {
        json_response(['ok' => false, 'error' => $msg], $status);
    }
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Terjadi kesalahan | CarFit</title></head>'
        . '<body style="font-family:system-ui,sans-serif;max-width:560px;margin:12vh auto;padding:0 1.2rem;line-height:1.6;color:#1e293b">'
        . '<h1 style="color:#0b1b3a">Terjadi kesalahan</h1><p>' . e($msg) . '</p>'
        . ($isDb ? '<p><a href="' . e(url('setup.php')) . '">Buka setup.php</a> untuk memeriksa koneksi database.</p>' : '')
        . '<p><a href="' . e(url('index.php')) . '">Kembali ke beranda</a></p></body></html>';
    exit;
});

/* ----------------------------------------------------------------------- Database */
function db()
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = config('db');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], (int) $c['port'], $c['name'], $c['charset'] ?? 'utf8mb4');
    $offset = (new DateTime('now', new DateTimeZone(config('timezone', 'Asia/Jakarta'))))->format('P');
    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . $offset . "'",
        ]);
    } catch (PDOException $ex) {
        error_log('[CarFit] DB connect: ' . $ex->getMessage());
        throw new DbUnavailable('db', 0, $ex);
    }
    return $pdo;
}

/* -------------------------------------------------------------- Header keamanan */
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'self'");
}

/* ------------------------------------------------------------------------- Sesi */
if (session_status() === PHP_SESSION_NONE) {
    session_name(config('session_name', 'CARFITSESS'));
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() === '' ? '/' : base_path() . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

/* ------------------------------------------------------------------------- CSRF */
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_validate()
{
    $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        json_error('Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.', 419);
    }
}

/** Dipanggil di awal setiap endpoint API. Mengembalikan metode HTTP. */
function api_start(array $allowed = ['GET'])
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($m, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        json_error('Metode tidak diizinkan.', 405);
    }
    if ($m !== 'GET') {
        csrf_validate();
    }
    return $m;
}

/* ------------------------------------------------------------------ Pengguna/akses */
function current_user()
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $cache = null;
    }
    $st = db()->prepare('SELECT id, name, email, role, status FROM users WHERE id = ?');
    $st->execute([(int) $id]);
    $u = $st->fetch();
    if (!$u || $u['status'] !== 'active') {
        unset($_SESSION['user_id']);
        return $cache = null;
    }
    $u['id'] = (int) $u['id'];
    return $cache = $u;
}

function public_user($u)
{
    return $u ? ['id' => (int) $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']] : null;
}

function home_for($u)
{
    if ($u['role'] === 'admin') {
        return 'admin/index.php';
    }
    $st = db()->prepare('SELECT 1 FROM financial_profiles WHERE user_id = ?');
    $st->execute([(int) $u['id']]);
    return $st->fetchColumn() ? 'dashboard.php' : 'profile.php';
}

function require_login()
{
    $u = current_user();
    if (!$u) {
        redirect('auth.php');
    }
    return $u;
}

function require_admin()
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        redirect('dashboard.php');
    }
    return $u;
}

function api_user()
{
    $u = current_user();
    if (!$u) {
        json_error('Silakan masuk terlebih dahulu.', 401);
    }
    return $u;
}

function api_admin()
{
    $u = api_user();
    if ($u['role'] !== 'admin') {
        json_error('Anda tidak memiliki akses ke fitur ini.', 403);
    }
    return $u;
}

function log_activity($userId, $action, $entity = '', $entityId = null, $detail = '')
{
    try {
        $st = db()->prepare('INSERT INTO activity_logs (user_id, action, entity, entity_id, detail, ip) VALUES (?,?,?,?,?,?)');
        $st->execute([$userId, $action, $entity, $entityId, function_exists('mb_substr') ? mb_substr($detail, 0, 255, 'UTF-8') : substr($detail, 0, 255), client_ip()]);
    } catch (Throwable $ex) {
        error_log('[CarFit] log_activity: ' . $ex->getMessage());
    }
}

/* ----------------------------------------------------------------- Teks merek/slug */
function clean_brand($v)
{
    return trim(preg_replace('/\s+/u', ' ', (string) $v));
}

function pretty_brand($v)
{
    $t = clean_brand($v);
    if (!function_exists('mb_strtolower')) {
        return ucwords(strtolower($t));
    }
    $plain = ($t === mb_strtolower($t, 'UTF-8')) || ($t === mb_strtoupper($t, 'UTF-8') && str_len($t) > 3);
    return $plain ? mb_convert_case($t, MB_CASE_TITLE, 'UTF-8') : $t;
}

function slugify($s)
{
    $s = strtolower(trim((string) $s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-');
}

/* --------------------------------------------------------------- Validasi angka */
/** Ambil angka dari input. Mengembalikan null jika bukan angka valid. */
function num_in($v)
{
    if (is_int($v) || is_float($v)) {
        return (float) $v;
    }
    if (is_string($v) && trim($v) !== '' && is_numeric(trim($v))) {
        return (float) trim($v);
    }
    return null;
}
