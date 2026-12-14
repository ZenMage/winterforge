<?php
require __DIR__ . '/_admin.php';
require_admin();

$fields = [
    'Business' => [
        'tagline'    => ['Tagline', 'text', 'Shown under the name in the header.'],
        'motto'      => ['Motto', 'text', 'Shown in the footer.'],
        'owner_name' => ['Your name', 'text', 'Signs the About page story. Leave blank to hide.'],
        'region'     => ['Location shown on the site', 'text', 'Keep it general, e.g. "Ontario, Canada".'],
    ],
    'Contact' => [
        'public_email' => ['Email shown on the site', 'email', 'Leave blank to hide.'],
        'contact_to'   => ['Send contact-form messages to', 'email', 'Where enquiries from the Contact page are delivered.'],
        'phone'        => ['Phone', 'text', 'Leave blank to hide.'],
    ],
    'Social links' => [
        'instagram' => ['Instagram URL', 'url', 'e.g. https://instagram.com/winterforge'],
        'facebook'  => ['Facebook URL', 'url', ''],
        'etsy'      => ['Etsy shop URL', 'url', ''],
    ],
    'Shop notes' => [
        'shipping_note' => ['Shipping note', 'text', ''],
        'tax_note'      => ['Tax / currency note', 'text', ''],
    ],
];

$errors = [];
if (is_post()) {
    require_csrf();
    $saved = data_load('settings') ?: [];
    foreach ($fields as $group) {
        foreach ($group as $key => [$label, $type]) {
            $val = post_str($key, 300);
            if ($val !== '' && $type === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                $errors[] = $label . ': that doesn\'t look like an email address.';
                continue;
            }
            if ($val !== '' && $type === 'url' && !preg_match('#^https?://#i', $val)) {
                $val = 'https://' . $val;
            }
            if ($val !== '' && $type === 'url' && !filter_var($val, FILTER_VALIDATE_URL)) {
                $errors[] = $label . ': that doesn\'t look like a web address.';
                continue;
            }
            if ($key === 'contact_to' && $val === '') {
                $errors[] = 'Please keep an address for contact-form messages.';
                continue;
            }
            $saved[$key] = $val;
        }
    }
    if (!$errors) {
        data_save('settings', $saved)
            ? flash('success', 'Settings saved.')
            : flash('error', 'Could not save. Check that the data folder is writable.');
        redirect('admin/settings.php');
    }
    // show what they typed
    foreach ($fields as $group) {
        foreach ($group as $key => $_) { $CONFIG[$key] = post_str($key, 300); }
    }
}

admin_header('Settings', 'settings');
?>
<?php if ($errors): ?>
  <div class="a-alert a-alert-error" role="alert"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>

<form method="post" class="a-form">
  <?= csrf_field() ?>
  <?php foreach ($fields as $group => $items): ?>
    <fieldset class="a-card">
      <legend><?= e($group) ?></legend>
      <?php foreach ($items as $key => [$label, $type, $help]): ?>
        <label><?= e($label) ?>
          <input type="<?= $type === 'url' ? 'text' : e($type) ?>" name="<?= e($key) ?>" value="<?= e(cfg($key)) ?>" maxlength="300"<?= $type === 'url' ? ' inputmode="url"' : '' ?>>
          <?php if ($help): ?><small><?= e($help) ?></small><?php endif; ?>
        </label>
      <?php endforeach; ?>
    </fieldset>
  <?php endforeach; ?>
  <div class="a-sticky-save"><button class="a-btn a-btn-primary" type="submit">Save settings</button></div>
</form>

<div class="a-card">
  <h2>Password</h2>
  <p><a class="a-btn" href="<?= e(url('admin/password.php')) ?>">Change your admin password</a></p>
</div>
<?php admin_footer();
