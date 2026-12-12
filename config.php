<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$env = is_file(__DIR__ . '/.env') ? parse_ini_file(__DIR__ . '/.env', false, INI_SCANNER_RAW) : [];

$pdo = new PDO(
    'mysql:host=' . ($env['DB_HOST'] ?? 'localhost') . ';dbname=' . ($env['DB_NAME'] ?? 'loyalty_db') . ';charset=utf8mb4',
    $env['DB_USER'] ?? 'root',
    $env['DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

// Escape output (stops XSS)
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// CSRF token for every form
function csrf_field() {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Form expired. Go back and reload the page.');
    }
}
function require_login() {
    if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
    return $_SESSION['user'];
}
function page_start($title) {
    echo '<!doctype html><html lang="en"><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($title) . '</title><link rel="stylesheet" href="style.css">'
       . '<main><h1>' . e($title) . '</h1>';
}
