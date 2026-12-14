<?php
/**
 * First-time setup: choose the admin password.
 * To prove you own the server, you enter a one-time code that this page writes
 * to data/setup-code.txt — only someone with cPanel File Manager access can read it.
 */
require __DIR__ . '/_admin.php';

if (admin_configured()) {
    redirect('admin/login.php');
}

$codeFile = DATA_DIR . '/setup-code.txt';
if (!is_file($codeFile)) {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 12; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    if (!is_dir(DATA_DIR)) { @mkdir(DATA_DIR, 0755, true); }
    @file_put_contents($codeFile, $code . "\n");
}
$writable = is_file($codeFile);

$error = '';
if (is_post() && $writable) {
    require_csrf();
    if (login_locked()) {
        $error = 'Too many attempts. Please wait 15 minutes and try again.';
    } else {
        $given = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['code'] ?? '')));
        $real  = strtoupper(trim((string) file_get_contents($codeFile)));
        $pw    = (string) ($_POST['password'] ?? '');
        $pw2   = (string) ($_POST['password2'] ?? '');
        if (!hash_equals($real, $given)) {
            login_failed();
            $error = 'That setup code doesn\'t match. Check data/setup-code.txt again.';
        } elseif (strlen($pw) < 10) {
            $error = 'Please choose a password of at least 10 characters.';
        } elseif ($pw !== $pw2) {
            $error = 'The two passwords don\'t match.';
        } elseif (!data_save('admin', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'created' => date('c')])) {
            $error = 'Could not save to the data folder. Check that it exists and is writable.';
        } else {
            @unlink($codeFile);
            login_succeeded();
            admin_login();
            flash('success', 'Your admin password is set. Welcome!');
            redirect('admin/index.php');
        }
    }
}

admin_header('Set up your admin');
?>
<div class="a-card a-narrow">
  <?php if (!$writable): ?>
    <div class="a-alert a-alert-error">The site can't write to its <code>data</code> folder. In cPanel File Manager, create a folder named <code>data</code> next to <code>index.php</code>, then reload this page.</div>
  <?php else: ?>
    <p>Choose the password you'll use to manage the site.</p>
    <p class="a-help">To prove you own the site, open <strong>cPanel → File Manager</strong>, go to the site's folder (usually <code>public_html</code>), open <code>data</code>, and view the file <code>setup-code.txt</code>. Type that code below. The file is deleted once setup is done.</p>
    <?php if ($error): ?><div class="a-alert a-alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="a-form">
      <?= csrf_field() ?>
      <label>Setup code<input type="text" name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false"></label>
      <label>New password <small>(at least 10 characters)</small><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
      <label>Type it again<input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
      <button class="a-btn a-btn-primary" type="submit">Save password</button>
    </form>
  <?php endif; ?>
</div>
<?php admin_footer();
