<?php
require __DIR__ . '/_admin.php';
require_admin();

if (is_post()) {
    require_csrf();
    $saved = data_load('content') ?: [];

    if (!empty($_POST['reset']) && isset($CONTENT_DEFAULTS[$_POST['reset']])) {
        $key = (string) $_POST['reset'];
        unset($saved[$key]);
        $ok = data_save('content', $saved);
        flash($ok ? 'success' : 'error', $ok ? '"' . $CONTENT_DEFAULTS[$key]['label'] . '" was put back to the original wording.' : 'Could not save.');
        redirect('admin/text.php#f-' . $key);
    }

    $empty = [];
    foreach ($CONTENT_DEFAULTS as $key => $def) {
        if (!isset($_POST['c'][$key])) { continue; }
        $val = trim(str_replace("\r\n", "\n", (string) $_POST['c'][$key]));
        $val = function_exists('mb_substr') ? mb_substr($val, 0, 4000) : substr($val, 0, 4000);
        if ($val === '') {
            $empty[] = $def['label'];
            continue;
        }
        if ($val === $def['value']) {
            unset($saved[$key]);
        } else {
            $saved[$key] = $val;
        }
    }
    if (data_save('content', $saved)) {
        flash('success', 'Page text saved.');
        if ($empty) {
            flash('info', 'Left unchanged because they were empty: ' . implode(', ', $empty) . '.');
        }
    } else {
        flash('error', 'Could not save. Check that the data folder is writable.');
    }
    redirect('admin/text.php');
}

$pages = [];
foreach ($CONTENT as $key => $c) {
    $pages[$c['page']][$key] = $c;
}
$links = ['Home' => 'index.php', 'Shop' => 'shop.php', 'Custom Work' => 'custom.php', 'About' => 'about.php', 'Contact' => 'contact.php'];
$saved = data_load('content') ?: [];

admin_header('Page Text', 'text');
?>
<p class="a-help">Change the wording, then press <strong>Save all text</strong> at the bottom. Leave a blank line between paragraphs. Product names and descriptions are edited under <a href="<?= e(url('admin/products.php')) ?>">Products</a>.</p>

<form method="post" class="a-form">
  <?= csrf_field() ?>
  <?php foreach ($pages as $page => $fields): ?>
    <fieldset class="a-card">
      <legend><?= e($page) ?> page <?php if (isset($links[$page])): ?><a class="a-legend-link" href="<?= e(url($links[$page])) ?>" target="_blank" rel="noopener">view ↗</a><?php endif; ?></legend>
      <?php foreach ($fields as $key => $c): ?>
        <div class="a-field" id="f-<?= e($key) ?>">
          <label for="c-<?= e($key) ?>"><?= e($c['label']) ?></label>
          <textarea id="c-<?= e($key) ?>" name="c[<?= e($key) ?>]" rows="<?= $c['type'] === 'line' ? 2 : max(3, min(12, (int) ceil(strlen($c['value']) / 90) + substr_count($c['value'], "\n"))) ?>"><?= e($c['value']) ?></textarea>
          <div class="a-field-foot">
            <?php if ($c['help']): ?><small><?= e($c['help']) ?></small><?php endif; ?>
            <?php if (isset($saved[$key])): ?>
              <button class="a-link" type="submit" name="reset" value="<?= e($key) ?>" data-confirm="Put this back to the original wording?">Restore original</button>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </fieldset>
  <?php endforeach; ?>
  <div class="a-sticky-save"><button class="a-btn a-btn-primary" type="submit">Save all text</button></div>
</form>
<?php admin_footer();
