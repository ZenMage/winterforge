<?php
require __DIR__ . '/includes/bootstrap.php';
http_response_code(404);

$page_title = 'Page Not Found';
$page_desc  = 'That page could not be found.';
$active     = '';

require __DIR__ . '/includes/header.php';
?>

<section class="section notfound">
  <div class="container center">
    <?= snowflake('flake flake-lg') ?>
    <p class="eyebrow">Error 404</p>
    <h1 class="display">This one went cold.</h1>
    <p class="lead">The page you're looking for isn't here. It may have been moved, or the link was mistyped.</p>
    <div class="btn-row center-row">
      <a class="btn btn-ember" href="<?= e(url('index.php')) ?>">Back to the Forge</a>
      <a class="btn btn-steel" href="<?= e(url('shop.php')) ?>">Browse Ironware</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
