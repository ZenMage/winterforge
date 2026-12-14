<?php
require __DIR__ . '/includes/bootstrap.php';

$page_title = '';
$page_desc  = 'Winterforge is an Ontario blacksmith making hand-forged cheese cutters, knives, fire pokers, tools, hooks, hardware and custom ironwork. Est. ' . cfg('established') . '.';
$active     = 'home';
$body_class = 'page-home';

$featured = products_featured(3);
[$hero_w, $hero_h] = img_size(site_img_path('hero'));
[$forge_w, $forge_h] = img_size(site_img_path('forge'));

require __DIR__ . '/includes/header.php';
?>

<section class="hero" aria-labelledby="hero-title">
  <h1 id="hero-title" class="sr-only"><?= e(cfg('business_name')) ?> — <?= e(cfg('tagline')) ?> in <?= e(cfg('region')) ?></h1>
  <img class="hero-img" src="<?= e(site_img('hero')) ?>" width="<?= $hero_w ?>" height="<?= $hero_h ?>"
       alt="The Winterforge workshop in winter: a glowing forge, an anvil with a hot scroll of iron, and a bench of hand-forged ironwork.">
  <div class="hero-fade" aria-hidden="true"></div>
</section>

<section class="intro">
  <div class="container intro-inner">
    <?= snowflake('flake flake-lg') ?>
    <p class="eyebrow">Blacksmithing in <?= e(cfg('region')) ?> · Est. <?= e(cfg('established')) ?></p>
    <h2 class="display"><?= txt_line('home_headline') ?></h2>
    <div class="lead"><?= txt_paras('home_lead') ?></div>
    <div class="btn-row">
      <a class="btn btn-ember" href="<?= e(url('shop.php')) ?>">Browse the Ironware</a>
      <a class="btn btn-steel" href="<?= e(url('custom.php')) ?>">Start a Custom Order</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="pillars">
      <article class="plaque pillar">
        <svg class="pillar-icon" viewBox="0 0 64 64" aria-hidden="true"><path fill="currentColor" d="M6 22h34v6c0 3 2 5 6 5h12c-2 5-8 8-14 8h-4v6h6v6H18v-6h6v-6h-2C13 41 6 34 6 26z"/></svg>
        <h3>Artisanal Blacksmithing</h3>
        <p>Traditional techniques — drawing out, twisting, scrolling, punching and riveting — done the old way, with fire and hammer.</p>
      </article>
      <article class="plaque pillar">
        <svg class="pillar-icon" viewBox="0 0 64 64" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"><path d="M12 52L40 24"/><path d="M34 12l18 18-6 6-18-18z" fill="currentColor"/><path d="M52 52L24 24"/><path d="M30 12L12 30l-6-6 18-18z" fill="currentColor"/></g></svg>
        <h3>Custom Forged Goods</h3>
        <p>Railings, gate hardware, signs, gifts and restoration parts, designed with you and forged to your measurements.</p>
      </article>
      <article class="plaque pillar">
        <svg class="pillar-icon" viewBox="0 0 64 64" aria-hidden="true"><g fill="currentColor"><path d="M10 44L44 10c5-5 12-4 13 1L26 46z"/><path d="M24 44l-7 7 4 4 7-7z"/><path d="M19 49l-9 9a3 3 0 0 1-4-4l9-9z"/></g></svg>
        <h3>Kitchen, Hearth &amp; Tools</h3>
        <p>Cheese cutters, knives, fire pokers and working tools: functional pieces with the warmth only hand-worked iron has.</p>
      </article>
    </div>
  </div>
</section>

<section class="section section-dark">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow">From the bench</p>
      <h2>Featured Ironwork</h2>
      <div class="muted"><?= txt_paras('home_featured_intro') ?></div>
    </div>
    <div class="product-grid">
      <?php $card_heading = 'h3'; foreach ($featured as $p) { include __DIR__ . '/includes/product-card.php'; } ?>
    </div>
    <div class="center mt-lg"><a class="btn btn-steel" href="<?= e(url('shop.php')) ?>">See All Ironware</a></div>
  </div>
</section>

<section class="section">
  <div class="container split">
    <div class="split-media framed">
      <img src="<?= e(site_img('forge')) ?>" alt="The forge glowing orange inside the Winterforge workshop" loading="lazy" width="<?= $forge_w ?>" height="<?= $forge_h ?>">
    </div>
    <div class="split-body">
      <p class="eyebrow">How it's made</p>
      <h2>From fire to finish</h2>
      <ol class="steps">
        <li><span class="step-num">I</span><div><h3>Heat</h3><p>Bar stock goes into the forge until it glows bright orange and moves like clay under the hammer.</p></div></li>
        <li><span class="step-num">II</span><div><h3>Shape</h3><p>Drawn, bent, twisted and scrolled on the anvil, one heat at a time, with every hammer mark left honest.</p></div></li>
        <li><span class="step-num">III</span><div><h3>Finish</h3><p>Wire-brushed and sealed with a hot wax or oil finish that protects the iron and brings out its colour.</p></div></li>
      </ol>
    </div>
  </div>
</section>

<section class="cta-band" style="--cta-bg:url('<?= e(site_img('anvil')) ?>')">
  <div class="container cta-inner">
    <h2><?= txt_line('home_cta_title') ?></h2>
    <?= txt_paras('home_cta_text') ?>
    <a class="btn btn-ember" href="<?= e(url('contact.php?type=custom')) ?>">Request a Quote</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
