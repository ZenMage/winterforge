<?php
require __DIR__ . '/includes/bootstrap.php';

$page_title = '';
$page_desc  = 'Winterforge is an Ontario blacksmith making hand-forged hooks, hardware, hearth tools, housewares and custom ironwork. Est. ' . cfg('established') . '.';
$active     = 'home';
$body_class = 'page-home';

$featured = array_slice($PRODUCTS, 0, 3);

require __DIR__ . '/includes/header.php';
?>

<section class="hero" aria-labelledby="hero-title">
  <h1 id="hero-title" class="sr-only"><?= e(cfg('business_name')) ?> — <?= e(cfg('tagline')) ?> in <?= e(cfg('region')) ?></h1>
  <img class="hero-img" src="<?= e(img('hero-banner.jpg')) ?>" width="2400" height="1350"
       alt="The Winterforge workshop in winter: a glowing gas forge, an anvil with a hot scroll of iron, and a bench of hand-forged hooks, hinges and candle holders. Handcrafted ironwork and custom forged goods, established 2018.">
  <div class="hero-fade" aria-hidden="true"></div>
</section>

<section class="intro">
  <div class="container intro-inner">
    <?= snowflake('flake flake-lg') ?>
    <p class="eyebrow">Blacksmithing in <?= e(cfg('region')) ?> · Est. <?= e(cfg('established')) ?></p>
    <h2 class="display">Iron, shaped by hand,<br>made to outlast the winter.</h2>
    <p class="lead">Every piece that leaves Winterforge is heated in the forge, worked on the anvil and finished by hand: hooks, hinges, hearth tools, housewares and one-off commissions built to be used every day for generations.</p>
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
        <svg class="pillar-icon" viewBox="0 0 64 64" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"><path d="M32 6v10"/><path d="M24 16h16v6H24z" fill="currentColor"/><path d="M28 22c0 6 8 6 8 12s-8 6-8 12 8 6 8 6"/><path d="M18 58h28"/></g></svg>
        <h3>Handforged Housewares</h3>
        <p>Candle holders, hooks, trivets and fireplace sets: functional pieces with the warmth only hand-worked iron has.</p>
      </article>
    </div>
  </div>
</section>

<section class="section section-dark">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow">From the bench</p>
      <h2>Featured Ironwork</h2>
      <p class="muted">A few of the pieces regularly coming off the anvil. Each one is made to order, so no two are exactly alike.</p>
    </div>
    <div class="product-grid">
      <?php foreach ($featured as $p): ?>
        <article class="product-card">
          <div class="product-media"><img src="<?= e(img($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="800" height="600"></div>
          <div class="product-body">
            <p class="product-cat"><?= e($p['category']) ?></p>
            <h3><?= e($p['name']) ?></h3>
            <p><?= e($p['summary']) ?></p>
            <p class="product-price"><?= e(price_label($p)) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="center mt-lg"><a class="btn btn-steel" href="<?= e(url('shop.php')) ?>">See All Ironware</a></div>
  </div>
</section>

<section class="section">
  <div class="container split">
    <div class="split-media framed">
      <img src="<?= e(img('forge.jpg')) ?>" alt="Gas forge glowing orange inside the Winterforge workshop" loading="lazy" width="1000" height="586">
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

<section class="cta-band" style="--cta-bg:url('<?= e(img('anvil.jpg')) ?>')">
  <div class="container cta-inner">
    <h2>Have something in mind?</h2>
    <p>Tell me what you're picturing — a gate latch, a set of hooks for the mudroom, a gift that'll last a lifetime — and I'll quote it.</p>
    <a class="btn btn-ember" href="<?= e(url('contact.php?type=custom')) ?>">Request a Quote</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
