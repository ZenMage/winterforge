<?php
/**
 * Online shop: cart, live stock checks, Square checkout and order notifications.
 */
if (!defined('WF_APP')) { http_response_code(403); exit; }

const CART_MAX_QTY = 20;

/** Can this product be bought online right now? */
function product_buyable(array $p): bool
{
    return shop_open()
        && (!isset($p['visible']) || $p['visible'])
        && !empty($p['sell_online'])
        && $p['price'] !== null && (float) $p['price'] > 0
        && $p['square_variation_id'] !== ''
        && (!$p['track_stock'] || (int) $p['stock'] > 0);
}

/** Sold out (tracked stock at zero) but otherwise sellable online. */
function product_sold_out(array $p): bool
{
    return shop_open() && !empty($p['sell_online']) && $p['track_stock'] && (int) $p['stock'] <= 0 && $p['price'] !== null;
}

/** Most a customer can add of this product. */
function product_max_qty(array $p): int
{
    return $p['track_stock'] ? max(0, min(CART_MAX_QTY, (int) $p['stock'])) : CART_MAX_QTY;
}

function money(float $amount): string
{
    return '$' . number_format($amount, 2);
}

/* ---------------------------------------------------------------------------
 * Cart (stored in the visitor's session: slug => qty)
 * ------------------------------------------------------------------------- */

function cart_raw(): array
{
    return isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

function cart_set(string $slug, int $qty): void
{
    $cart = cart_raw();
    if ($qty <= 0) { unset($cart[$slug]); } else { $cart[$slug] = $qty; }
    $_SESSION['cart'] = $cart;
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

function cart_count(): int
{
    return array_sum(array_map('intval', cart_raw()));
}

/**
 * Resolve the cart against current products. Removes anything no longer for sale and
 * trims quantities to stock. Returns ['lines' => [...], 'total' => float, 'notes' => [...]].
 */
function cart_lines(): array
{
    global $PRODUCTS;
    $lines = [];
    $notes = [];
    $total = 0.0;
    foreach (cart_raw() as $slug => $qty) {
        $i = product_index((string) $slug);
        $p = $i === null ? null : $PRODUCTS[$i];
        if (!$p || !product_buyable($p)) {
            cart_set((string) $slug, 0);
            $notes[] = ($p ? '"' . $p['name'] . '"' : 'An item') . ' is no longer available and was removed from your cart.';
            continue;
        }
        $max = product_max_qty($p);
        if ($qty > $max) {
            $qty = $max;
            cart_set($p['slug'], $qty);
            $notes[] = 'Only ' . $max . ' of "' . $p['name'] . '" ' . ($max === 1 ? 'is' : 'are') . ' available, so your cart was updated.';
        }
        $sub = round((float) $p['price'] * $qty, 2);
        $total += $sub;
        $lines[] = ['product' => $p, 'qty' => (int) $qty, 'max' => $max, 'subtotal' => $sub];
    }
    return ['lines' => $lines, 'total' => round($total, 2), 'notes' => $notes];
}

/* ---------------------------------------------------------------------------
 * Checkout
 * ------------------------------------------------------------------------- */

/**
 * Check live stock in Square, then create a Square checkout link.
 * Returns ['url' => string] or ['error' => string, 'notes' => [...]].
 */
function shop_create_checkout(): array
{
    global $PRODUCTS;
    $cart = cart_lines();
    if (!$cart['lines']) {
        return ['error' => 'Your cart is empty.', 'notes' => $cart['notes']];
    }

    // Square's API checkout links don't re-check stock, so check it right now.
    $tracked = [];
    foreach ($cart['lines'] as $l) {
        if ($l['product']['track_stock']) { $tracked[] = $l['product']['square_variation_id']; }
    }
    if ($tracked) {
        $counts = sq_fetch_counts($tracked);
        if (isset($counts['error'])) {
            sq_log('error', 'Checkout stock check failed: ' . $counts['error']);
            return ['error' => 'Checkout is temporarily unavailable. Please try again in a few minutes.', 'notes' => []];
        }
        $short = [];
        $lock = sq_lock(5);
        products_reload();
        foreach ($cart['lines'] as $l) {
            $v = $l['product']['square_variation_id'];
            if (!isset($counts[$v])) { continue; }
            $i = product_index($l['product']['slug']);
            if ($i !== null && !$PRODUCTS[$i]['dirty']) { $PRODUCTS[$i]['stock'] = $counts[$v]; }
            if ($counts[$v] < $l['qty']) {
                $short[] = $counts[$v] > 0
                    ? 'Only ' . $counts[$v] . ' of "' . $l['product']['name'] . '" left, so your cart was updated.'
                    : '"' . $l['product']['name'] . '" just sold out and was removed from your cart.';
                cart_set($l['product']['slug'], min($l['qty'], $counts[$v]));
            }
        }
        products_save();
        sq_unlock($lock);
        if ($short) {
            return ['error' => 'Some items changed since you added them. Please check your cart.', 'notes' => $short];
        }
    }

    $s = sq_settings();
    $lineItems = [];
    foreach ($cart['lines'] as $l) {
        $lineItems[] = ['catalog_object_id' => $l['product']['square_variation_id'], 'quantity' => (string) $l['qty']];
    }
    $order = [
        'location_id'  => $s['location_id'],
        'reference_id' => 'web-' . date('ymd-His'),
        'line_items'   => $lineItems,
    ];
    if ($s['tax_id']) {
        $order['taxes'] = [['uid' => 'sales-tax', 'catalog_object_id' => $s['tax_id'], 'scope' => 'ORDER']];
    } else {
        $order['pricing_options'] = ['auto_apply_taxes' => true];
    }

    $site = rtrim(cfg('site_url'), '/');
    $body = [
        'idempotency_key' => bin2hex(random_bytes(16)),
        'order'           => $order,
        'checkout_options' => [
            'redirect_url'             => $site . url('order-complete.php'),
            'ask_for_shipping_address' => true,
            'allow_tipping'            => false,
            'merchant_support_email'   => cfg('public_email') ?: cfg('contact_to'),
        ],
        'payment_note' => 'Winterforge web order. Shipping will be quoted separately.',
    ];
    $r = sq_request('POST', '/v2/online-checkout/payment-links', $body);
    if (!$r['ok']) {
        sq_log('error', 'Could not create a checkout link: ' . $r['error']);
        return ['error' => 'Checkout is temporarily unavailable. Please try again in a few minutes, or contact us to order.', 'notes' => []];
    }
    $link    = $r['data']['payment_link'] ?? [];
    $orderId = $link['order_id'] ?? '';
    if (!$orderId || empty($link['url'])) {
        return ['error' => 'Checkout is temporarily unavailable. Please try again.', 'notes' => []];
    }

    // Remember the order so we can notify the owner once it's paid.
    $orders = data_load('orders') ?: [];
    $orders[$orderId] = [
        'created' => time(),
        'lines'   => array_map(function ($l) {
            return ['name' => $l['product']['name'], 'qty' => $l['qty'], 'price' => $l['product']['price']];
        }, $cart['lines']),
        'status'  => 'pending',
    ];
    // keep the file small: drop unpaid orders older than 30 days
    foreach ($orders as $id => $o) {
        if (($o['status'] ?? '') === 'pending' && ($o['created'] ?? 0) < time() - 30 * 86400) { unset($orders[$id]); }
    }
    data_save('orders', $orders);
    $_SESSION['pending_order'] = $orderId;
    return ['url' => $link['url']];
}

/**
 * When a web order is paid: email the owner (items, buyer, shipping address to quote) once,
 * and refresh stock for what was bought. Safe to call more than once.
 * Returns the Square order array when paid, else null.
 */
function shop_order_paid(string $orderId): ?array
{
    $orders = data_load('orders') ?: [];
    if ($orderId === '' || !isset($orders[$orderId])) { return null; }   // not one of ours

    $r = sq_request('GET', '/v2/orders/' . rawurlencode($orderId));
    if (!$r['ok']) { return null; }
    $order = $r['data']['order'] ?? [];
    $paid  = in_array($order['state'] ?? '', ['OPEN', 'COMPLETED'], true) && !empty($order['tenders']);
    if (!$paid) { return null; }

    if (($orders[$orderId]['status'] ?? '') !== 'notified') {
        // Buyer details
        $recipient = $order['fulfillments'][0]['shipment_details']['recipient'] ?? [];
        $email = $recipient['email_address'] ?? '';
        $paymentId = $order['tenders'][0]['payment_id'] ?? ($order['tenders'][0]['id'] ?? '');
        if ($paymentId) {
            $pr = sq_request('GET', '/v2/payments/' . rawurlencode($paymentId));
            if ($pr['ok']) { $email = $pr['data']['payment']['buyer_email_address'] ?? $email; }
        }
        $a = $recipient['address'] ?? [];
        $addr = implode("\n", array_filter([
            $recipient['display_name'] ?? '',
            $a['address_line_1'] ?? '', $a['address_line_2'] ?? '',
            trim(($a['locality'] ?? '') . ', ' . ($a['administrative_district_level_1'] ?? '') . ' ' . ($a['postal_code'] ?? ''), ' ,'),
            $a['country'] ?? '',
        ]));

        $lines = [];
        foreach ($order['line_items'] ?? [] as $li) {
            $lines[] = sprintf('  %s x %s  %s', $li['quantity'] ?? '1', $li['name'] ?? 'Item',
                money(($li['total_money']['amount'] ?? 0) / 100));
        }
        $tax   = ($order['total_tax_money']['amount'] ?? 0) / 100;
        $total = ($order['total_money']['amount'] ?? 0) / 100;
        $body = implode("\r\n", array_merge([
            'New online order on the ' . cfg('business_name') . ' website — paid through Square.',
            '',
            'ACTION NEEDED: quote shipping to the customer.',
            '',
            'Items:',
        ], $lines, [
            '',
            'Tax:   ' . money($tax),
            'Total: ' . money($total) . ' (shipping not included)',
            '',
            'Customer:',
            '  ' . ($recipient['display_name'] ?? '—'),
            '  Email: ' . ($email ?: '—'),
            '  Phone: ' . ($recipient['phone_number'] ?? '—'),
            '',
            'Ship to:',
            '  ' . str_replace("\n", "\r\n  ", $addr ?: '—'),
            '',
            'Square order: ' . $orderId,
            'See it in Square Dashboard → Orders.',
        ]));

        $from = cfg('mail_from');
        $headers = [
            'From: ' . cfg('business_name') . ' Website <' . $from . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
        ];
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . str_replace(["\r", "\n"], '', $recipient['display_name'] ?? '') . ' <' . $email . '>';
        }
        $subject = 'New web order — ' . money($total) . ' — quote shipping';
        @mail(cfg('contact_to'), '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers), '-f' . $from);

        $orders = data_load('orders') ?: [];
        $orders[$orderId]['status']  = 'notified';
        $orders[$orderId]['paid_at'] = time();
        $orders[$orderId]['total']   = $total;
        $orders[$orderId]['email']   = $email;
        data_save('orders', $orders);
        sq_log('info', 'Web order paid: ' . money($total) . ' (' . $orderId . '). Owner notified to quote shipping.');

        // Square reduces stock for catalog items when paid; bring the new counts down now.
        $lock = sq_lock(5);
        products_reload();
        sq_pull_inventory();
        products_save();
        sq_unlock($lock);
    }
    return $order;
}
