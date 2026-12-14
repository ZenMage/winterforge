<?php
require __DIR__ . '/_admin.php';

if (!admin_configured()) {
    redirect('admin/setup.php');
}
if (admin_logged_in()) {
    redirect('admin/index.php');
}

$error = '';
if (is_post()) {
    require_csrf();
    $wait = login_locked();
    if ($wait) {
        $error = 'Too many wrong passwords. Try again in ' . ceil($wait / 60) . ' minutes.';
    } else {
        $admin = data_load('admin');
        $pw    = (string) ($_POST['password'] ?? '');
        if ($admin && password_verify($pw, $admin['password_hash'])) {
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                $admin['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
                data_save('admin', $admin);
            }
            login_succeeded();
            admin_login();
            redirect('admin/index.php');
        }
        login_failed();
        usleep(400000);
        $error = 'That password isn\'t right.';
    }
}

admin_header('Log in');
?>
<div class="a-card a-narrow">
  <?php if ($error): ?><div class="a-alert a-alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="a-form">
    <?= csrf_field() ?>
    <label>Password<input type="password" name="password" required autofocus autocomplete="current-password"></label>
    <button class="a-btn a-btn-primary" type="submit">Log in</button>
  </form>
  <p class="a-help">Forgot it? In cPanel File Manager, delete <code>data/admin.json</code>, then visit this page again to set a new password.</p>
</div>
<?php admin_footer();
