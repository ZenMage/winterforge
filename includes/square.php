<?php
/**
 * Square integration: settings, API client and two-way sync.
 *
 * Products on the site and items in Square are linked by Square item ID.
 * - Edits made in /admin are pushed to Square right away (and retried by the sync if that fails).
 * - Edits made in Square reach the site through the webhook (square-webhook.php)
 *   and the scheduled sync (includes/cron-sync.php).
 * - Whichever side changed most recently wins; a local edit that hasn't reached
 *   Square yet ("dirty") is never overwritten by a pull.
 */
if (!defined('WF_APP')) { http_response_code(403); exit; }

const SQUARE_API_VERSION = '2026-11-18';

/* ---------------------------------------------------------------------------
 * Settings (data/square.json — never in git)
 * ------------------------------------------------------------------------- */

function sq_settings(): array
{
    static $cache = null;
    if ($cache === null || !empty($GLOBALS['SQ_SETTINGS_DIRTY'])) {
        $cache = array_merge([
            'environment'       => 'production',
            'access_token'      => '',
            'location_id'       => '',
            'location_name'     => '',
            'currency'          => 'CAD',
            'merchant_name'     => '',
            'webhook_key'       => '',
            'webhook_url'       => '',
            'tax_id'            => '',
            'tax_name'          => '',
            'shop_enabled'      => false,
            'new_items_visible' => false,
            'catalog_time'      => '',     // Square's latest_time from the last catalog pull
            'linked_at'         => 0,      // when the first product match was completed
            'last_sync'         => 0,
            'last_sync_note'    => '',
        ], data_load('square') ?: []);
        $GLOBALS['SQ_SETTINGS_DIRTY'] = false;
    }
    return $cache;
}

function sq_save_settings(array $changes): bool
{
    $s = array_merge(sq_settings(), $changes);
    $ok = data_save('square', $s);
    $GLOBALS['SQ_SETTINGS_DIRTY'] = true;
    return $ok;
}

/** Token and location set. */
function sq_connected(): bool
{
    $s = sq_settings();
    return $s['access_token'] !== '' && $s['location_id'] !== '';
}

/** Online shopping is switched on and usable. */
function shop_open(): bool
{
    return sq_connected() && sq_settings()['shop_enabled'] && sq_settings()['linked_at'] > 0;
}

/** Link to an item in the Square Dashboard. */
function sq_dashboard_item_url(string $itemId): string
{
    $host = sq_settings()['environment'] === 'sandbox' ? 'squareupsandbox.com' : 'squareup.com';
    return 'https://app.' . $host . '/dashboard/items/library/' . rawurlencode($itemId);
}

/* ---------------------------------------------------------------------------
 * Log (data/square-log.json, newest first, last 150 lines)
 * ------------------------------------------------------------------------- */

function sq_log(string $level, string $msg): void
{
    $log = data_load('square-log') ?: [];
    array_unshift($log, [time(), $level, $msg]);
    data_save('square-log', array_slice($log, 0, 150));
}

/* ---------------------------------------------------------------------------
 * Lock so two syncs (webhook + cron + admin) never run at once
 * ------------------------------------------------------------------------- */

function sq_lock(int $wait = 25)
{
    if (!is_dir(DATA_DIR)) { @mkdir(DATA_DIR, 0755, true); }
    $fh = @fopen(DATA_DIR . '/sync.lock', 'c');
    if (!$fh) { return null; }
    $until = time() + $wait;
    do {
        if (flock($fh, LOCK_EX | LOCK_NB)) { return $fh; }
        usleep(250000);
    } while (time() < $until);
    fclose($fh);
    return null;
}

function sq_unlock($fh): void
{
    if ($fh) { flock($fh, LOCK_UN); fclose($fh); }
}

/** Re-read products from disk (another request may have changed them while we waited for the lock). */
function products_reload(): void
{
    global $PRODUCTS;
    $saved = data_load('products');
    if ($saved !== null) {
        $PRODUCTS = array_map('product_normalize', $saved);
    }
}

/* ---------------------------------------------------------------------------
 * HTTP client
 * ------------------------------------------------------------------------- */

function sq_base_url(?string $env = null): string
{
    $override = getenv('WF_SQUARE_BASE');     // local testing only
    if ($override) { return rtrim($override, '/'); }
    $env = $env ?? sq_settings()['environment'];
    return $env === 'sandbox' ? 'https://connect.squareupsandbox.com' : 'https://connect.squareup.com';
}

/**
 * Call the Square API. Returns ['ok' => bool, 'status' => int, 'data' => array, 'error' => string].
 * $auth lets the settings page test a token before saving it: ['token' => ..., 'env' => ...].
 */
function sq_request(string $method, string $path, ?array $body = null, array $auth = []): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'The PHP curl extension is not available on this server.'];
    }
    $token = $auth['token'] ?? sq_settings()['access_token'];
    $url   = sq_base_url($auth['env'] ?? null) . $path;
    $headers = [
        'Authorization: Bearer ' . $token,
        'Square-Version: ' . SQUARE_API_VERSION,
        'Accept: application/json',
    ];
    $payload = null;
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $payload = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
        $raw    = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $cerr   = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            if ($attempt < 2) { sleep($attempt + 1); continue; }
            return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Could not reach Square: ' . $cerr];
        }
        if (($status === 429 || $status >= 500) && $attempt < 2) {
            sleep($attempt + 1);
            continue;
        }
        $data = json_decode((string) $raw, true) ?: [];
        if ($status >= 200 && $status < 300) {
            return ['ok' => true, 'status' => $status, 'data' => $data, 'error' => ''];
        }
        return ['ok' => false, 'status' => $status, 'data' => $data, 'error' => sq_error_text($data, $status)];
    }
    return ['ok' => false, 'status' => 0, 'data' => [], 'error' => 'Square request failed.'];
}

function sq_error_text(array $data, int $status): string
{
    $e = $data['errors'][0] ?? null;
    if ($e) {
        if (($e['code'] ?? '') === 'UNAUTHORIZED' || $status === 401) {
            return 'Square rejected the access token. Check it in Admin → Square.';
        }
        return trim(($e['detail'] ?? '') . ' (' . ($e['code'] ?? $status) . ')');
    }
    return 'Square returned HTTP ' . $status . '.';
}

/** Upload a photo and attach it to an item as its primary image. Returns the image ID or null. */
function sq_upload_image(string $itemId, string $file, ?string &$error = null): ?string
{
    $req = [
        'idempotency_key' => bin2hex(random_bytes(16)),
        'object_id'       => $itemId,
        'is_primary'      => true,
        'image'           => ['type' => 'IMAGE', 'id' => '#img', 'image_data' => ['caption' => '']],
    ];
    $mime = (function_exists('mime_content_type') ? @mime_content_type($file) : '') ?: 'image/jpeg';
    $ch = curl_init(sq_base_url() . '/v2/catalog/images');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . sq_settings()['access_token'],
            'Square-Version: ' . SQUARE_API_VERSION,
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS     => [
            'request' => sq_curl_json_part($req),
            'file'    => new CURLFile($file, $mime, basename($file)),
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 60,
    ]);
    $raw    = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = json_decode((string) $raw, true) ?: [];
    if ($status >= 200 && $status < 300 && !empty($data['image']['id'])) {
        return $data['image']['id'];
    }
    $error = 'Photo upload to Square failed: ' . sq_error_text($data, $status);
    return null;
}

/** The JSON "request" part of a multipart upload (CURLStringFile needs PHP 8.1+, so fall back to a temp file). */
function sq_curl_json_part(array $req)
{
    $json = json_encode($req, JSON_UNESCAPED_SLASHES);
    if (class_exists('CURLStringFile')) {
        return new CURLStringFile($json, 'request.json', 'application/json');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'wfreq');
    file_put_contents($tmp, $json);
    register_shutdown_function(function () use ($tmp) { @unlink($tmp); });
    return new CURLFile($tmp, 'application/json', 'request.json');
}

/** Download a Square image URL to a temp file. */
function sq_download(string $url): ?string
{
    if (!preg_match('#^https://#i', $url) && !getenv('WF_SQUARE_BASE')) { return null; }
    $tmp = tempnam(sys_get_temp_dir(), 'wfimg');
    $fh  = fopen($tmp, 'wb');
    $ch  = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
                            CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 60]);
    $ok     = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    fclose($fh);
    if (!$ok || $status !== 200 || filesize($tmp) === 0) { @unlink($tmp); return null; }
    return $tmp;
}

/* ---------------------------------------------------------------------------
 * Lookups
 * ------------------------------------------------------------------------- */

function sq_locations(array $auth = []): array
{
    $r = sq_request('GET', '/v2/locations', null, $auth);
    if (!$r['ok']) { return ['error' => $r['error']]; }
    $out = [];
    foreach ($r['data']['locations'] ?? [] as $l) {
        if (($l['status'] ?? 'ACTIVE') === 'ACTIVE') {
            $out[] = ['id' => $l['id'], 'name' => $l['name'] ?? $l['id'], 'currency' => $l['currency'] ?? 'CAD',
                      'business_name' => $l['business_name'] ?? ''];
        }
    }
    return ['locations' => $out];
}

/** Every catalog object of the given types (handles paging). */
function sq_list_all(string $types): array
{
    $out = [];
    $cursor = '';
    do {
        $r = sq_request('GET', '/v2/catalog/list?types=' . rawurlencode($types) . ($cursor ? '&cursor=' . rawurlencode($cursor) : ''));
        if (!$r['ok']) { return ['error' => $r['error']]; }
        foreach ($r['data']['objects'] ?? [] as $o) { $out[] = $o; }
        $cursor = $r['data']['cursor'] ?? '';
    } while ($cursor !== '');
    return ['objects' => $out];
}

function sq_taxes(): array
{
    $r = sq_list_all('TAX');
    if (isset($r['error'])) { return $r; }
    $out = [];
    foreach ($r['objects'] as $o) {
        if (!empty($o['is_deleted'])) { continue; }
        $t = $o['tax_data'] ?? [];
        if (isset($t['enabled']) && !$t['enabled']) { continue; }
        $out[] = ['id' => $o['id'], 'name' => ($t['name'] ?? 'Tax') . (isset($t['percentage']) ? ' (' . $t['percentage'] . '%)' : '')];
    }
    return ['taxes' => $out];
}

function sq_lower(string $s): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
}

/** Category name → ID, creating the category in Square when needed. */
function sq_category_id(string $name): ?string
{
    $name = trim($name);
    if ($name === '') { return null; }
    $cache = data_load('square-categories') ?: [];
    $key = sq_lower($name);
    if (!empty($cache['by_name'][$key])) { return $cache['by_name'][$key]; }

    $r = sq_request('POST', '/v2/catalog/search', [
        'object_types' => ['CATEGORY'],
        'query'        => ['exact_query' => ['attribute_name' => 'name', 'attribute_value' => $name]],
    ]);
    $id = null;
    if ($r['ok']) {
        foreach ($r['data']['objects'] ?? [] as $o) {
            if (empty($o['is_deleted'])) { $id = $o['id']; break; }
        }
    }
    if (!$id) {
        $r = sq_request('POST', '/v2/catalog/object', [
            'idempotency_key' => bin2hex(random_bytes(16)),
            'object' => ['type' => 'CATEGORY', 'id' => '#cat', 'category_data' => ['name' => $name]],
        ]);
        if (!$r['ok']) { sq_log('error', 'Could not create category "' . $name . '": ' . $r['error']); return null; }
        $id = $r['data']['catalog_object']['id'] ?? null;
    }
    if ($id) {
        $cache['by_name'][$key] = $id;
        $cache['by_id'][$id] = $name;
        data_save('square-categories', $cache);
    }
    return $id;
}

/** Category ID → name (uses related objects from a search when given). */
function sq_category_name(string $id, array $related = []): string
{
    foreach ($related as $o) {
        if (($o['id'] ?? '') === $id && ($o['type'] ?? '') === 'CATEGORY') {
            return $o['category_data']['name'] ?? '';
        }
    }
    $cache = data_load('square-categories') ?: [];
    if (!empty($cache['by_id'][$id])) { return $cache['by_id'][$id]; }
    $r = sq_request('GET', '/v2/catalog/object/' . rawurlencode($id));
    $name = $r['ok'] ? ($r['data']['object']['category_data']['name'] ?? '') : '';
    if ($name !== '') {
        $cache['by_id'][$id] = $name;
        $cache['by_name'][sq_lower($name)] = $id;
        data_save('square-categories', $cache);
    }
    return $name;
}

/* ---------------------------------------------------------------------------
 * Inventory
 * ------------------------------------------------------------------------- */

/** Current in-stock counts for variation IDs at our location: [variation_id => int]. */
function sq_fetch_counts(array $variationIds): array
{
    $variationIds = array_values(array_unique(array_filter($variationIds)));
    $out = array_fill_keys($variationIds, 0);
    if (!$variationIds) { return $out; }
    foreach (array_chunk($variationIds, 100) as $chunk) {
        $cursor = '';
        do {
            $body = ['catalog_object_ids' => $chunk, 'location_ids' => [sq_settings()['location_id']], 'states' => ['IN_STOCK']];
            if ($cursor) { $body['cursor'] = $cursor; }
            $r = sq_request('POST', '/v2/inventory/counts/batch-retrieve', $body);
            if (!$r['ok']) { return ['error' => $r['error']]; }
            foreach ($r['data']['counts'] ?? [] as $c) {
                if (($c['state'] ?? '') === 'IN_STOCK') {
                    $out[$c['catalog_object_id']] = max(0, (int) floor((float) $c['quantity']));
                }
            }
            $cursor = $r['data']['cursor'] ?? '';
        } while ($cursor !== '');
    }
    return $out;
}

function sq_set_stock(string $variationId, int $qty): array
{
    return sq_request('POST', '/v2/inventory/changes/batch-create', [
        'idempotency_key' => bin2hex(random_bytes(16)),
        'changes' => [[
            'type' => 'PHYSICAL_COUNT',
            'physical_count' => [
                'catalog_object_id' => $variationId,
                'state'             => 'IN_STOCK',
                'location_id'       => sq_settings()['location_id'],
                'quantity'          => (string) max(0, $qty),
                'occurred_at'       => gmdate('Y-m-d\TH:i:s\Z'),
            ],
        ]],
        'ignore_unchanged_counts' => true,
    ]);
}

/* ---------------------------------------------------------------------------
 * Push: site → Square
 * ------------------------------------------------------------------------- */

/** Strip read-only fields before sending an object back to Square. */
function sq_clean_object(array $o): array
{
    unset($o['updated_at'], $o['created_at'], $o['catalog_v1_ids']);
    if (isset($o['item_data'])) {
        unset($o['item_data']['description_plaintext'], $o['item_data']['description'], $o['item_data']['channels']);
        foreach ($o['item_data']['variations'] ?? [] as $k => $v) {
            unset($v['updated_at'], $v['created_at'], $v['catalog_v1_ids']);
            $o['item_data']['variations'][$k] = $v;
        }
    }
    return $o;
}

/**
 * Create or update the Square item for product $i, including photo and (if $pushStock) stock.
 * Returns ['ok' => bool, 'error' => string]. Updates $PRODUCTS[$i] in memory (caller saves).
 */
function sq_push_product(int $i, bool $pushStock = false, int $depth = 0): array
{
    global $PRODUCTS;
    $p = $PRODUCTS[$i];
    if (!sq_connected() || empty($p['square_sync'])) {
        return ['ok' => true, 'error' => ''];
    }
    $s = sq_settings();
    $money = $p['price'] === null ? null : ['amount' => (int) round($p['price'] * 100), 'currency' => $s['currency'] ?: 'CAD'];
    $catId = sq_category_id($p['category']);
    $html  = $p['summary'] !== '' ? '<p>' . htmlspecialchars($p['summary'], ENT_QUOTES, 'UTF-8') . '</p>' : '';

    $obj = null;
    if ($p['square_item_id'] !== '') {
        $r = sq_request('GET', '/v2/catalog/object/' . rawurlencode($p['square_item_id']));
        if ($r['ok'] && empty($r['data']['object']['is_deleted'])) {
            $obj = sq_clean_object($r['data']['object']);
        } elseif ($r['status'] === 404 || !empty($r['data']['object']['is_deleted'])) {
            // Deleted in Square meanwhile: re-create it.
            $p['square_item_id'] = $p['square_variation_id'] = $p['square_image_id'] = $p['square_image_src'] = '';
        } else {
            return sq_push_failed($i, $r['error']);
        }
    }

    if ($obj) {
        // Update only the fields the site manages; keep everything else set in Square.
        $obj['item_data']['name'] = $p['name'];
        $obj['item_data']['description_html'] = $html;
        if ($catId) {
            $obj['item_data']['categories'] = [['id' => $catId, 'ordinal' => 0]];
            $obj['item_data']['reporting_category'] = ['id' => $catId];
        }
        $vk = 0;
        foreach ($obj['item_data']['variations'] ?? [] as $k => $v) {
            if ($v['id'] === $p['square_variation_id']) { $vk = $k; break; }
        }
        $vd = &$obj['item_data']['variations'][$vk]['item_variation_data'];
        if ($money) { $vd['pricing_type'] = 'FIXED_PRICING'; $vd['price_money'] = $money; }
        else        { $vd['pricing_type'] = 'VARIABLE_PRICING'; unset($vd['price_money']); }
        $vd['track_inventory'] = (bool) $p['track_stock'];
        foreach ($vd['location_overrides'] ?? [] as $k => $lo) {
            if (($lo['location_id'] ?? '') === $s['location_id'] && array_key_exists('track_inventory', $lo)) {
                $vd['location_overrides'][$k]['track_inventory'] = (bool) $p['track_stock'];
            }
        }
        unset($vd);
    } else {
        $vd = ['item_id' => '#item', 'name' => 'Regular', 'pricing_type' => $money ? 'FIXED_PRICING' : 'VARIABLE_PRICING',
               'track_inventory' => (bool) $p['track_stock']];
        if ($money) { $vd['price_money'] = $money; }
        $obj = [
            'type' => 'ITEM',
            'id'   => '#item',
            'present_at_all_locations' => true,
            'item_data' => [
                'name'             => $p['name'],
                'description_html' => $html,
                'variations'       => [['type' => 'ITEM_VARIATION', 'id' => '#var', 'present_at_all_locations' => true,
                                        'item_variation_data' => $vd]],
            ],
        ];
        if ($catId) {
            $obj['item_data']['categories'] = [['id' => $catId, 'ordinal' => 0]];
            $obj['item_data']['reporting_category'] = ['id' => $catId];
        }
        if ($s['tax_id']) { $obj['item_data']['tax_ids'] = [$s['tax_id']]; }
        $pushStock = $pushStock || $p['track_stock'];
    }

    $r = sq_request('POST', '/v2/catalog/object', ['idempotency_key' => bin2hex(random_bytes(16)), 'object' => $obj]);
    if (!$r['ok'] && ($r['data']['errors'][0]['code'] ?? '') === 'VERSION_MISMATCH' && $depth < 2) {
        // Someone edited it in Square a moment ago — our edit is newer, so retry on the latest version.
        $PRODUCTS[$i] = $p;
        return sq_push_product($i, $pushStock, $depth + 1);
    }
    if (!$r['ok']) {
        $PRODUCTS[$i] = $p;
        return sq_push_failed($i, $r['error']);
    }
    $saved = $r['data']['catalog_object'];
    $p['square_item_id'] = $saved['id'];
    $vars = $saved['item_data']['variations'] ?? [];
    $varId = $vars[0]['id'] ?? '';
    foreach ($vars as $v) { if ($v['id'] === $p['square_variation_id']) { $varId = $v['id']; } }
    $p['square_variation_id'] = $varId;
    $p['square_version'] = (int) ($saved['version'] ?? 0);

    // Photo
    $err = '';
    $photoChanged = false;
    $local = SITE_ROOT . '/' . ltrim($p['image'], '/');
    if (!is_placeholder_image($p['image']) && $p['image'] !== $p['square_image_src'] && is_file($local)) {
        $old = $p['square_image_src'] !== '' ? $p['square_image_id'] : '';
        $imgId = sq_upload_image($p['square_item_id'], $local, $err);
        if ($imgId) {
            $p['square_image_id']  = $imgId;
            $p['square_image_src'] = $p['image'];
            $photoChanged = true;
            if ($old) { sq_request('DELETE', '/v2/catalog/object/' . rawurlencode($old)); }
        }
    } elseif (is_placeholder_image($p['image']) && $p['square_image_src'] !== '' && $p['square_image_id'] !== '') {
        sq_request('DELETE', '/v2/catalog/object/' . rawurlencode($p['square_image_id']));
        $p['square_image_id'] = $p['square_image_src'] = '';
        $photoChanged = true;
    }
    if ($photoChanged) {
        // Photo changes bump the item's version; record it so we don't pull our own change back.
        $g = sq_request('GET', '/v2/catalog/object/' . rawurlencode($p['square_item_id']));
        if ($g['ok']) { $p['square_version'] = (int) ($g['data']['object']['version'] ?? $p['square_version']); }
    }

    // Stock
    if ($pushStock && $p['track_stock'] && $p['square_variation_id']) {
        $st = sq_set_stock($p['square_variation_id'], (int) $p['stock']);
        if (!$st['ok']) { $err = trim($err . ' Stock update failed: ' . $st['error']); }
    }

    $p['dirty'] = $err !== '';
    $p['sync_error'] = $err;
    $PRODUCTS[$i] = $p;
    if ($err) { sq_log('error', '"' . $p['name'] . '": ' . $err); }
    return ['ok' => $err === '', 'error' => $err];
}

function sq_push_failed(int $i, string $error): array
{
    global $PRODUCTS;
    $PRODUCTS[$i]['dirty'] = true;
    $PRODUCTS[$i]['sync_error'] = $error;
    sq_log('error', 'Could not update "' . $PRODUCTS[$i]['name'] . '" in Square: ' . $error);
    return ['ok' => false, 'error' => $error];
}

function sq_delete_item(string $itemId): array
{
    if (!sq_connected() || $itemId === '') { return ['ok' => true, 'error' => '']; }
    $r = sq_request('DELETE', '/v2/catalog/object/' . rawurlencode($itemId));
    if (!$r['ok'] && $r['status'] !== 404) {
        sq_log('error', 'Could not delete item ' . $itemId . ' in Square: ' . $r['error']);
        return $r;
    }
    return ['ok' => true, 'error' => ''];
}

/* ---------------------------------------------------------------------------
 * Pull: Square → site
 * ------------------------------------------------------------------------- */

/** Read the fields the site uses from a Square ITEM object. */
function sq_item_fields(array $obj, array $related = []): array
{
    $d   = $obj['item_data'] ?? [];
    $var = $d['variations'][0] ?? [];
    $vd  = $var['item_variation_data'] ?? [];
    $price = null;
    if (($vd['pricing_type'] ?? 'FIXED_PRICING') === 'FIXED_PRICING' && isset($vd['price_money']['amount'])) {
        $price = round($vd['price_money']['amount'] / 100, 2);
    }
    $track = !empty($vd['track_inventory']);
    foreach ($vd['location_overrides'] ?? [] as $lo) {
        if (($lo['location_id'] ?? '') === sq_settings()['location_id'] && array_key_exists('track_inventory', $lo)) {
            $track = (bool) $lo['track_inventory'];
        }
    }
    $catId = $d['categories'][0]['id'] ?? ($d['reporting_category']['id'] ?? ($d['category_id'] ?? ''));
    $summary = trim((string) ($d['description_plaintext'] ?? strip_tags((string) ($d['description_html'] ?? ($d['description'] ?? '')))));
    $imageId = $d['image_ids'][0] ?? '';
    $imageUrl = '';
    foreach ($related as $o) {
        if (($o['id'] ?? '') === $imageId) { $imageUrl = $o['image_data']['url'] ?? ''; }
    }
    return [
        'name'         => (string) ($d['name'] ?? ''),
        'summary'      => function_exists('mb_substr') ? mb_substr($summary, 0, 400) : substr($summary, 0, 400),
        'price'        => $price,
        'category'     => $catId ? sq_category_name($catId, $related) : '',
        'track_stock'  => $track,
        'variation_id' => (string) ($var['id'] ?? ''),
        'version'      => (int) ($obj['version'] ?? 0),
        'image_id'     => $imageId,
        'image_url'    => $imageUrl,
        'variations'   => count($d['variations'] ?? []),
    ];
}

/** Bring a Square photo down to the site. Returns the local path or null. */
function sq_fetch_image(string $imageId, string $url): ?string
{
    if ($url === '' && $imageId !== '') {
        $r = sq_request('GET', '/v2/catalog/object/' . rawurlencode($imageId));
        $url = $r['ok'] ? ($r['data']['object']['image_data']['url'] ?? '') : '';
    }
    if ($url === '') { return null; }
    $tmp = sq_download($url);
    if (!$tmp) { sq_log('warn', 'Could not download a photo from Square.'); return null; }
    $err = null;
    $rel = store_image_file($tmp, 'products', 1200, false, $err);
    @unlink($tmp);
    return $rel;
}

/** Apply a Square item to product $i (existing) or create a new product. Returns a short description of what changed. */
function sq_apply_item(array $obj, array $related, ?int $i): string
{
    global $PRODUCTS;
    $f = sq_item_fields($obj, $related);
    if ($i === null) {
        $p = product_normalize([
            'slug'        => product_unique_slug($f['name'] ?: 'item'),
            'visible'     => (bool) sq_settings()['new_items_visible'],
            'square_sync' => true,
            'sell_online' => $f['price'] !== null,
        ]);
        $PRODUCTS[] = $p;
        $i = count($PRODUCTS) - 1;
        $what = 'imported';
    } else {
        $p = $PRODUCTS[$i];
        $what = 'updated';
    }

    $p['name']        = $f['name'] ?: $p['name'];
    $p['summary']     = $f['summary'] !== '' ? $f['summary'] : $p['summary'];
    $p['price']       = $f['price'];
    $p['category']    = $f['category'] !== '' ? $f['category'] : ($p['category'] !== '' ? $p['category'] : 'Other');
    $p['track_stock'] = $f['track_stock'];
    $p['square_item_id']      = $obj['id'];
    $p['square_variation_id'] = $f['variation_id'];
    $p['square_version']      = $f['version'];
    $p['square_sync']         = true;
    if ($f['price'] === null) { $p['sell_online'] = false; }

    if ($f['image_id'] !== '' && $f['image_id'] !== $p['square_image_id']) {
        $local = sq_fetch_image($f['image_id'], $f['image_url']);
        if ($local) {
            delete_upload($p['image']);
            $p['image'] = $local;
            $p['square_image_id']  = $f['image_id'];
            $p['square_image_src'] = $local;
        }
    } elseif ($f['image_id'] === '' && $p['square_image_id'] !== '') {
        // Photo removed in Square.
        delete_upload($p['image']);
        $p['image'] = 'assets/img/placeholder.jpg';
        $p['square_image_id'] = $p['square_image_src'] = '';
    }
    $p['dirty'] = false;
    $p['sync_error'] = '';
    $PRODUCTS[$i] = $p;
    return $what;
}

/** Only regular sellable items come to the website. */
function sq_item_importable(array $obj): bool
{
    $d = $obj['item_data'] ?? [];
    $type = $d['product_type'] ?? 'REGULAR';
    return !empty($d['variations']) && in_array($type, ['REGULAR', 'FOOD_AND_BEV', ''], true) && empty($d['is_archived']);
}

/**
 * Pull catalog changes since the last pull. Imports new items only after the first match is done.
 * Returns ['changed' => int, 'error' => string].
 */
function sq_pull_catalog(): array
{
    global $PRODUCTS;
    $s = sq_settings();
    $changed = 0;
    $cursor = '';
    $latest = $s['catalog_time'];
    $itemIds = [];
    $objects = [];
    $related = [];
    do {
        $body = ['object_types' => ['ITEM', 'ITEM_VARIATION'], 'include_deleted_objects' => true,
                 'include_related_objects' => true, 'limit' => 100];
        if ($s['catalog_time']) { $body['begin_time'] = $s['catalog_time']; }
        if ($cursor) { $body['cursor'] = $cursor; }
        $r = sq_request('POST', '/v2/catalog/search', $body);
        if (!$r['ok']) { return ['changed' => 0, 'error' => $r['error']]; }
        foreach ($r['data']['objects'] ?? [] as $o) {
            if ($o['type'] === 'ITEM') { $objects[$o['id']] = $o; }
            elseif ($o['type'] === 'ITEM_VARIATION' && !empty($o['item_variation_data']['item_id'])) {
                $itemIds[] = $o['item_variation_data']['item_id'];
            }
        }
        foreach ($r['data']['related_objects'] ?? [] as $o) { $related[] = $o; }
        $latest = $r['data']['latest_time'] ?? $latest;
        $cursor = $r['data']['cursor'] ?? '';
    } while ($cursor !== '');

    // Variation-only changes: fetch their parent items.
    $missing = array_values(array_diff(array_unique($itemIds), array_keys($objects)));
    foreach (array_chunk($missing, 100) as $chunk) {
        $r = sq_request('POST', '/v2/catalog/batch-retrieve', ['object_ids' => $chunk, 'include_related_objects' => true]);
        if ($r['ok']) {
            foreach ($r['data']['objects'] ?? [] as $o) { $objects[$o['id']] = $o; }
            foreach ($r['data']['related_objects'] ?? [] as $o) { $related[] = $o; }
        }
    }

    foreach ($objects as $id => $o) {
        $i = product_index_by_square($id);
        $gone = !empty($o['is_deleted']) || !empty($o['item_data']['is_archived']);
        if ($gone) {
            if ($i !== null) {
                $name = $PRODUCTS[$i]['name'];
                delete_upload($PRODUCTS[$i]['image']);
                array_splice($PRODUCTS, $i, 1);
                sq_log('info', '"' . $name . '" was deleted or archived in Square, so it was removed from the website.');
                $changed++;
            }
            continue;
        }
        if ($i === null) {
            if (!$s['linked_at'] || !sq_item_importable($o)) { continue; }
            sq_apply_item($o, $related, null);
            $n = end($PRODUCTS)['name'];
            sq_log('info', 'New Square item "' . $n . '" was added to the website' . ($s['new_items_visible'] ? '.' : ' (hidden until you show it).'));
            $changed++;
            continue;
        }
        $p = $PRODUCTS[$i];
        if ((int) ($o['version'] ?? 0) <= (int) $p['square_version']) { continue; }   // our own change, or nothing new
        if ($p['dirty']) { continue; }   // a newer local edit is waiting to go up; it wins
        sq_apply_item($o, $related, $i);
        sq_log('info', '"' . $PRODUCTS[$i]['name'] . '" was updated from Square.');
        $changed++;
    }

    sq_save_settings(['catalog_time' => $latest]);
    return ['changed' => $changed, 'error' => ''];
}

/** Refresh stock counts from Square for every linked, stock-tracked product. */
function sq_pull_inventory(?array $onlyVariationIds = null): array
{
    global $PRODUCTS;
    $ids = [];
    foreach ($PRODUCTS as $p) {
        if ($p['square_variation_id'] && $p['track_stock'] && !$p['dirty']) { $ids[] = $p['square_variation_id']; }
    }
    if ($onlyVariationIds !== null) { $ids = array_values(array_intersect($ids, $onlyVariationIds)); }
    if (!$ids) { return ['changed' => 0, 'error' => '']; }
    $counts = sq_fetch_counts($ids);
    if (isset($counts['error'])) { return ['changed' => 0, 'error' => $counts['error']]; }
    $changed = 0;
    foreach ($PRODUCTS as $k => $p) {
        $v = $p['square_variation_id'];
        if ($v && isset($counts[$v]) && $p['track_stock'] && !$p['dirty'] && (int) $p['stock'] !== $counts[$v]) {
            $PRODUCTS[$k]['stock'] = $counts[$v];
            $changed++;
        }
    }
    return ['changed' => $changed, 'error' => ''];
}

/** Apply counts from an inventory.count.updated webhook. */
function sq_apply_counts(array $counts): int
{
    global $PRODUCTS;
    $loc = sq_settings()['location_id'];
    $changed = 0;
    foreach ($counts as $c) {
        if (($c['location_id'] ?? '') !== $loc || ($c['state'] ?? '') !== 'IN_STOCK') { continue; }
        foreach ($PRODUCTS as $k => $p) {
            if ($p['square_variation_id'] === ($c['catalog_object_id'] ?? '') && !$p['dirty']) {
                $q = max(0, (int) floor((float) ($c['quantity'] ?? 0)));
                if ((int) $p['stock'] !== $q) { $PRODUCTS[$k]['stock'] = $q; $changed++; }
            }
        }
    }
    return $changed;
}

/**
 * Full two-way sync: push waiting local edits, pull catalog changes, refresh stock.
 * Safe to call from the webhook, cron and admin; only one runs at a time.
 */
function sq_sync_all(string $source = 'manual'): array
{
    global $PRODUCTS;
    if (!sq_connected()) { return ['ok' => false, 'note' => 'Square is not connected.']; }
    $lock = sq_lock();
    if (!$lock) { return ['ok' => false, 'note' => 'Another sync is running. Try again in a minute.']; }
    products_reload();

    $pushed = $failed = 0;
    foreach ($PRODUCTS as $i => $p) {
        if ($p['dirty'] && $p['square_sync']) {
            $r = sq_push_product($i, true);
            $r['ok'] ? $pushed++ : $failed++;
        }
    }
    $pull = sq_linked() ? sq_pull_catalog() : ['changed' => 0, 'error' => ''];
    $inv  = sq_pull_inventory();
    products_save();

    $errors = array_filter([$pull['error'], $inv['error']]);
    $note = sprintf('%s sync: %d sent to Square%s, %d updated from Square, %d stock change%s.',
        ucfirst($source), $pushed, $failed ? " ($failed failed)" : '', $pull['changed'], $inv['changed'], $inv['changed'] === 1 ? '' : 's');
    if ($errors) { $note .= ' Error: ' . implode(' ', $errors); }
    sq_save_settings(['last_sync' => time(), 'last_sync_note' => $note]);
    if ($errors || $failed) { sq_log('error', $note); }
    elseif ($pushed || $pull['changed'] || $inv['changed']) { sq_log('info', $note); }
    sq_unlock($lock);
    return ['ok' => !$errors && !$failed, 'note' => $note];
}

/** The first product match has been done (until then nothing is imported automatically). */
function sq_linked(): bool
{
    return sq_settings()['linked_at'] > 0;
}
