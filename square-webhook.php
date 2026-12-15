<?php
/**
 * Square webhook receiver.
 *
 * Register this URL in the Square Developer Console → your app → Webhooks → Subscriptions,
 * with the events: catalog.version.updated, inventory.count.updated, payment.updated.
 * Paste the subscription's Signature Key into Admin → Square.
 */
require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo '{"error":"POST only"}';
    exit;
}

$s    = sq_settings();
$body = (string) file_get_contents('php://input');
$sig  = (string) ($_SERVER['HTTP_X_SQUARE_HMACSHA256_SIGNATURE'] ?? '');

// The signature covers the exact URL registered in Square + the raw body.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$candidates = array_unique(array_filter([
    $s['webhook_url'] ?? '',
    $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . strtok($_SERVER['REQUEST_URI'] ?? '', '#'),
]));
$valid = false;
if ($s['webhook_key'] !== '' && $sig !== '') {
    foreach ($candidates as $u) {
        if (hash_equals(base64_encode(hash_hmac('sha256', $u . $body, $s['webhook_key'], true)), $sig)) {
            $valid = true;
            break;
        }
    }
}
if (!$valid) {
    http_response_code(403);
    echo '{"error":"invalid signature"}';
    exit;
}

$event = json_decode($body, true) ?: [];
$type  = (string) ($event['type'] ?? '');

// Ignore duplicates (Square retries until it gets a 200).
$seen = data_load('webhook-seen') ?: [];
$eid  = (string) ($event['event_id'] ?? '');
if ($eid !== '' && isset($seen[$eid])) {
    echo '{"ok":true,"duplicate":true}';
    exit;
}

// Reply to Square quickly, then do the work.
http_response_code(200);
echo '{"ok":true}';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
} elseif (function_exists('litespeed_finish_request')) {
    litespeed_finish_request();
}
ignore_user_abort(true);
@set_time_limit(120);

if (!sq_connected()) { exit; }

switch ($type) {
    case 'catalog.version.updated':
        if (sq_linked()) { sq_sync_all('webhook'); }
        break;

    case 'inventory.count.updated':
        $lock = sq_lock();
        if ($lock) {
            products_reload();
            if (sq_apply_counts($event['data']['object']['inventory_counts'] ?? []) > 0) { products_save(); }
            sq_unlock($lock);
        }
        break;

    case 'payment.updated':
    case 'payment.created':
        $pay = $event['data']['object']['payment'] ?? [];
        if (($pay['status'] ?? '') === 'COMPLETED' && !empty($pay['order_id'])) {
            shop_order_paid((string) $pay['order_id']);
        }
        break;
}

if ($eid !== '') {
    $seen = data_load('webhook-seen') ?: [];
    $seen[$eid] = time();
    $seen = array_filter($seen, function ($t) { return $t > time() - 3 * 86400; });
    data_save('webhook-seen', $seen);
}
