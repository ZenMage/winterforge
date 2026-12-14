<?php
require __DIR__ . '/_admin.php';
require_admin();

$error = '';
if (is_post()) {
    require_csrf();
    $admin = data_load('admin');
    $cur   = (string) ($_POST['current'] ?? '');
    $pw    = (string) ($_POST['password'] ?? '');
    $pw2   = (string) ($_POST['password2'] ?? '');
    if (!$admin || !password_verify($cur, $admin['password_hash'])) {
        $error = 'Your current password isn\'t right.';
    } elseif (strlen($pw) < 10) {
        $error = 'Please choose a new password of at least 10 characters.';
    } elseif ($pw !== $pw2) {
        $error = 'The two new passwords don\'t match.';
    } else {
        $admin['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        $admin['changed'] = date('c');
        if (data_save('admin', $admin)) {
            session_regenerate_id(true);
            flash('success', 'Password changed.');
            redirect('admin/settings.php');
        }
        $error = 'Could not save. Check that the data folder is writable.';
    }
}

admin_header('Change password', 'settings');
?>
<div class="a-card a-narrow">
  <?php if ($error): ?><div class="a-alert a-alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="a-form">
    <?= csrf_field() ?>
    <label>Current password<input type="password" name="current" required autocomplete="current-password"></label>
    <label>New password <small>(at least 10 characters)</small><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
    <label>Type it again<input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
    <div class="a-actions">
      <button class="a-btn a-btn-primary" type="submit">Change password</button>
      <a class="a-btn" href="<?= e(url('admin/settings.php')) ?>">Cancel</a>
    </div>
  </form>
</div>
<?php admin_footer();
