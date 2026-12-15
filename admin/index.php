<?php
require __DIR__ . '/_admin.php';
require_admin();

$visible  = count(products_visible());
$hidden   = count($PRODUCTS) - $visible;
$noPhoto  = count(array_filter(products_visible(), function ($p) {
    return empty($p['image']) || basename($p['image']) === 'placeholder.jpg';
}));

admin_header('Dashboard', 'dashboard');
?>
<?php if ($noPhoto): ?>
  <div class="a-alert a-alert-info"><?= $noPhoto ?> product<?= $noPhoto === 1 ? ' is' : 's are' ?> showing "Photo coming soon". <a href="<?= e(url('admin/products.php')) ?>">Add photos →</a></div>
<?php endif; ?>

<div class="a-tiles">
  <a class="a-tile" href="<?= e(url('admin/products.php')) ?>">
    <strong>Products</strong>
    <span><?= $visible ?> on the site<?= $hidden ? ", $hidden hidden" : '' ?></span>
    <small>Add, edit or remove items, set prices and upload photos.</small>
  </a>
  <a class="a-tile" href="<?= e(url('admin/text.php')) ?>">
    <strong>Page Text</strong>
    <span>Headlines &amp; paragraphs</span>
    <small>Change the wording on the Home, Shop, Custom, About and Contact pages.</small>
  </a>
  <a class="a-tile" href="<?= e(url('admin/photos.php')) ?>">
    <strong>Site Photos</strong>
    <span>Banner &amp; backgrounds</span>
    <small>Replace the home banner, the About page photo and the section backgrounds.</small>
  </a>
  <a class="a-tile" href="<?= e(url('admin/square.php')) ?>">
    <strong>Square</strong>
    <span><?php if (!sq_connected()): ?>Not connected<?php elseif (!sq_linked()): ?>Connected — match products next<?php else: ?><?= shop_open() ? 'Online shop is on' : 'Synced · shop is off' ?><?php endif; ?></span>
    <small>Online checkout, two-way product and stock sync with your Square account.</small>
  </a>
  <a class="a-tile" href="<?= e(url('admin/settings.php')) ?>">
    <strong>Settings</strong>
    <span>Contact details</span>
    <small>Email, phone, social links, shipping and tax notes. Change your password.</small>
  </a>
</div>
<?php admin_footer();
