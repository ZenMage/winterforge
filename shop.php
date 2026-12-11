<?php
require __DIR__ . '/includes/bootstrap.php';

$page_title = 'Shop Ironware';
$page_desc  = 'Hand-forged hooks, candle holders, fireplace tools, door and gate hardware and kitchen tools from Winterforge, an Ontario blacksmith. Made to order, shipped across Canada.';
$active     = 'shop';

$categories = array_values(array_unique(array_column($PRODUCTS, 'category')));

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero" style="--hero-bg:url('<?= e(img('workshop-table.jpg')) ?>')">
  <div class="container">
    <p class="eyebrow">Shop handcrafted ironware</p>
    <h1>The Ironware</h1>
    <p class="lead">Made to order in small batches. Every piece is forged by hand, so expect honest hammer marks and slight differences — that's the point.</p>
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
      <?php foreach ($PRODUCTS as $p): ?>
        <article class="product-card" data-category="<?= e(strtolower($p['category'])) ?>">
          <div class="product-media"><img src="<?= e(img($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="800" height="600"></div>
          <div class="product-body">
            <p class="product-cat"><?= e($p['category']) ?></p>
            <h2 class="h3"><?= e($p['name']) ?></h2>
            <p><?= e($p['summary']) ?></p>
            <div class="product-foot">
              <span class="product-price"><?= e(price_label($p)) ?></span>
              <a class="btn btn-sm btn-steel" href="<?= e(url('contact.php?item=' . urlencode($p['slug']))) ?>">Enquire</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="notice plaque mt-lg">
      <?= snowflake('flake') ?>
      <div>
        <h2 class="h3">Ordering</h2>
        <p>To order, send an enquiry with the piece, size and finish you'd like, and I'll confirm the price and timing. <?= e(cfg('tax_note')) ?> <?= e(cfg('shipping_note')) ?></p>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
