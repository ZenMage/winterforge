<?php
/**
 * Match website products with Square items (by name), then link, push and import.
 */
require __DIR__ . '/_admin.php';
require_admin();
@set_time_limit(600);

if (!sq_connected()) {
    flash('error', 'Connect Square and choose a location first.');
    redirect('admin/square.php');
}

function norm_name(string $n): string
{
    return preg_replace('/[^a-z0-9]+/', '', sq_lower($n));
}

$list = sq_list_all('ITEM');
if (isset($list['error'])) {
    flash('error', 'Could not read your Square items: ' . $list['error']);
    redirect('admin/square.php');
}
$sqItems = [];
foreach ($list['objects'] as $o) {
    if (empty($o['is_deleted']) && sq_item_importable($o)) { $sqItems[$o['id']] = $o; }
}

/* ---- Work out pairs ---- */
$pairs = [];      // slug => square id
$usedSq = [];
foreach ($PRODUCTS as $p) {                       // existing links first
    if ($p['square_item_id'] !== '' && isset($sqItems[$p['square_item_id']])) {
        $pairs[$p['slug']] = $p['square_item_id'];
        $usedSq[$p['square_item_id']] = true;
    }
}
$byName = [];
foreach ($sqItems as $id => $o) {
    if (!isset($usedSq[$id])) { $byName[norm_name($o['item_data']['name'] ?? '')][] = $id; }
}
foreach ($PRODUCTS as $p) {                       // then same-name matches
    if (isset($pairs[$p['slug']])) { continue; }
    $k = norm_name($p['name']);
    if (!empty($byName[$k])) {
        $id = array_shift($byName[$k]);
        $pairs[$p['slug']] = $id;
        $usedSq[$id] = true;
    }
}
$siteOnly = array_values(array_filter($PRODUCTS, function ($p) use ($pairs) { return !isset($pairs[$p['slug']]); }));
$sqOnly   = array_filter($sqItems, function ($o) use ($usedSq) { return !isset($usedSq[$o['id']]); });

/* ---- Apply ---- */
if (is_post()) {
    require_csrf();
    $lock = sq_lock(60);
    if (!$lock) {
        flash('error', 'A sync is running. Try again in a minute.');
        redirect('admin/square-link.php');
    }
    products_reload();
    $done = ['linked' => 0, 'pushed' => 0, 'imported' => 0, 'failed' => 0];

    // 1. Pairs
    foreach ($pairs as $slug => $sqId) {
        $i = product_index($slug);
        if ($i === null) { continue; }
        if (empty($_POST['link'][$slug])) {
            $PRODUCTS[$i]['square_sync'] = false;
            $PRODUCTS[$i]['square_item_id'] = $PRODUCTS[$i]['square_variation_id'] = '';
            continue;
        }
        $use = ($_POST['use'][$slug] ?? 'square') === 'website' ? 'website' : 'square';
        if ($use === 'square') {
            sq_apply_item($sqItems[$sqId], [], $i);
            $done['linked']++;
        } else {
            $f = sq_item_fields($sqItems[$sqId]);
            $PRODUCTS[$i]['square_item_id'] = $sqId;
            $PRODUCTS[$i]['square_variation_id'] = $f['variation_id'];
            $PRODUCTS[$i]['square_sync'] = true;
            $PRODUCTS[$i]['track_stock'] = $f['track_stock'] || $PRODUCTS[$i]['track_stock'];
            $r = sq_push_product($i, false);
            $r['ok'] ? $done['linked']++ : $done['failed']++;
        }
    }
    // 2. Website-only
    foreach ($siteOnly as $p) {
        $i = product_index($p['slug']);
        if ($i === null) { continue; }
        if (!empty($_POST['push'][$p['slug']])) {
            $PRODUCTS[$i]['square_sync'] = true;
            $r = sq_push_product($i, true);
            $r['ok'] ? $done['pushed']++ : $done['failed']++;
        } else {
            $PRODUCTS[$i]['square_sync'] = false;
        }
    }
    // 3. Square-only
    $show = !empty($_POST['show_imported']);
    foreach ($sqOnly as $id => $o) {
        if (!empty($_POST['import'][$id])) {
            sq_apply_item($o, [], null);
            $k = count($PRODUCTS) - 1;
            $PRODUCTS[$k]['visible'] = $show;
            $done['imported']++;
        }
    }
    // 4. Everything linked with a price can be bought online (untick per product to keep it enquiry-only)
    foreach ($PRODUCTS as $k => $p) {
        if ($p['square_item_id'] !== '' && $p['price'] !== null && $p['category'] !== 'Custom') { $PRODUCTS[$k]['sell_online'] = true; }
    }
    // 5. Stock from Square for everything linked
    sq_pull_inventory();
    products_save();
    sq_save_settings(['linked_at' => time(), 'catalog_time' => gmdate('Y-m-d\TH:i:s\Z', time() - 60), 'last_sync' => time(),
                      'last_sync_note' => sprintf('Matched products: %d linked, %d added to Square, %d imported from Square%s.',
                          $done['linked'], $done['pushed'], $done['imported'], $done['failed'] ? ", {$done['failed']} failed" : '')]);
    sq_log($done['failed'] ? 'error' : 'info', sq_settings()['last_sync_note']);
    sq_unlock($lock);
    flash($done['failed'] ? 'error' : 'success', sq_settings()['last_sync_note']
        . ($done['failed'] ? ' Failed items are marked on the Products page and will retry on the next sync.' : ''));
    redirect('admin/products.php');
}

function sq_price_text(array $o): string
{
    $f = sq_item_fields($o);
    return $f['price'] === null ? 'Variable price' : money($f['price']);
}

admin_header('Match products with Square', 'square');
?>
<p class="a-help">Products with the same name on the website and in Square are paired up below. Choose what to keep, then press <strong>Link products</strong> at the bottom. After this, changes on either side sync automatically.</p>
<p class="a-help"><strong>Stock counts always come from Square</strong>, since that's where sales at markets and in person are recorded.</p>

<form method="post" class="a-form">
  <?= csrf_field() ?>

  <fieldset class="a-card">
    <legend>On both (<?= count($pairs) ?>)</legend>
    <?php if (!$pairs): ?><p class="a-help">No matching names found. You can still add items to either side below.</p><?php endif; ?>
    <?php foreach ($pairs as $slug => $sqId):
        $p = $PRODUCTS[product_index($slug)];
        $o = $sqItems[$sqId];
        $sqHasPrice = sq_item_fields($o)['price'] !== null;
        $default = ($p['price'] === null && $sqHasPrice) || $p['square_item_id'] === $sqId ? 'square' : 'website'; ?>
      <div class="a-match">
        <label class="a-check"><input type="checkbox" name="link[<?= e($slug) ?>]" value="1" checked> Link</label>
        <div class="a-match-side">
          <strong><?= e($p['name']) ?></strong>
          <span>Website · <?= e(price_label($p)) ?></span>
        </div>
        <span aria-hidden="true">⇄</span>
        <div class="a-match-side">
          <strong><?= e($o['item_data']['name'] ?? '') ?></strong>
          <span>Square · <?= e(sq_price_text($o)) ?><?= count($o['item_data']['variations'] ?? []) > 1 ? ' · ' . count($o['item_data']['variations']) . ' variations (first is used)' : '' ?></span>
        </div>
        <label>Keep details from
          <select name="use[<?= e($slug) ?>]">
            <option value="square"<?= $default === 'square' ? ' selected' : '' ?>>Square</option>
            <option value="website"<?= $default === 'website' ? ' selected' : '' ?>>Website</option>
          </select>
        </label>
      </div>
    <?php endforeach; ?>
    <p class="a-help">“Details” means name, description, price, category and photo.</p>
  </fieldset>

  <fieldset class="a-card">
    <legend>Only on the website (<?= count($siteOnly) ?>)</legend>
    <?php foreach ($siteOnly as $p): ?>
      <label class="a-check"><input type="checkbox" name="push[<?= e($p['slug']) ?>]" value="1"<?= $p['visible'] ? ' checked' : '' ?>>
        Add <strong>&nbsp;<?= e($p['name']) ?>&nbsp;</strong> to Square <span class="a-muted">(<?= e(price_label($p)) ?>)</span></label>
    <?php endforeach; ?>
    <?php if (!$siteOnly): ?><p class="a-help">None.</p><?php endif; ?>
    <p class="a-help">Unticked products stay website-only (enquiry only, no online checkout). Items without a price go to Square as “variable price”.</p>
  </fieldset>

  <fieldset class="a-card">
    <legend>Only in Square (<?= count($sqOnly) ?>)</legend>
    <?php foreach ($sqOnly as $id => $o): ?>
      <label class="a-check"><input type="checkbox" name="import[<?= e($id) ?>]" value="1" checked>
        Add <strong>&nbsp;<?= e($o['item_data']['name'] ?? '') ?>&nbsp;</strong> to the website <span class="a-muted">(<?= e(sq_price_text($o)) ?>)</span></label>
    <?php endforeach; ?>
    <?php if ($sqOnly): ?>
      <label class="a-check a-sep"><input type="checkbox" name="show_imported" value="1"> Show these on the website right away (otherwise they're added hidden so you can check them first)</label>
    <?php else: ?><p class="a-help">None.</p><?php endif; ?>
  </fieldset>

  <div class="a-sticky-save"><button class="a-btn a-btn-primary" type="submit" data-confirm="Link these products with Square now?">Link products</button>
    <a class="a-btn" href="<?= e(url('admin/square.php')) ?>">Cancel</a></div>
</form>
<?php admin_footer();
