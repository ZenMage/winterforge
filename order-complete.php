<?php
/**
 * Square sends the buyer here after checkout.
 */
require __DIR__ . '/includes/bootstrap.php';

$orderId = (string) ($_SESSION['pending_order'] ?? '');
$order   = $orderId !== '' && sq_connected() ? shop_order_paid($orderId) : null;
if ($order) {
    cart_clear();
    unset($_SESSION['pending_order']);
}

$page_title = 'Thank You';
$page_desc  = 'Thank you for your order.';
$active     = 'shop';
require __DIR__ . '/includes/header.php';
?>

<section class="section notfound">
  <div class="container center">
    <?= snowflake('flake flake-lg') ?>
    <?php if ($order): ?>
      <p class="eyebrow">Order received</p>
      <h1 class="display">Thank you!</h1>
      <p class="lead">Your payment went through and Square has emailed you a receipt. We'll be in touch shortly with a shipping quote for your address.</p>
      <div class="plaque order-box">
        <ul>
          <?php foreach ($order['line_items'] ?? [] as $li): ?>
            <li><span><?= e($li['quantity'] ?? 1) ?> × <?= e($li['name'] ?? 'Item') ?></span><span><?= e(money(($li['total_money']['amount'] ?? 0) / 100)) ?></span></li>
          <?php endforeach; ?>
          <li class="order-total"><span>Paid (incl. tax)</span><span><?= e(money(($order['total_money']['amount'] ?? 0) / 100)) ?></span></li>
        </ul>
      </div>
    <?php else: ?>
      <p class="eyebrow">Thank you</p>
      <h1 class="display">Almost there</h1>
      <p class="lead">If you completed payment, Square will email you a receipt and we'll be in touch with a shipping quote. If you didn't finish checking out, your cart is still waiting.</p>
    <?php endif; ?>
    <div class="btn-row center-row">
      <?php if (!$order && cart_count()): ?><a class="btn btn-ember" href="<?= e(url('cart.php')) ?>">Back to Cart</a><?php endif; ?>
      <a class="btn btn-steel" href="<?= e(url('shop.php')) ?>">Keep Browsing</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
