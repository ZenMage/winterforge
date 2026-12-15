<?php
/**
 * Loaded at the top of every page (public site and admin).
 *
 * Content lives in two layers:
 *   1. Defaults in the repo:  includes/config.php, includes/products.php, includes/content.php
 *   2. Your edits from /admin: data/*.json (never in git, never overwritten by a deploy)
 * Anything saved in data/ wins over the defaults.
 */
define('WF_APP', true);
define('SITE_ROOT', dirname(__DIR__));
define('DATA_DIR', SITE_ROOT . '/data');
define('UPLOAD_DIR', SITE_ROOT . '/uploads');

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

/* ---------------------------------------------------------------------------
 * JSON data store
 * ------------------------------------------------------------------------- */

function data_load(string $name)
{
    $file = DATA_DIR . '/' . $name . '.json';
    if (!is_file($file)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : null;
}

function data_save(string $name, array $data): bool
{
    if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0755, true)) {
        return false;
    }
    $file = DATA_DIR . '/' . $name . '.json';
    $tmp  = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }
    return rename($tmp, $file);
}

/* ---------------------------------------------------------------------------
 * Load everything
 * ------------------------------------------------------------------------- */

$CONFIG = require __DIR__ . '/config.php';
$saved  = data_load('settings');
if ($saved) {
    $CONFIG = array_merge($CONFIG, array_intersect_key($saved, $CONFIG));
}

$CONTENT_DEFAULTS = require __DIR__ . '/content.php';
$CONTENT = $CONTENT_DEFAULTS;
$saved   = data_load('content');
if ($saved) {
    foreach ($CONTENT as $key => $def) {
        if (isset($saved[$key]) && is_string($saved[$key])) {
            $CONTENT[$key]['value'] = $saved[$key];
        }
    }
}

$IMAGE_SLOTS = require __DIR__ . '/images.php';
$IMAGE_OVERRIDES = data_load('images') ?: [];

$PRODUCTS = data_load('products');
if ($PRODUCTS === null) {
    $PRODUCTS = require __DIR__ . '/products.php';
}
$PRODUCTS = array_map('product_normalize', $PRODUCTS);

require __DIR__ . '/imaging.php';
require __DIR__ . '/square.php';
require __DIR__ . '/shop.php';

/* ---------------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------------- */

/** HTML-escape. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Read a setting. */
function cfg(string $key, $default = '')
{
    global $CONFIG;
    return $CONFIG[$key] ?? $default;
}

/** Raw page text by key. */
function txt(string $key): string
{
    global $CONTENT;
    return isset($CONTENT[$key]) ? (string) $CONTENT[$key]['value'] : '';
}

/** Page text, escaped, with single line breaks kept as <br>. */
function txt_line(string $key): string
{
    return nl2br(e(trim(txt($key))), false);
}

/** Page text, escaped, split into <p> paragraphs on blank lines. */
function txt_paras(string $key): string
{
    $out = '';
    foreach (preg_split('/\R\s*\R/', trim(txt($key))) as $para) {
        if (trim($para) !== '') {
            $out .= '<p>' . nl2br(e(trim($para)), false) . "</p>\n";
        }
    }
    return $out;
}

/** Fill in any missing product fields (older saved data, imports). */
function product_normalize(array $p): array
{
    return array_merge([
        'slug'        => '',
        'name'        => '',
        'category'    => '',
        'price'       => null,
        'from'        => false,
        'image'       => 'assets/img/placeholder.jpg',
        'summary'     => '',
        'featured'    => false,
        'visible'     => true,
        // Shop & stock
        'sell_online' => false,     // can be bought on the site (needs a price and Square)
        'track_stock' => false,     // false = made to order, never sells out
        'stock'       => 0,
        // Square link
        'square_item_id'      => '',
        'square_variation_id' => '',
        'square_version'      => 0,
        'square_image_id'     => '',
        'square_image_src'    => '',  // local image path that square_image_id was made from
        'dirty'               => false, // local changes not yet in Square
        'sync_error'          => '',
        'updated_at'          => 0,
    ], $p);
}

/** Save the product list. */
function products_save(): bool
{
    global $PRODUCTS;
    return data_save('products', array_values($PRODUCTS));
}

/** Index of a product by slug, or null. */
function product_index(string $slug): ?int
{
    global $PRODUCTS;
    foreach ($PRODUCTS as $i => $p) {
        if ($p['slug'] === $slug) { return $i; }
    }
    return null;
}

/** Index of a product by its Square item ID, or null. */
function product_index_by_square(string $itemId): ?int
{
    global $PRODUCTS;
    if ($itemId === '') { return null; }
    foreach ($PRODUCTS as $i => $p) {
        if ($p['square_item_id'] === $itemId) { return $i; }
    }
    return null;
}

/** A unique slug for a new product name. */
function product_unique_slug(string $name): string
{
    global $PRODUCTS;
    $base = strtolower(trim($name));
    if (function_exists('iconv')) {
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $base);
        if ($t !== false) { $base = $t; }
    }
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', $base), '-') ?: 'item';
    $base = substr($base, 0, 60);
    $taken = array_column($PRODUCTS, 'slug');
    $s = $base;
    $n = 2;
    while (in_array($s, $taken, true)) { $s = $base . '-' . $n++; }
    return $s;
}

/** Visible products, in order. */
function products_visible(): array
{
    global $PRODUCTS;
    return array_values(array_filter($PRODUCTS, function ($p) {
        return !isset($p['visible']) || $p['visible'];
    }));
}

/** Featured products (falls back to the first three). */
function products_featured(int $limit = 3): array
{
    $vis  = products_visible();
    $feat = array_values(array_filter($vis, function ($p) { return !empty($p['featured']); }));
    return array_slice($feat ?: $vis, 0, $limit);
}

/** Base path of the site, also correct from inside /admin. */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $fileDir   = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? SITE_ROOT . '/index.php')) ?: SITE_ROOT;
        $root      = realpath(SITE_ROOT) ?: SITE_ROOT;
        $sub       = str_replace('\\', '/', substr($fileDir, strlen($root)));   // e.g. "/admin" or ""
        if ($sub !== '' && substr($scriptDir, -strlen($sub)) === $sub) {
            $scriptDir = substr($scriptDir, 0, -strlen($sub));
        }
        $base = rtrim($scriptDir, '/') . '/';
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
    $file = SITE_ROOT . '/assets/' . ltrim($path, '/');
    $v    = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

/** Built-in image under assets/img/. */
function img(string $path): string
{
    return file_url('assets/img/' . ltrim($path, '/'));
}

/** URL for a site-root-relative file path such as a product image. */
function file_url(string $path): string
{
    $path = ltrim($path, '/');
    if ($path === '') {
        $path = 'assets/img/placeholder.jpg';
    }
    // Version string so browsers fetch a replaced photo instead of an old cached copy.
    $file = SITE_ROOT . '/' . $path;
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Path (site-root-relative) for one of the replaceable site images. */
function site_img_path(string $slot): string
{
    global $IMAGE_SLOTS, $IMAGE_OVERRIDES;
    if (!empty($IMAGE_OVERRIDES[$slot]) && is_file(SITE_ROOT . '/' . $IMAGE_OVERRIDES[$slot])) {
        return $IMAGE_OVERRIDES[$slot];
    }
    return $IMAGE_SLOTS[$slot]['default'] ?? 'assets/img/placeholder.jpg';
}

function site_img(string $slot): string
{
    return file_url(site_img_path($slot));
}

/** Pixel size of a site image, for width/height attributes. */
function img_size(string $relPath): array
{
    $info = @getimagesize(SITE_ROOT . '/' . ltrim($relPath, '/'));
    return $info ? [$info[0], $info[1]] : [1200, 800];
}

function price_label(array $p): string
{
    if (!isset($p['price']) || $p['price'] === null || $p['price'] === '') {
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
