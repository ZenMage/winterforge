<?php
require __DIR__ . '/_admin.php';
require_admin();

$s = sq_settings();
$webhookUrl = rtrim(cfg('site_url'), '/') . url('square-webhook.php');

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'connect') {
        $env   = ($_POST['environment'] ?? '') === 'sandbox' ? 'sandbox' : 'production';
        $token = trim((string) ($_POST['access_token'] ?? ''));
        if ($token === '') { $token = $s['access_token']; }
        if ($token === '') {
            flash('error', 'Paste your Square access token first.');
            redirect('admin/square.php');
        }
        $loc = sq_locations(['token' => $token, 'env' => $env]);
        if (isset($loc['error'])) {
            flash('error', 'Square said: ' . $loc['error']);
            redirect('admin/square.php');
        }
        $changes = ['environment' => $env, 'access_token' => $token];
        if ($env !== $s['environment']) {
            // A different Square account/environment: forget old links.
            $changes += ['location_id' => '', 'location_name' => '', 'tax_id' => '', 'tax_name' => '', 'catalog_time' => '', 'linked_at' => 0, 'shop_enabled' => false];
            foreach ($PRODUCTS as $k => $p) {
                $PRODUCTS[$k] = array_merge($p, ['square_item_id' => '', 'square_variation_id' => '', 'square_version' => 0,
                    'square_image_id' => '', 'square_image_src' => '', 'dirty' => false, 'sync_error' => '']);
            }
            products_save();
            @unlink(DATA_DIR . '/square-categories.json');
        }
        $locs = $loc['locations'];
        if (count($locs) === 1) {
            $changes = array_merge($changes, ['location_id' => $locs[0]['id'], 'location_name' => $locs[0]['name'],
                         'currency' => $locs[0]['currency'], 'merchant_name' => $locs[0]['business_name']]);
        }
        sq_save_settings($changes);
        flash('success', 'Connected to Square (' . ($env === 'sandbox' ? 'test account' : 'live account') . ').'
            . (count($locs) > 1 ? ' Now choose which location the website sells from.' : ''));
        redirect('admin/square.php');
    }

    if ($action === 'settings' && $s['access_token'] !== '') {
        $changes = [
            'webhook_key'       => trim((string) ($_POST['webhook_key'] ?? $s['webhook_key'])),
            'webhook_url'       => $webhookUrl,
            'new_items_visible' => !empty($_POST['new_items_visible']),
        ];
        $locId = (string) ($_POST['location_id'] ?? '');
        if ($locId !== '' && $locId !== $s['location_id']) {
            $loc = sq_locations();
            foreach ($loc['locations'] ?? [] as $l) {
                if ($l['id'] === $locId) {
                    $changes = array_merge($changes, ['location_id' => $l['id'], 'location_name' => $l['name'], 'currency' => $l['currency'], 'merchant_name' => $l['business_name']]);
                }
            }
        }
        if (isset($_POST['tax_id'])) {
            $changes['tax_id'] = (string) $_POST['tax_id'];
            $changes['tax_name'] = '';
            foreach ((sq_taxes()['taxes'] ?? []) as $t) {
                if ($t['id'] === $changes['tax_id']) { $changes['tax_name'] = $t['name']; }
            }
        }
        $wantShop = !empty($_POST['shop_enabled']);
        if ($wantShop && !$s['linked_at']) {
            flash('error', 'Match your products with Square first, then turn on online shopping.');
            $wantShop = false;
        }
        $changes['shop_enabled'] = $wantShop;
        sq_save_settings($changes);
        flash('success', 'Square settings saved.');
        redirect('admin/square.php');
    }

    if ($action === 'sync') {
        @set_time_limit(300);
        $r = sq_sync_all('manual');
        flash($r['ok'] ? 'success' : 'error', $r['note']);
        redirect('admin/square.php');
    }

    if ($action === 'disconnect') {
        sq_save_settings(['access_token' => '', 'shop_enabled' => false]);
        flash('success', 'Disconnected from Square. Online shopping is off. Product links are kept in case you reconnect.');
        redirect('admin/square.php');
    }
    redirect('admin/square.php');
}

$s = sq_settings();
$locations = $taxes = [];
$apiError = '';
if ($s['access_token'] !== '') {
    $l = sq_locations();
    if (isset($l['error'])) { $apiError = $l['error']; } else { $locations = $l['locations']; }
    if (!$apiError && $s['location_id']) {
        $t = sq_taxes();
        $taxes = $t['taxes'] ?? [];
        if (isset($t['error'])) { $apiError = $t['error']; }
    }
}
$linked = count(array_filter($PRODUCTS, function ($p) { return $p['square_item_id'] !== ''; }));
$errors = count(array_filter($PRODUCTS, function ($p) { return $p['dirty']; }));
$log = array_slice(data_load('square-log') ?: [], 0, 25);

admin_header('Square', 'square');
?>

<?php if ($apiError): ?><div class="a-alert a-alert-error">Square: <?= e($apiError) ?></div><?php endif; ?>

<?php if ($s['access_token'] === ''): ?>
  <!-- Step 1: connect -->
  <div class="a-card">
    <h2>1. Connect your Square account</h2>
    <ol class="a-steps">
      <li>Go to <a href="https://developer.squareup.com/apps" target="_blank" rel="noopener">developer.squareup.com/apps</a> and sign in with your Square login.</li>
      <li>Click <strong>Create an app</strong> (call it “Winterforge website”). Skip the setup questions.</li>
      <li>Open the app → <strong>Credentials</strong>. At the top, switch to <strong>Production</strong> (or stay on <strong>Sandbox</strong> to try it with a test account first).</li>
      <li>Copy the <strong>Access token</strong> and paste it below.</li>
    </ol>
    <form method="post" class="a-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="connect">
      <label>Which account?
        <select name="environment">
          <option value="production">Live (Production) — real payments</option>
          <option value="sandbox">Test (Sandbox) — no real money</option>
        </select>
      </label>
      <label>Access token<input type="password" name="access_token" required autocomplete="off" spellcheck="false"></label>
      <button class="a-btn a-btn-primary" type="submit">Connect</button>
    </form>
    <p class="a-help">The token is stored only on your server, in the protected <code>data</code> folder. It's never shown again or saved to GitHub.</p>
  </div>

<?php else: ?>

  <div class="a-card a-status">
    <div>
      <h2>Connection</h2>
      <p><span class="a-badge <?= $apiError ? 'a-badge-warn' : 'a-badge-ok' ?>"><?= $apiError ? 'Problem' : 'Connected' ?></span>
        <?= $s['environment'] === 'sandbox' ? '<span class="a-badge a-badge-warn">Test account</span>' : '<span class="a-badge">Live account</span>' ?>
        <?= e($s['merchant_name']) ?> <?= $s['location_name'] ? '· ' . e($s['location_name']) : '' ?></p>
      <p class="a-help">
        <?= $linked ?> product<?= $linked === 1 ? '' : 's' ?> linked to Square.
        <?php if ($errors): ?><strong class="a-warn"><?= $errors ?> waiting to sync.</strong><?php endif; ?>
        Last sync: <?= $s['last_sync'] ? e(date('M j, g:i a', (int) $s['last_sync'])) : 'never' ?>.
      </p>
      <?php if ($s['last_sync_note']): ?><p class="a-help"><?= e($s['last_sync_note']) ?></p><?php endif; ?>
    </div>
    <div class="a-actions">
      <?php if (!$s['linked_at'] && $s['location_id']): ?>
        <a class="a-btn a-btn-primary" href="<?= e(url('admin/square-link.php')) ?>">Match products with Square →</a>
      <?php elseif ($s['linked_at']): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="sync"><button class="a-btn a-btn-primary" type="submit">Sync now</button></form>
        <a class="a-btn" href="<?= e(url('admin/square-link.php')) ?>">Match products again</a>
      <?php endif; ?>
    </div>
  </div>

  <form method="post" class="a-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="settings">

    <fieldset class="a-card">
      <legend>Selling</legend>
      <label>Location the website sells from
        <select name="location_id" required>
          <?php if (!$s['location_id']): ?><option value="">Choose a location…</option><?php endif; ?>
          <?php foreach ($locations as $l): ?>
            <option value="<?= e($l['id']) ?>"<?= $l['id'] === $s['location_id'] ? ' selected' : '' ?>><?= e($l['name']) ?> (<?= e($l['currency']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <small>Stock counts and online orders use this location.</small>
      </label>
      <?php if ($s['location_id']): ?>
      <label>Sales tax added at checkout
        <select name="tax_id">
          <option value="">Let Square apply the item's own tax settings</option>
          <?php foreach ($taxes as $t): ?>
            <option value="<?= e($t['id']) ?>"<?= $t['id'] === $s['tax_id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <small>For Ontario, pick your 13% HST tax. Set it up first in Square Dashboard → Settings → Taxes if it isn't listed. New items created from the website get this tax too.</small>
      </label>
      <?php endif; ?>
      <label class="a-check"><input type="checkbox" name="shop_enabled" value="1"<?= $s['shop_enabled'] ? ' checked' : '' ?><?= $s['linked_at'] ? '' : ' disabled' ?>> Turn on online shopping (Add to cart and checkout)</label>
      <?php if (!$s['linked_at']): ?><p class="a-help">Available after you match your products with Square.</p><?php endif; ?>
      <label class="a-check"><input type="checkbox" name="new_items_visible" value="1"<?= $s['new_items_visible'] ? ' checked' : '' ?>> Show items I create in Square on the website right away</label>
      <p class="a-help">If unticked, new Square items are added to the website hidden, so you can add a description and photo first.</p>
    </fieldset>

    <fieldset class="a-card">
      <legend>Instant updates from Square (webhooks)</legend>
      <p class="a-help">So changes you make in Square (prices, stock, sales at a market) show on the website within seconds:</p>
      <ol class="a-steps">
        <li>In your app on <a href="https://developer.squareup.com/apps" target="_blank" rel="noopener">developer.squareup.com</a>, open <strong>Webhooks → Subscriptions</strong> (same Production/Sandbox setting as above) and click <strong>Add subscription</strong>.</li>
        <li>Notification URL: <code class="a-copy"><?= e($webhookUrl) ?></code></li>
        <li>Events: tick <code>catalog.version.updated</code>, <code>inventory.count.updated</code> and <code>payment.updated</code>. Save.</li>
        <li>Copy the subscription's <strong>Signature key</strong> into the box below.</li>
      </ol>
      <label>Webhook signature key
        <input type="password" name="webhook_key" value="<?= e($s['webhook_key']) ?>" autocomplete="off" spellcheck="false">
        <small><?= $s['webhook_key'] ? 'Saved.' : 'Not set yet — until it is, changes come over with the scheduled sync instead.' ?></small>
      </label>
    </fieldset>

    <div class="a-sticky-save"><button class="a-btn a-btn-primary" type="submit">Save Square settings</button></div>
  </form>

  <div class="a-card">
    <h2>Scheduled sync (safety net)</h2>
    <p class="a-help">In cPanel → <strong>Cron Jobs</strong>, add a job that runs every 15 minutes with this command (replace <code>USERNAME</code> with your cPanel username):</p>
    <p><code class="a-copy">php -q /home/USERNAME/public_html/includes/cron-sync.php</code></p>
  </div>

  <?php if ($log): ?>
  <div class="a-card">
    <h2>Recent activity</h2>
    <ul class="a-log">
      <?php foreach ($log as [$t, $lvl, $msg]): ?>
        <li class="a-log-<?= e($lvl) ?>"><time><?= e(date('M j g:i a', (int) $t)) ?></time> <?= e($msg) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <div class="a-card">
    <h2>Change account</h2>
    <form method="post" class="a-form a-inline">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="connect">
      <label>Account
        <select name="environment">
          <option value="production"<?= $s['environment'] === 'production' ? ' selected' : '' ?>>Live (Production)</option>
          <option value="sandbox"<?= $s['environment'] === 'sandbox' ? ' selected' : '' ?>>Test (Sandbox)</option>
        </select>
      </label>
      <label>New access token <small>(leave blank to keep the current one)</small><input type="password" name="access_token" autocomplete="off"></label>
      <button class="a-btn" type="submit">Update connection</button>
    </form>
    <p class="a-help">Switching between Test and Live clears the product links, because they're different Square accounts. You'll match products again.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="disconnect">
      <button class="a-btn a-btn-danger" type="submit" data-confirm="Disconnect from Square? Online shopping will be turned off.">Disconnect Square</button></form>
  </div>
<?php endif; ?>
<?php admin_footer();
