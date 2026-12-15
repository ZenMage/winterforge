<?php
/**
 * Hands the cart to Square's hosted checkout.
 */
require __DIR__ . '/includes/bootstrap.php';

if (!shop_open() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !csrf_check($_POST['csrf'] ?? null)) {
    header('Location: ' . url('cart.php'), true, 303);
    exit;
}

$r = shop_create_checkout();
if (!empty($r['url'])) {
    header('Location: ' . $r['url'], true, 303);
    exit;
}
$_SESSION['cart_notes'] = array_merge($r['notes'] ?? [], [$r['error'] ?? 'Checkout is unavailable right now.']);
header('Location: ' . url('cart.php'), true, 303);
exit;
