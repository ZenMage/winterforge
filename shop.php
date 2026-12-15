<?php
require __DIR__ . '/includes/bootstrap.php';

$page_title = 'Shop Ironware';
$page_desc  = 'Hand-forged cheese cutters, knives, fire pokers, tools, hooks, fireplace sets and hardware from Winterforge, an Ontario blacksmith. Made to order, shipped across Canada.';
$active     = 'shop';

$products   = products_visible();
$categories = array_values(array_unique(array_column($products, 'category')));

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero" style="--hero-bg:url('<?= e(site_img('workshop')) ?>')">
  <div class="container">
    <p class="eyebrow">Shop handcrafted ironware</p>
    <h1>The Ironware</h1>
    <div class="lead"><?= txt_paras('shop_intro') ?></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="filter-bar" role="group" aria-label="Filter by category" hidden>
      <button type="button" class="chip is-active" data-filter="all" aria-pressed="true">All</button>
      <?php foreach ($categories as $cat): ?>
        <button type="button" class="chip" data-filter="<?= e(strtolower($cat)) ?>" aria-pressed="false"><?= e($cat) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="product-grid" id="product-grid">
      <?php $card_heading = 'h2'; foreach ($products as $p) { include __DIR__ . '/includes/product-card.php'; } ?>
    </div>

    <div class="notice plaque mt-lg">
      <?= snowflake('flake') ?>
      <div>
        <h2 class="h3">Ordering</h2>
        <?php if (shop_open()): ?>
          <p>Pieces with an <strong>Add to cart</strong> button can be bought right here: you pay on Square's secure checkout, and we email you a shipping quote for your address afterwards. Everything else is made to order — send an enquiry and I'll confirm the price and timing.</p>
        <?php else: ?>
          <?= txt_paras('shop_ordering') ?>
        <?php endif; ?>
        <p><?= e(cfg('tax_note')) ?> <?= e(cfg('shipping_note')) ?></p>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
