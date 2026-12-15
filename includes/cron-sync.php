<?php
/**
 * Scheduled Square sync — a safety net in case a webhook is missed.
 *
 * cPanel → Cron Jobs → add (every 15 minutes):
 *   php -q /home/YOUR_CPANEL_USER/public_html/includes/cron-sync.php
 *
 * Command line only; the web server refuses this folder.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/index.php';

require __DIR__ . '/bootstrap.php';

if (!sq_connected()) {
    exit(0);
}
$r = sq_sync_all('scheduled');

// Catch any paid web orders whose webhook was missed.
$orders = data_load('orders') ?: [];
foreach ($orders as $id => $o) {
    if (($o['status'] ?? '') === 'pending' && ($o['created'] ?? 0) > time() - 3 * 86400) {
        shop_order_paid((string) $id);
    }
}

echo $r['note'], PHP_EOL;
exit($r['ok'] ? 0 : 1);
