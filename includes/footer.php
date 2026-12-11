<?php
if (!defined('WF_APP')) { http_response_code(403); exit; }
$socials = array_filter([
    'Instagram' => cfg('instagram'),
    'Facebook'  => cfg('facebook'),
    'Etsy'      => cfg('etsy'),
]);
?>
</main>

<footer class="site-footer">
  <div class="footer-rule" aria-hidden="true"><span></span><?= snowflake('flake') ?><span></span></div>
  <div class="container footer-grid">
    <div class="footer-brand">
      <img src="<?= e(img('logo-192.png')) ?>" alt="<?= e(cfg('business_name')) ?> badge" width="96" height="96" loading="lazy">
      <div>
        <p class="footer-name"><?= e(cfg('business_name')) ?></p>
        <p class="footer-motto"><?= e(cfg('motto')) ?> · Est. <?= e(cfg('established')) ?></p>
        <p class="muted">Hand-forged in <?= e(cfg('region')) ?>.</p>
      </div>
    </div>

    <nav class="footer-links" aria-label="Footer">
      <h2 class="footer-h">Explore</h2>
      <ul>
        <li><a href="<?= e(url('shop.php')) ?>">Shop ironware</a></li>
        <li><a href="<?= e(url('custom.php')) ?>">Custom commissions</a></li>
        <li><a href="<?= e(url('about.php')) ?>">About the forge</a></li>
        <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
      </ul>
    </nav>

    <div class="footer-contact">
      <h2 class="footer-h">Get in touch</h2>
      <ul>
        <?php if (cfg('public_email')): ?>
          <li><a href="mailto:<?= e(cfg('public_email')) ?>"><?= e(cfg('public_email')) ?></a></li>
        <?php endif; ?>
        <?php if (cfg('phone')): ?>
          <li><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', cfg('phone'))) ?>"><?= e(cfg('phone')) ?></a></li>
        <?php endif; ?>
        <li><?= e(cfg('shipping_note')) ?></li>
        <?php foreach ($socials as $label => $href): ?>
          <li><a href="<?= e($href) ?>" rel="noopener" target="_blank"><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <p>&copy; <?= date('Y') ?> <?= e(cfg('business_name')) ?>. All rights reserved.</p>
    <p><a href="#top">Back to top ↑</a></p>
  </div>
</footer>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>
