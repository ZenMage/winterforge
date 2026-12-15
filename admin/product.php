<?php
require __DIR__ . '/_admin.php';
require_admin();

$slug  = (string) ($_GET['slug'] ?? '');
$idx   = null;
foreach ($PRODUCTS as $i => $p) {
    if ($slug !== '' && $p['slug'] === $slug) { $idx = $i; break; }
}
if ($slug !== '' && $idx === null) {
    flash('error', 'That product could not be found.');
    redirect('admin/products.php');
}
$isNew = $idx === null;
$item  = $isNew
    ? product_normalize(['square_sync' => sq_connected() && sq_linked(), 'sell_online' => true])
    : $PRODUCTS[$idx];
$oldStock = (int) $item['stock'];
$oldTrack = (bool) $item['track_stock'];

$errors = [];
if (is_post()) {
    require_csrf();
    $item['name']     = post_str('name', 80);
    $item['category'] = post_str('category', 40);
    $item['summary']  = post_str('summary', 400);
    $item['from']     = !empty($_POST['from']);
    $item['featured'] = !empty($_POST['featured']);
    $item['visible']  = !empty($_POST['visible']);
    $item['sell_online'] = !empty($_POST['sell_online']);
    $item['track_stock'] = !empty($_POST['track_stock']);
    $item['stock']       = max(0, (int) ($_POST['stock'] ?? 0));
    if (sq_connected()) { $item['square_sync'] = !empty($_POST['square_sync']); }
    $priceIn          = str_replace([',', '$', ' '], '', post_str('price', 20));

    if ($item['name'] === '')     { $errors[] = 'Please enter a name.'; }
    if ($item['category'] === '') { $errors[] = 'Please enter a category (for example Kitchen, Knives or Hearth).'; }
    if ($item['summary'] === '')  { $errors[] = 'Please add a short description.'; }
    if ($priceIn === '') {
        $item['price'] = null;
    } elseif (is_numeric($priceIn) && (float) $priceIn >= 0) {
        $item['price'] = round((float) $priceIn, 2);
    } else {
        $errors[] = 'Price should be a number like 45 or 45.50, or left blank for "Price on request".';
    }

    $oldImage = $item['image'];
    $newImage = null;
    if (!$errors && !empty($_FILES['photo'])) {
        $err = null;
        $newImage = save_uploaded_image($_FILES['photo'], 'products', 1200, $err);
        if ($err) { $errors[] = $err; }
    }

    if (!$errors) {
        if ($newImage) {
            $item['image'] = $newImage;
        } elseif (!empty($_POST['remove_photo'])) {
            $item['image'] = 'assets/img/placeholder.jpg';
        }

        // Lock so a webhook sync running at the same moment can't overwrite this edit.
        $lock = sq_lock(15);
        products_reload();
        if ($isNew) {
            $item['slug'] = product_unique_slug($item['name']);
            $PRODUCTS[] = $item;
            $i = count($PRODUCTS) - 1;
        } else {
            $i = product_index($item['slug']);
            if ($i === null) { $PRODUCTS[] = $item; $i = count($PRODUCTS) - 1; }
            else {
                // keep link fields the sync may have updated meanwhile
                foreach (['square_item_id', 'square_variation_id', 'square_version', 'square_image_id', 'square_image_src'] as $k) {
                    $item[$k] = $PRODUCTS[$i][$k];
                }
                $PRODUCTS[$i] = $item;
            }
        }
        $PRODUCTS[$i]['updated_at'] = time();

        $sqNote = '';
        if (sq_connected() && $item['square_sync']) {
            $stockChanged = $isNew || $item['stock'] !== $oldStock || $item['track_stock'] !== $oldTrack;
            $r = sq_push_product($i, $stockChanged);
            $sqNote = $r['ok'] ? ' Square is updated too.' : ' But Square could not be updated yet (' . $r['error'] . '). It will retry automatically.';
        }

        if (products_save()) {
            sq_unlock($lock);
            if ($item['image'] !== $oldImage && $oldImage !== $PRODUCTS[$i]['square_image_src']) { delete_upload($oldImage); }
            flash($sqNote && strpos($sqNote, 'could not') !== false ? 'error' : 'success', '"' . $item['name'] . '" was saved.' . $sqNote);
            redirect('admin/products.php');
        }
        sq_unlock($lock);
        if ($newImage) { delete_upload($newImage); }
        $errors[] = 'Could not save. Check that the data folder is writable.';
    } elseif ($newImage) {
        delete_upload($newImage);
    }
}

$categories = array_values(array_unique(array_filter(array_column($PRODUCTS, 'category'))));
$isPh = is_placeholder_image($item['image']);
$shopOn = sq_connected();

admin_header($isNew ? 'Add a product' : 'Edit: ' . $item['name'], 'products');
?>
<p><a href="<?= e(url('admin/products.php')) ?>">← All products</a></p>

<?php if ($errors): ?>
  <div class="a-alert a-alert-error" role="alert"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="a-card a-form a-grid2">
  <?= csrf_field() ?>
  <div>
    <label>Name<input type="text" name="name" value="<?= e($item['name']) ?>" required maxlength="80"></label>
    <label>Category
      <input type="text" name="category" value="<?= e($item['category']) ?>" required maxlength="40" list="cats">
      <datalist id="cats"><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
      <small>Pick an existing one or type a new one. Categories become the filter buttons on the Shop page.</small>
    </label>
    <label>Description<textarea name="summary" rows="4" maxlength="400" required><?= e($item['summary']) ?></textarea>
      <small>One or two sentences.</small></label>
    <div class="a-row">
      <label>Price (CAD)
        <input type="text" name="price" inputmode="decimal" value="<?= $item['price'] === null ? '' : e($item['price']) ?>" placeholder="Leave blank for “Price on request”">
      </label>
      <label class="a-check a-check-inline"><input type="checkbox" name="from" value="1"<?= !empty($item['from']) ? ' checked' : '' ?>> Show as “From $…”</label>
    </div>
    <fieldset class="a-sub">
      <legend>Stock &amp; online sales</legend>
      <label class="a-check"><input type="checkbox" name="track_stock" value="1" id="track"<?= $item['track_stock'] ? ' checked' : '' ?>> Track stock (uncheck for made-to-order pieces)</label>
      <label class="a-stock">In stock<input type="number" name="stock" min="0" step="1" value="<?= (int) $item['stock'] ?>" inputmode="numeric">
        <small><?= $shopOn && $item['square_item_id'] ? 'Same count as in Square. Sales anywhere reduce it automatically.' : 'How many you have ready to sell.' ?></small></label>
      <label class="a-check"><input type="checkbox" name="sell_online" value="1"<?= $item['sell_online'] ? ' checked' : '' ?>> Can be bought online (needs a price)</label>
      <?php if ($shopOn): ?>
        <label class="a-check"><input type="checkbox" name="square_sync" value="1"<?= $item['square_sync'] ? ' checked' : '' ?>> Keep in sync with Square</label>
        <?php if ($item['square_item_id']): ?>
          <p class="a-help">Linked to Square<?= $item['dirty'] ? ' — <strong class="a-warn">waiting to sync</strong>' : '' ?>. <a href="<?= e(sq_dashboard_item_url($item['square_item_id'])) ?>" target="_blank" rel="noopener">Open in Square ↗</a></p>
          <?php if ($item['sync_error']): ?><p class="a-help a-warn">Last error: <?= e($item['sync_error']) ?></p><?php endif; ?>
        <?php endif; ?>
      <?php endif; ?>
    </fieldset>
    <label class="a-check"><input type="checkbox" name="visible" value="1"<?= (!isset($item['visible']) || $item['visible']) ? ' checked' : '' ?>> Show on the site</label>
    <label class="a-check"><input type="checkbox" name="featured" value="1"<?= !empty($item['featured']) ? ' checked' : '' ?>> Feature on the home page</label>
  </div>

  <div>
    <p class="a-label">Photo</p>
    <img id="photo-preview" class="a-photo" src="<?= e(file_url($item['image'])) ?>" alt="">
    <label>Upload a new photo
      <input type="file" name="photo" accept="image/*" data-preview="photo-preview">
      <small>JPG, PNG or WebP, up to <?= e(upload_limit_text()) ?>. Landscape (4:3) works best. Photos are resized automatically.</small>
    </label>
    <?php if (!$isPh): ?>
      <label class="a-check"><input type="checkbox" name="remove_photo" value="1"> Remove photo (show “Photo coming soon”)</label>
    <?php endif; ?>
  </div>

  <div class="a-span2 a-actions">
    <button class="a-btn a-btn-primary" type="submit"><?= $isNew ? 'Add product' : 'Save changes' ?></button>
    <a class="a-btn" href="<?= e(url('admin/products.php')) ?>">Cancel</a>
  </div>
</form>
<?php admin_footer();
