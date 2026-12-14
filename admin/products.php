<?php
require __DIR__ . '/_admin.php';
require_admin();

if (is_post()) {
    require_csrf();
    $slug   = (string) ($_POST['slug'] ?? '');
    $action = (string) ($_POST['action'] ?? '');
    $idx    = null;
    foreach ($PRODUCTS as $i => $p) {
        if ($p['slug'] === $slug) { $idx = $i; break; }
    }
    if ($idx === null) {
        flash('error', 'That product no longer exists.');
        redirect('admin/products.php');
    }
    $name = $PRODUCTS[$idx]['name'];

    switch ($action) {
        case 'up':
        case 'down':
            $swap = $action === 'up' ? $idx - 1 : $idx + 1;
            if (isset($PRODUCTS[$swap])) {
                [$PRODUCTS[$idx], $PRODUCTS[$swap]] = [$PRODUCTS[$swap], $PRODUCTS[$idx]];
            }
            break;
        case 'toggle':
            $PRODUCTS[$idx]['visible'] = isset($PRODUCTS[$idx]['visible']) ? !$PRODUCTS[$idx]['visible'] : false;
            flash('success', '"' . $name . '" is now ' . ($PRODUCTS[$idx]['visible'] ? 'shown on' : 'hidden from') . ' the site.');
            break;
        case 'delete':
            delete_upload($PRODUCTS[$idx]['image'] ?? null);
            array_splice($PRODUCTS, $idx, 1);
            flash('success', '"' . $name . '" was deleted.');
            break;
    }
    if (!data_save('products', array_values($PRODUCTS))) {
        flash('error', 'Could not save. Check that the data folder is writable.');
    }
    redirect('admin/products.php');
}

admin_header('Products', 'products');
$last = count($PRODUCTS) - 1;
?>
<p class="a-actions">
  <a class="a-btn a-btn-primary" href="<?= e(url('admin/product.php')) ?>">+ Add a product</a>
  <a class="a-btn" href="<?= e(url('shop.php')) ?>" target="_blank" rel="noopener">View shop ↗</a>
</p>
<p class="a-help">Use the arrows to change the order on the Shop page. Products marked <span class="a-badge a-badge-star">Home</span> appear on the home page (the first three).</p>

<ul class="a-plist">
  <?php foreach ($PRODUCTS as $i => $p):
      $vis = !isset($p['visible']) || $p['visible'];
      $ph  = empty($p['image']) || basename($p['image']) === 'placeholder.jpg'; ?>
    <li class="a-pitem<?= $vis ? '' : ' is-hidden' ?>">
      <img src="<?= e(file_url($p['image'] ?? '')) ?>" alt="" width="96" height="72" loading="lazy">
      <div class="a-pinfo">
        <a class="a-pname" href="<?= e(url('admin/product.php?slug=' . urlencode($p['slug']))) ?>"><?= e($p['name']) ?></a>
        <span class="a-pmeta">
          <?= e($p['category']) ?> · <?= e(price_label($p)) ?>
          <?php if (!empty($p['featured'])): ?><span class="a-badge a-badge-star">Home</span><?php endif; ?>
          <?php if (!$vis): ?><span class="a-badge">Hidden</span><?php endif; ?>
          <?php if ($ph): ?><span class="a-badge a-badge-warn">No photo</span><?php endif; ?>
        </span>
      </div>
      <div class="a-pbtns">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
          <button class="a-icon" name="action" value="up" title="Move up" aria-label="Move <?= e($p['name']) ?> up"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
          <button class="a-icon" name="action" value="down" title="Move down" aria-label="Move <?= e($p['name']) ?> down"<?= $i === $last ? ' disabled' : '' ?>>↓</button>
          <button class="a-btn a-btn-sm" name="action" value="toggle"><?= $vis ? 'Hide' : 'Show' ?></button>
          <a class="a-btn a-btn-sm" href="<?= e(url('admin/product.php?slug=' . urlencode($p['slug']))) ?>">Edit</a>
          <button class="a-btn a-btn-sm a-btn-danger" name="action" value="delete" data-confirm="Delete &quot;<?= e($p['name']) ?>&quot;? This can't be undone.">Delete</button>
        </form>
      </div>
    </li>
  <?php endforeach; ?>
</ul>
<?php admin_footer();
