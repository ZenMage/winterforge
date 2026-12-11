<?php
/**
 * Loaded at the top of every page.
 */
define('WF_APP', true);

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('America/Toronto');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$CONFIG   = require __DIR__ . '/config.php';
$PRODUCTS = require __DIR__ . '/products.php';

/** HTML-escape. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Read a config value. */
function cfg(string $key, $default = '')
{
    global $CONFIG;
    return $CONFIG[$key] ?? $default;
}

/** Base path of the site (works at the domain root or in a sub-folder). */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $dir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim($dir, '/') . '/';
    }
    return $base;
}

/** Link to a page or file inside the site. */
function url(string $path = ''): string
{
    return base_path() . ltrim($path, '/');
}

/** Asset URL with a cache-busting version based on the file's modified time. */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/assets/' . ltrim($path, '/');
    $v    = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Plain image URL (no version string). */
function img(string $path): string
{
    return url('assets/img/' . ltrim($path, '/'));
}

function price_label(array $p): string
{
    if ($p['price'] === null || $p['price'] === '') {
        return 'Price on request';
    }
    $amount = '$' . number_format((float) $p['price'], 2);
    $amount = preg_replace('/\.00$/', '', $amount);
    return (!empty($p['from']) ? 'From ' : '') . $amount;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** Years in business, for copy like "8 years at the anvil". */
function years_forging(): int
{
    return max(1, (int) date('Y') - (int) cfg('established', date('Y')));
}

/** Small inline snowflake used as an ornament. */
function snowflake(string $class = 'flake'): string
{
    return '<svg class="' . e($class) . '" viewBox="0 0 64 64" aria-hidden="true" focusable="false">'
        . '<g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round">'
        . '<path d="M32 4v56M7.8 18l48.4 28M7.8 46l48.4-28"/>'
        . '<path d="M32 12l-6-6M32 12l6-6M32 52l-6 6M32 52l6 6"/>'
        . '<path d="M14.7 22l-8.2-2.2M14.7 22l2.2-8.2M49.3 42l8.2 2.2M49.3 42l-2.2 8.2"/>'
        . '<path d="M14.7 42l-2.2 8.2M14.7 42l-8.2 2.2M49.3 22l2.2-8.2M49.3 22l8.2-2.2"/>'
        . '</g></svg>';
}
