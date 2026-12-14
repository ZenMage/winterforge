<?php
require __DIR__ . '/includes/bootstrap.php';

$page_title = 'About the Forge';
$page_desc  = 'About Winterforge: a hand-forging blacksmith shop in ' . cfg('region') . ', making functional ironwork since ' . cfg('established') . '.';
$active     = 'about';

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero" style="--hero-bg:url('<?= e(site_img('forge')) ?>')">
  <div class="container">
    <p class="eyebrow">Est. <?= e(cfg('established')) ?></p>
    <h1>About the Forge</h1>
    <p class="lead"><?= txt_line('about_tagline') ?></p>
  </div>
</section>

<section class="section">
  <div class="container split about-split">
    <div class="split-body prose">
      <h2>The story</h2>
      <?= txt_paras('about_story') ?>
      <?php if (cfg('owner_name')): ?>
        <p class="signature">— <?= e(cfg('owner_name')) ?>, blacksmith</p>
      <?php endif; ?>
    </div>
    <div class="split-media framed">
      <?php [$aw, $ah] = img_size(site_img_path('about')); ?>
      <img src="<?= e(site_img('about')) ?>" alt="Inside the Winterforge workshop" loading="lazy" width="<?= $aw ?>" height="<?= $ah ?>">
    </div>
  </div>
</section>

<section class="section section-dark">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow">What I stand by</p>
      <h2>Made the right way</h2>
    </div>
    <div class="pillars">
      <article class="plaque pillar">
        <?= snowflake('pillar-icon') ?>
        <h3>Real fire, real steel</h3>
        <p>Every piece is shaped hot by hand. The hammer marks are the signature.</p>
      </article>
      <article class="plaque pillar">
        <?= snowflake('pillar-icon') ?>
        <h3>Made to be used</h3>
        <p>Function first. Hooks that hold, hinges that swing, tools that work for decades.</p>
      </article>
      <article class="plaque pillar">
        <?= snowflake('pillar-icon') ?>
        <h3>Local &amp; personal</h3>
        <p>Made in <?= e(cfg('region')) ?>. You deal with the smith directly, from first sketch to finished piece.</p>
      </article>
    </div>
  </div>
</section>

<section class="cta-band" style="--cta-bg:url('<?= e(site_img('anvil')) ?>')">
  <div class="container cta-inner">
    <h2>Let's make something</h2>
    <p>Questions, orders or a custom idea — the forge is always open to a good project.</p>
    <a class="btn btn-ember" href="<?= e(url('contact.php')) ?>">Get in Touch</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
