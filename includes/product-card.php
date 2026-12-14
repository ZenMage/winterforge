<?php
/**
 * One product card. Expects $p (product array) and optional $card_heading ('h2'|'h3')
 * and $card_enquire (bool).
 */
if (!defined('WF_APP')) { http_response_code(403); exit; }

$card_heading = $card_heading ?? 'h3';
$card_enquire = $card_enquire ?? true;
$is_placeholder = basename($p['image'] ?? '') === 'placeholder.jpg' || empty($p['image']);
?>
<article class="product-card" data-category="<?= e(strtolower($p['category'])) ?>">
  <div class="product-media">
    <img src="<?= e(file_url($p['image'] ?? '')) ?>" alt="<?= $is_placeholder ? '' : e($p['name']) ?>" loading="lazy" width="800" height="600">
    <?php if ($is_placeholder): ?><span class="photo-soon">Photo coming soon</span><?php endif; ?>
  </div>
  <div class="product-body">
    <p class="product-cat"><?= e($p['category']) ?></p>
    <<?= $card_heading ?> class="h3"><?= e($p['name']) ?></<?= $card_heading ?>>
    <p><?= e($p['summary']) ?></p>
    <div class="product-foot">
      <span class="product-price"><?= e(price_label($p)) ?></span>
      <?php if ($card_enquire): ?>
        <a class="btn btn-sm btn-steel" href="<?= e(url('contact.php?item=' . urlencode($p['slug']))) ?>" aria-label="Enquire about <?= e($p['name']) ?>">Enquire</a>
      <?php endif; ?>
    </div>
  </div>
</article>
