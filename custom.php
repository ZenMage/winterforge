<?php
require __DIR__ . '/includes/bootstrap.php';

$page_title = 'Custom Ironwork & Commissions';
$page_desc  = 'Commission custom hand-forged ironwork in Ontario: railings, gate and door hardware, signs, hooks, fireplace tools, gifts and restoration work from Winterforge.';
$active     = 'custom';

$ideas = [
    ['Railings & Gates', 'Stair and porch railings, garden gates, latches and hinges.'],
    ['Door & Cabinet Hardware', 'Strap hinges, pulls, thumb latches and brackets made to fit.'],
    ['Signs & Brackets', 'Shop signs, house numbers and hanging-sign brackets.'],
    ['Hearth & Home', 'Fireplace sets, log racks, pot racks and curtain rods.'],
    ['Gifts & Keepsakes', 'Wedding and iron-anniversary gifts, initials, personalised pieces.'],
    ['Repair & Restoration', 'Replacement parts for antique hardware, tools and farm pieces.'],
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero" style="--hero-bg:url('<?= e(img('anvil.jpg')) ?>')">
  <div class="container">
    <p class="eyebrow">Custom forged goods</p>
    <h1>Commissions</h1>
    <p class="lead">If you can picture it, it can probably be forged. Custom work is designed with you, sized to your space and made one piece at a time.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow">What I make</p>
      <h2>Ideas to get you started</h2>
    </div>
    <ul class="idea-grid">
      <?php foreach ($ideas as [$title, $text]): ?>
        <li class="plaque idea">
          <h3><?= e($title) ?></h3>
          <p><?= e($text) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="section section-dark">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow">The process</p>
      <h2>How a commission works</h2>
    </div>
    <ol class="process">
      <li>
        <span class="step-num">I</span>
        <h3>Tell me the idea</h3>
        <p>Send a description, measurements and any photos or sketches. Rough ideas are welcome.</p>
      </li>
      <li>
        <span class="step-num">II</span>
        <h3>Design &amp; quote</h3>
        <p>We settle the design, size and finish, and you get a written quote with an estimated timeline.</p>
      </li>
      <li>
        <span class="step-num">III</span>
        <h3>Forging</h3>
        <p>Your piece is made by hand. For larger jobs I'll send progress photos along the way.</p>
      </li>
      <li>
        <span class="step-num">IV</span>
        <h3>Delivery</h3>
        <p>Pick up locally in Ontario or have it shipped anywhere in Canada.</p>
      </li>
    </ol>
  </div>
</section>

<section class="cta-band" id="start" style="--cta-bg:url('<?= e(img('forge.jpg')) ?>')">
  <div class="container cta-inner">
    <h2>Ready to start?</h2>
    <p>Send the details and I'll get back to you with questions or a quote.</p>
    <a class="btn btn-ember" href="<?= e(url('contact.php?type=custom')) ?>">Start a Commission</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
