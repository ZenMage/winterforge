<?php
/**
 * Shared code for the admin panel.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

const ADMIN_IDLE_TIMEOUT = 7200;   // seconds of inactivity before you're logged out
const LOGIN_MAX_FAILS    = 5;
const LOGIN_LOCK_SECONDS = 900;

/* ---------------------------------------------------------------------------
 * Auth
 * ------------------------------------------------------------------------- */

function admin_configured(): bool
{
    $a = data_load('admin');
    return !empty($a['password_hash']);
}

function admin_logged_in(): bool
{
    if (empty($_SESSION['admin_at'])) {
        return false;
    }
    if (time() - (int) ($_SESSION['admin_last'] ?? 0) > ADMIN_IDLE_TIMEOUT) {
        unset($_SESSION['admin_at'], $_SESSION['admin_last']);
        return false;
    }
    $_SESSION['admin_last'] = time();
    return true;
}

function require_admin(): void
{
    if (!admin_configured()) {
        redirect('admin/setup.php');
    }
    if (!admin_logged_in()) {
        redirect('admin/login.php');
    }
}

function admin_login(): void
{
    session_regenerate_id(true);
    $_SESSION['admin_at']   = time();
    $_SESSION['admin_last'] = time();
    unset($_SESSION['csrf']);
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/** Seconds remaining on a lockout for this IP, or 0. */
function login_locked(): int
{
    $all = data_load('login-attempts') ?: [];
    $rec = $all[client_ip()] ?? null;
    if ($rec && !empty($rec['until']) && $rec['until'] > time()) {
        return (int) $rec['until'] - time();
    }
    return 0;
}

function login_failed(): void
{
    $all = data_load('login-attempts') ?: [];
    $ip  = client_ip();
    // forget stale records
    foreach ($all as $k => $r) {
        if (($r['last'] ?? 0) < time() - 86400) { unset($all[$k]); }
    }
    $rec = $all[$ip] ?? ['count' => 0];
    if (!empty($rec['until']) && $rec['until'] <= time()) {
        $rec = ['count' => 0];
    }
    $rec['count'] = ($rec['count'] ?? 0) + 1;
    $rec['last']  = time();
    if ($rec['count'] >= LOGIN_MAX_FAILS) {
        $rec['until'] = time() + LOGIN_LOCK_SECONDS;
    }
    $all[$ip] = $rec;
    data_save('login-attempts', $all);
}

function login_succeeded(): void
{
    $all = data_load('login-attempts') ?: [];
    unset($all[client_ip()]);
    data_save('login-attempts', $all);
}

/* ---------------------------------------------------------------------------
 * Requests, redirects, messages
 * ------------------------------------------------------------------------- */

function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/** Stop unless the POST carries a valid CSRF token. */
function require_csrf(): void
{
    if (!csrf_check($_POST['csrf'] ?? null)) {
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('error', 'That upload was too big for the server (limit ' . upload_limit_text() . '). Try a smaller photo.');
        } else {
            flash('error', 'Your session expired. Please try again.');
        }
        redirect(ltrim(substr($_SERVER['SCRIPT_NAME'], strlen(base_path()) - 1), '/'));
    }
}

function flash(string $type, string $msg): void
{
    $_SESSION['admin_flash'][] = [$type, $msg];
}

function post_str(string $key, int $max = 5000): string
{
    $v = trim((string) ($_POST[$key] ?? ''));
    $v = str_replace("\r\n", "\n", $v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    if (function_exists('iconv')) {
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        if ($t !== false) { $s = $t; }
    }
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim($s, '-');
    return $s !== '' ? substr($s, 0, 60) : 'item';
}

/* ---------------------------------------------------------------------------
 * Image uploads
 * ------------------------------------------------------------------------- */

function upload_limit_text(): string
{
    $toBytes = function ($v) {
        $v = trim((string) $v);
        $n = (float) $v;
        switch (strtolower(substr($v, -1))) {
            case 'g': $n *= 1024;
            // fall through
            case 'm': $n *= 1024;
            // fall through
            case 'k': $n *= 1024;
        }
        return (int) $n;
    };
    $b = min($toBytes(ini_get('upload_max_filesize')), $toBytes(ini_get('post_max_size')));
    return $b > 0 ? round($b / 1048576) . ' MB' : 'the server limit';
}

/**
 * Save an uploaded photo under uploads/<subdir>/, resized to at most $maxW wide.
 * Returns the site-root-relative path, or null with $error set.
 */
function save_uploaded_image(array $file, string $subdir, int $maxW, ?string &$error = null): ?string
{
    $error = null;
    $code  = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        $error = 'That photo is too big for the server (limit ' . upload_limit_text() . '). Try a smaller photo.';
        return null;
    }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        $error = 'The upload didn\'t complete. Please try again.';
        return null;
    }

    $info  = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    if (defined('IMAGETYPE_WEBP')) { $types[IMAGETYPE_WEBP] = 'webp'; }
    if (!$info || !isset($types[$info[2]])) {
        $error = 'Please upload a JPG, PNG or WebP photo. (On iPhone, set Camera → Formats → "Most Compatible" or share the photo as JPEG.)';
        return null;
    }

    $dir = UPLOAD_DIR . '/' . $subdir;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        $error = 'Could not create the uploads folder on the server.';
        return null;
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6));

    // Re-encode with GD when available: strips metadata (incl. GPS), fixes rotation, resizes.
    if (function_exists('imagecreatetruecolor')) {
        @ini_set('memory_limit', '512M');
        $src = null;
        switch ($info[2]) {
            case IMAGETYPE_JPEG: $src = @imagecreatefromjpeg($file['tmp_name']); break;
            case IMAGETYPE_PNG:  $src = @imagecreatefrompng($file['tmp_name']); break;
            default:             $src = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : null;
        }
        if ($src) {
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($file['tmp_name']);
                $o = (int) ($exif['Orientation'] ?? 1);
                if ($o === 3) { $src = imagerotate($src, 180, 0); }
                elseif ($o === 6) { $src = imagerotate($src, -90, 0); }
                elseif ($o === 8) { $src = imagerotate($src, 90, 0); }
            }
            $w = imagesx($src);
            $h = imagesy($src);
            $nw = min($w, $maxW);
            $nh = (int) round($h * $nw / $w);
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 22, 19, 16));   // dark backdrop for transparent PNGs
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imageinterlace($dst, true);
            $rel = 'uploads/' . $subdir . '/' . $name . '.jpg';
            $ok  = imagejpeg($dst, SITE_ROOT . '/' . $rel, 84);
            imagedestroy($src);
            imagedestroy($dst);
            if ($ok) {
                return $rel;
            }
        }
    }

    // Fallback: keep the original file.
    $rel = 'uploads/' . $subdir . '/' . $name . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], SITE_ROOT . '/' . $rel)) {
        $error = 'Could not save the photo on the server.';
        return null;
    }
    return $rel;
}

/** Delete a previously uploaded file (never touches built-in assets). */
function delete_upload(?string $rel): void
{
    if (!$rel || strpos($rel, 'uploads/') !== 0) {
        return;
    }
    $path = realpath(SITE_ROOT . '/' . $rel);
    $root = realpath(UPLOAD_DIR);
    if ($path && $root && strpos($path, $root . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
        @unlink($path);
    }
}

/* ---------------------------------------------------------------------------
 * Layout
 * ------------------------------------------------------------------------- */

function admin_header(string $title, string $active = ''): void
{
    $nav = [
        'dashboard' => ['Dashboard', 'admin/index.php'],
        'products'  => ['Products', 'admin/products.php'],
        'text'      => ['Page Text', 'admin/text.php'],
        'photos'    => ['Site Photos', 'admin/photos.php'],
        'settings'  => ['Settings', 'admin/settings.php'],
    ];
    $logged = !empty($_SESSION['admin_at']);
    ?><!doctype html>
<html lang="en-CA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · <?= e(cfg('business_name')) ?> Admin</title>
<link rel="icon" type="image/png" href="<?= e(img('favicon-32.png')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin">
<header class="a-top">
  <a class="a-brand" href="<?= e(url('admin/index.php')) ?>">
    <img src="<?= e(img('logo-192.png')) ?>" alt="" width="36" height="36">
    <span><?= e(cfg('business_name')) ?> <small>Admin</small></span>
  </a>
  <?php if ($logged): ?>
  <nav class="a-nav" aria-label="Admin">
    <?php foreach ($nav as $key => [$label, $href]): ?>
      <a href="<?= e(url($href)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="a-top-right">
    <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">View site ↗</a>
    <form method="post" action="<?= e(url('admin/logout.php')) ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button type="submit" class="a-link">Log out</button>
    </form>
  </div>
  <?php endif; ?>
</header>
<main class="a-main">
  <h1><?= e($title) ?></h1>
  <?php foreach ($_SESSION['admin_flash'] ?? [] as [$type, $msg]): ?>
    <div class="a-alert a-alert-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
  <?php endforeach; unset($_SESSION['admin_flash']); ?>
<?php
}

function admin_footer(): void
{
    ?>
</main>
<script>
// Preview a chosen photo, and shrink big phone photos in the browser before upload
// (keeps uploads under the host's size limit and converts iPhone HEIC to JPEG where the browser can read it).
(function () {
  var MAX_SIDE = 2400, MAX_BYTES = 1.5 * 1024 * 1024;
  function shrink(input, file) {
    if (!window.createImageBitmap || !window.DataTransfer) return Promise.resolve();
    var ok = /^image\/(jpeg|png|webp)$/.test(file.type);
    if (ok && file.size <= MAX_BYTES) return Promise.resolve();
    return createImageBitmap(file).then(function (bmp) {
      // Try progressively smaller/lighter versions until it fits.
      var tries = [[1, .88], [1, .78], [.8, .75], [.6, .72], [.45, .7]];
      function attempt(i) {
        var s = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height)) * tries[i][0];
        var c = document.createElement('canvas');
        c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
        c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
        return new Promise(function (res) { c.toBlob(res, 'image/jpeg', tries[i][1]); }).then(function (blob) {
          return (blob && blob.size > MAX_BYTES && i < tries.length - 1) ? attempt(i + 1) : blob;
        });
      }
      return attempt(0);
    }).then(function (blob) {
      if (!blob) return;
      var dt = new DataTransfer();
      dt.items.add(new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
      input.files = dt.files;
    }).catch(function () { /* browser can't read it: upload as-is and let the server explain */ });
  }
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      var form = input.form, btns = form ? form.querySelectorAll('button[type=submit]') : [];
      btns.forEach(function (b) { b.disabled = true; });
      shrink(input, file).then(function () {
        var img = document.getElementById(input.getAttribute('data-preview'));
        if (img && input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.hidden = false; }
        btns.forEach(function (b) { b.disabled = false; });
      });
    });
  });
})();
// Confirm destructive buttons
document.querySelectorAll('[data-confirm]').forEach(function (el) {
  el.addEventListener('click', function (e) { if (!window.confirm(el.getAttribute('data-confirm'))) e.preventDefault(); });
});
</script>
</body>
</html>
<?php
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
