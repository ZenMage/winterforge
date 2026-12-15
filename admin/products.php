<?php
require __DIR__ . '/_admin.php';
require_admin();

if (is_post()) {
    require_csrf();
    $slug   = (string) ($_POST['slug'] ?? '');
    $action = (string) ($_POST['action'] ?? '');
    $lock   = sq_lock(15);
    products_reload();
    $idx    = product_index($slug);
    if ($idx === null) {
        sq_unlock($lock);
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
            $sqDel = '';
            if ($PRODUCTS[$idx]['square_item_id'] !== '' && !empty($_POST['also_square'])) {
                $r = sq_delete_item($PRODUCTS[$idx]['square_item_id']);
                $sqDel = $r['ok'] ? ' It was also deleted from Square.' : ' Square could not delete it: ' . $r['error'];
            }
            delete_upload($PRODUCTS[$idx]['image'] ?? null);
            array_splice($PRODUCTS, $idx, 1);
            flash('success', '"' . $name . '" was deleted from the website.' . $sqDel);
            break;
    }
    if (!products_save()) {
        flash('error', 'Could not save. Check that the data folder is writable.');
    }
    sq_unlock($lock);
    redirect('admin/products.php');
}

admin_header('Products', 'products');
$last = count($PRODUCTS) - 1;
?>
<p class="a-actions">
  <a class="a-btn a-btn-primary" href="<?= e(url('admin/product.php')) ?>">+ Add a product</a>
  <a class="a-btn" href="<?= e(url('shop.php')) ?>" target="_blank" rel="noopener">View shop ↗</a>
  <?php if (sq_connected() && sq_linked()): ?>
    <form method="post" action="<?= e(url('admin/square.php')) ?>" class="a-inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="sync"><button class="a-btn" type="submit">Sync with Square</button></form>
  <?php endif; ?>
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
          <?php if ($p['track_stock']): ?><span class="a-badge<?= (int) $p['stock'] <= 0 ? ' a-badge-warn' : '' ?>"><?= (int) $p['stock'] ?> in stock</span><?php endif; ?>
          <?php if (sq_connected()): ?>
            <?php if ($p['dirty']): ?><span class="a-badge a-badge-warn" title="<?= e($p['sync_error']) ?>">Sync pending</span>
            <?php elseif ($p['square_item_id']): ?><span class="a-badge a-badge-ok">Square</span>
            <?php else: ?><span class="a-badge">Website only</span><?php endif; ?>
          <?php endif; ?>
          <?php if (shop_open() && product_buyable($p)): ?><span class="a-badge a-badge-star">Sold online</span><?php endif; ?>
        </span>
      </div>
      <div class="a-pbtns">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="slug" value="<?= e($p['slug']) ?>">
          <button class="a-icon" name="action" value="up" title="Move up" aria-label="Move <?= e($p['name']) ?> up"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
          <button class="a-icon" name="action" value="down" title="Move down" aria-label="Move <?= e($p['name']) ?> down"<?= $i === $last ? ' disabled' : '' ?>>↓</button>
          <button class="a-btn a-btn-sm" name="action" value="toggle"><?= $vis ? 'Hide' : 'Show' ?></button>
          <a class="a-btn a-btn-sm" href="<?= e(url('admin/product.php?slug=' . urlencode($p['slug']))) ?>">Edit</a>
          <?php if ($p['square_item_id'] !== '' && sq_connected()): ?><input type="hidden" name="also_square" value="1"><?php endif; ?>
          <button class="a-btn a-btn-sm a-btn-danger" name="action" value="delete" data-confirm="Delete &quot;<?= e($p['name']) ?>&quot;?<?= $p['square_item_id'] !== '' && sq_connected() ? ' It will also be deleted from Square (including your point-of-sale).' : '' ?> This can't be undone.">Delete</button>
        </form>
      </div>
    </li>
  <?php endforeach; ?>
</ul>
<?php admin_footer();
