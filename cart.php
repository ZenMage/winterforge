<?php
require __DIR__ . '/includes/bootstrap.php';

if (!shop_open()) {
    header('Location: ' . url('shop.php'), true, 303);
    exit;
}

/* ---- Actions (POST, then redirect back) ---- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $_SESSION['cart_notes'] = ['Your session expired. Please try again.'];
        header('Location: ' . url('cart.php'), true, 303);
        exit;
    }
    $action = (string) ($_POST['action'] ?? '');
    $slug   = (string) ($_POST['slug'] ?? '');
    $i      = product_index($slug);
    $p      = $i === null ? null : $PRODUCTS[$i];
    $back   = 'cart.php';

    if ($action === 'add' && $p && product_buyable($p)) {
        $want = cart_raw()[$slug] ?? 0;
        $add  = max(1, (int) ($_POST['qty'] ?? 1));
        $max  = product_max_qty($p);
        cart_set($slug, min($max, $want + $add));
        $_SESSION['cart_added'] = $p['name'];
        if ($want + $add > $max) {
            $_SESSION['cart_notes'] = ['Only ' . $max . ' of "' . $p['name'] . '" ' . ($max === 1 ? 'is' : 'are') . ' available.'];
        }
    } elseif ($action === 'add' && $p) {
        $_SESSION['cart_notes'] = ['Sorry, "' . $p['name'] . '" isn\'t available to buy online right now.'];
    } elseif ($action === 'update') {
        foreach ((array) ($_POST['qty'] ?? []) as $s => $q) {
            $j = product_index((string) $s);
            if ($j !== null) { cart_set((string) $s, min(product_max_qty($PRODUCTS[$j]), max(0, (int) $q))); }
        }
    } elseif ($action === 'remove') {
        cart_set($slug, 0);
    }
    header('Location: ' . url($back), true, 303);
    exit;
}

$cart  = cart_lines();
$notes = array_merge($_SESSION['cart_notes'] ?? [], $cart['notes']);
$added = $_SESSION['cart_added'] ?? '';
unset($_SESSION['cart_notes'], $_SESSION['cart_added']);

$page_title = 'Your Cart';
$page_desc  = 'Your Winterforge cart.';
$active     = 'shop';
$body_class = 'page-cart';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero-sm" style="--hero-bg:url('<?= e(site_img('workshop')) ?>')">
  <div class="container">
    <p class="eyebrow">Shop handcrafted ironware</p>
    <h1>Your Cart</h1>
  </div>
</section>

<section class="section">
  <div class="container cart-wrap">
    <?php if ($added): ?>
      <div class="alert alert-success" role="status"><?= snowflake('flake') ?><div><strong><?= e($added) ?></strong> was added to your cart.</div></div>
    <?php endif; ?>
    <?php foreach ($notes as $n): ?>
      <div class="alert alert-error" role="alert"><?= e($n) ?></div>
    <?php endforeach; ?>

    <?php if (!$cart['lines']): ?>
      <div class="plaque notice">
        <?= snowflake('flake') ?>
        <div>
          <h2 class="h3">Your cart is empty</h2>
          <p>Have a look through the ironware. Pieces you can buy online have an <strong>Add to cart</strong> button.</p>
          <p class="mt-sm"><a class="btn btn-ember" href="<?= e(url('shop.php')) ?>">Browse the Ironware</a></p>
        </div>
      </div>
    <?php else: ?>
      <form method="post" class="cart-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <table class="cart-table">
          <thead><tr><th scope="col">Item</th><th scope="col">Price</th><th scope="col">Qty</th><th scope="col" class="num">Total</th><th scope="col"><span class="sr-only">Remove</span></th></tr></thead>
          <tbody>
          <?php foreach ($cart['lines'] as $l): $p = $l['product']; ?>
            <tr>
              <td class="cart-item">
                <img src="<?= e(file_url($p['image'])) ?>" alt="" width="96" height="72">
                <div><strong><?= e($p['name']) ?></strong>
                  <?php if ($p['track_stock']): ?><span class="muted small"><?= (int) $p['stock'] ?> in stock</span><?php else: ?><span class="muted small">Made to order</span><?php endif; ?>
                </div>
              </td>
              <td data-label="Price"><?= e(money((float) $p['price'])) ?></td>
              <td data-label="Qty"><label class="sr-only" for="q-<?= e($p['slug']) ?>">Quantity of <?= e($p['name']) ?></label>
                <input class="qty" id="q-<?= e($p['slug']) ?>" type="number" name="qty[<?= e($p['slug']) ?>]" value="<?= (int) $l['qty'] ?>" min="0" max="<?= (int) $l['max'] ?>" inputmode="numeric"></td>
              <td class="num" data-label="Total"><?= e(money($l['subtotal'])) ?></td>
              <td><button class="link-btn" type="submit" form="rm-<?= e($p['slug']) ?>" aria-label="Remove <?= e($p['name']) ?>">Remove</button></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <div class="cart-actions">
          <button class="btn btn-steel btn-sm" type="submit">Update quantities</button>
          <a href="<?= e(url('shop.php')) ?>">← Keep shopping</a>
        </div>
      </form>
      <?php foreach ($cart['lines'] as $l): ?>
        <form id="rm-<?= e($l['product']['slug']) ?>" method="post" hidden>
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="slug" value="<?= e($l['product']['slug']) ?>">
        </form>
      <?php endforeach; ?>

      <aside class="plaque cart-summary">
        <h2 class="h3">Order summary</h2>
        <dl>
          <div><dt>Subtotal</dt><dd><?= e(money($cart['total'])) ?></dd></div>
          <div><dt>Tax</dt><dd>Added at checkout</dd></div>
          <div><dt>Shipping</dt><dd>Quoted after your order</dd></div>
        </dl>
        <p class="small muted">You'll pay for the items now on Square's secure checkout. Once your order is in, we'll email you a shipping quote for your address. Prices in Canadian dollars.</p>
        <form method="post" action="<?= e(url('checkout.php')) ?>">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-ember btn-block" type="submit">Checkout securely with Square</button>
        </form>
      </aside>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
