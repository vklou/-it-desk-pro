<?php
session_start();
require __DIR__ . '/../config/database.php';

// ---------- Language (default: English) ----------
const SUPPORTED_LANGS = ['en', 'ar'];

if (isset($_GET['lang']) && in_array($_GET['lang'], SUPPORTED_LANGS, true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$GLOBALS['LANG'] = $_SESSION['lang'] ?? 'en';
if (!in_array($GLOBALS['LANG'], SUPPORTED_LANGS, true)) {
    $GLOBALS['LANG'] = 'en';
}
$GLOBALS['STRINGS'] = require __DIR__ . '/../lang/' . $GLOBALS['LANG'] . '.php';

function current_lang(): string { return $GLOBALS['LANG']; }
function is_rtl(): bool { return current_lang() === 'ar'; }

function t(string $key, ...$args): string {
    $text = $GLOBALS['STRINGS'][$key] ?? $key;
    return $args ? vsprintf($text, $args) : $text;
}

function te(string $key, ...$args): string {
    return e(t($key, ...$args));
}

function lname(array $row, string $base = 'name'): string {
    return $row[$base . '_' . current_lang()] ?? '';
}

function lang_switch_url(string $lang): string {
    $params = $_GET;
    $params['lang'] = $lang;
    return strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($params);
}

function bootstrap_css(): string {
    $file = is_rtl() ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css';
    return '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/' . $file . '" rel="stylesheet">';
}

// ---------- General helpers ----------
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_role(array $roles): void {
    require_login();
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        die(e(t('err.forbidden')));
    }
}

// ---------- CSRF protection ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(400);
        die(e(t('err.invalid_request')));
    }
}

// ---------- Badge colors (labels come from the language files) ----------
const STATUS_BADGES   = ['new' => 'primary', 'in_progress' => 'warning', 'resolved' => 'success', 'closed' => 'secondary'];
const PRIORITY_BADGES = ['low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger'];
