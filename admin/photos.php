<?php
require __DIR__ . '/_admin.php';
require_admin();

if (is_post()) {
    require_csrf();
    $slot = (string) ($_POST['slot'] ?? '');
    if (!isset($IMAGE_SLOTS[$slot])) {
        redirect('admin/photos.php');
    }
    $overrides = data_load('images') ?: [];
    $label = $IMAGE_SLOTS[$slot]['label'];

    if (($_POST['action'] ?? '') === 'restore') {
        delete_upload($overrides[$slot] ?? null);
        unset($overrides[$slot]);
        data_save('images', $overrides)
            ? flash('success', $label . ' is back to the original photo.')
            : flash('error', 'Could not save.');
        redirect('admin/photos.php#s-' . $slot);
    }

    $err = null;
    $new = save_uploaded_image($_FILES['photo'] ?? [], 'site', (int) $IMAGE_SLOTS[$slot]['max'], $err);
    if ($err) {
        flash('error', $err);
    } elseif (!$new) {
        flash('error', 'Choose a photo first.');
    } else {
        $old = $overrides[$slot] ?? null;
        $overrides[$slot] = $new;
        if (data_save('images', $overrides)) {
            delete_upload($old);
            flash('success', $label . ' was updated.');
        } else {
            delete_upload($new);
            flash('error', 'Could not save. Check that the data folder is writable.');
        }
    }
    redirect('admin/photos.php#s-' . $slot);
}

admin_header('Site Photos', 'photos');
?>
<p class="a-help">These are the big photos used around the site. Product photos are changed under <a href="<?= e(url('admin/products.php')) ?>">Products</a>. Uploads up to <?= e(upload_limit_text()) ?>; they're resized automatically.</p>

<div class="a-photo-grid">
  <?php foreach ($IMAGE_SLOTS as $slot => $s):
      $custom = !empty($IMAGE_OVERRIDES[$slot]); ?>
    <form method="post" enctype="multipart/form-data" class="a-card a-form" id="s-<?= e($slot) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="slot" value="<?= e($slot) ?>">
      <h2><?= e($s['label']) ?> <?php if ($custom): ?><span class="a-badge a-badge-star">Your photo</span><?php endif; ?></h2>
      <img id="pv-<?= e($slot) ?>" class="a-photo" src="<?= e(site_img($slot)) ?>" alt="" loading="lazy">
      <p class="a-help"><?= e($s['help']) ?></p>
      <label>Replace with
        <input type="file" name="photo" accept="image/*" data-preview="pv-<?= e($slot) ?>" required>
      </label>
      <div class="a-actions">
        <button class="a-btn a-btn-primary" type="submit" name="action" value="upload">Upload</button>
        <?php if ($custom): ?>
          <button class="a-btn" type="submit" name="action" value="restore" formnovalidate data-confirm="Go back to the original photo?">Restore original</button>
        <?php endif; ?>
      </div>
    </form>
  <?php endforeach; ?>
</div>
<?php admin_footer();
