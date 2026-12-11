<?php
require __DIR__ . '/includes/bootstrap.php';

$page_title = 'Contact';
$page_desc  = 'Contact Winterforge about hand-forged ironwork, shop orders or a custom commission in Ontario, Canada.';
$active     = 'contact';

$types = [
    'general' => 'General question',
    'order'   => 'Order a shop item',
    'custom'  => 'Custom commission',
    'repair'  => 'Repair / restoration',
];
$budgets = ['', 'Under $100', '$100 – $250', '$250 – $500', '$500 – $1,000', 'Over $1,000', 'Not sure yet'];

$product_names = [];
foreach ($PRODUCTS as $p) { $product_names[$p['slug']] = $p['name']; }

$errors = [];
$old    = [
    'name' => '', 'email' => '', 'phone' => '', 'type' => 'general',
    'item' => '', 'budget' => '', 'message' => '',
];

// Pre-fill from links like contact.php?item=wall-hooks or ?type=custom
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $item = (string) ($_GET['item'] ?? '');
    if (isset($product_names[$item])) {
        $old['item'] = $item;
        $old['type'] = $item === 'custom' ? 'custom' : 'order';
    }
    $type = (string) ($_GET['type'] ?? '');
    if (isset($types[$type])) { $old['type'] = $type; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    // Spam checks: hidden honeypot field + minimum time on page
    $honeypot  = trim((string) ($_POST['website'] ?? ''));
    $started   = (int) ($_SESSION['form_started'] ?? 0);
    $too_fast  = $started && (time() - $started) < 3;

    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors['form'] = 'Your session expired. Please send the form again.';
    } elseif ($honeypot !== '' || $too_fast) {
        // Quietly pretend it worked so bots don't learn anything.
        $_SESSION['flash'] = 'sent';
        header('Location: ' . url('contact.php') . '#form', true, 303);
        exit;
    }

    if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
        $errors['name'] = 'Please enter your name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 200) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($old['phone'] !== '' && !preg_match('/^[0-9 +().\-x]{7,25}$/i', $old['phone'])) {
        $errors['phone'] = 'Please check the phone number.';
    }
    if (!isset($types[$old['type']])) { $old['type'] = 'general'; }
    if ($old['item'] !== '' && !isset($product_names[$old['item']])) { $old['item'] = ''; }
    if (!in_array($old['budget'], $budgets, true)) { $old['budget'] = ''; }
    if (mb_strlen($old['message']) < 10) {
        $errors['message'] = 'Please tell me a little more (at least a sentence).';
    } elseif (mb_strlen($old['message']) > 5000) {
        $errors['message'] = 'That message is a bit long. Please keep it under 5,000 characters.';
    }

    if (!$errors) {
        $clean = function (string $s): string { return str_replace(["\r", "\n"], ' ', $s); };

        $subject = 'Website enquiry: ' . $types[$old['type']] . ' — ' . $clean($old['name']);
        $lines = [
            'New enquiry from the ' . cfg('business_name') . ' website',
            str_repeat('-', 48),
            'Name:    ' . $old['name'],
            'Email:   ' . $old['email'],
            'Phone:   ' . ($old['phone'] ?: '—'),
            'Type:    ' . $types[$old['type']],
            'Item:    ' . ($old['item'] ? $product_names[$old['item']] : '—'),
            'Budget:  ' . ($old['budget'] ?: '—'),
            str_repeat('-', 48),
            '',
            $old['message'],
            '',
            str_repeat('-', 48),
            'Sent ' . date('Y-m-d H:i T') . ' from ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown IP'),
        ];
        $body = implode("\r\n", $lines);

        $from    = cfg('mail_from');
        $headers = [
            'From: ' . cfg('business_name') . ' Website <' . $from . '>',
            'Reply-To: ' . $clean($old['name']) . ' <' . $clean($old['email']) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];

        $sent = @mail(
            cfg('contact_to'),
            '=?UTF-8?B?' . base64_encode($subject) . '?=',
            $body,
            implode("\r\n", $headers),
            '-f' . $from
        );

        if ($sent) {
            unset($_SESSION['form_started']);
            $_SESSION['flash'] = 'sent';
            header('Location: ' . url('contact.php') . '#form', true, 303);
            exit;
        }
        $errors['form'] = 'Sorry, the message could not be sent right now. Please email '
            . cfg('public_email') . ' directly.';
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$_SESSION['form_started'] = time();

/** Helpers for the form markup */
$err = function (string $field) use ($errors): string {
    return isset($errors[$field])
        ? '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>'
        : '';
};
$aria = function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . e($field) . '-error"' : '';
};

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero page-hero-sm" style="--hero-bg:url('<?= e(img('workshop-table.jpg')) ?>')">
  <div class="container">
    <p class="eyebrow">Orders · Commissions · Questions</p>
    <h1>Contact the Forge</h1>
  </div>
</section>

<section class="section" id="form">
  <div class="container contact-grid">
    <div class="contact-info">
      <h2>Let's talk iron</h2>
      <p>Whether you're ordering from the shop, planning a custom piece or just have a question, send a note and I'll get back to you, usually within a couple of days. I'm often at the anvil.</p>
      <ul class="info-list">
        <?php if (cfg('public_email')): ?>
          <li><span class="info-label">Email</span><a href="mailto:<?= e(cfg('public_email')) ?>"><?= e(cfg('public_email')) ?></a></li>
        <?php endif; ?>
        <?php if (cfg('phone')): ?>
          <li><span class="info-label">Phone</span><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', cfg('phone'))) ?>"><?= e(cfg('phone')) ?></a></li>
        <?php endif; ?>
        <li><span class="info-label">Location</span><?= e(cfg('region')) ?></li>
        <li><span class="info-label">Delivery</span><?= e(cfg('shipping_note')) ?></li>
      </ul>
      <p class="muted small">For custom work, photos and measurements help a lot. Mention them in your message and I'll reply with an email address you can send them to.</p>
    </div>

    <div class="plaque form-card">
      <?php if ($flash === 'sent'): ?>
        <div class="alert alert-success" role="status">
          <?= snowflake('flake') ?>
          <div><strong>Thank you, your message is on its way.</strong><br>I'll be in touch soon.</div>
        </div>
      <?php endif; ?>
      <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
      <?php elseif ($errors): ?>
        <div class="alert alert-error" role="alert">Please fix the highlighted fields below.</div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('contact.php')) ?>#form" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="hp" aria-hidden="true">
          <label for="website">Leave this empty</label>
          <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="field-row">
          <div class="field">
            <label for="name">Name <span class="req">*</span></label>
            <input type="text" id="name" name="name" required maxlength="100" autocomplete="name" value="<?= e($old['name']) ?>"<?= $aria('name') ?>>
            <?= $err('name') ?>
          </div>
          <div class="field">
            <label for="email">Email <span class="req">*</span></label>
            <input type="email" id="email" name="email" required maxlength="200" autocomplete="email" value="<?= e($old['email']) ?>"<?= $aria('email') ?>>
            <?= $err('email') ?>
          </div>
        </div>

        <div class="field-row">
          <div class="field">
            <label for="phone">Phone <span class="opt">(optional)</span></label>
            <input type="tel" id="phone" name="phone" maxlength="25" autocomplete="tel" value="<?= e($old['phone']) ?>"<?= $aria('phone') ?>>
            <?= $err('phone') ?>
          </div>
          <div class="field">
            <label for="type">What's this about?</label>
            <select id="type" name="type">
              <?php foreach ($types as $k => $label): ?>
                <option value="<?= e($k) ?>"<?= $old['type'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="field-row">
          <div class="field">
            <label for="item">Shop item <span class="opt">(optional)</span></label>
            <select id="item" name="item">
              <option value="">—</option>
              <?php foreach ($product_names as $slug => $pname): ?>
                <option value="<?= e($slug) ?>"<?= $old['item'] === $slug ? ' selected' : '' ?>><?= e($pname) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="budget">Budget <span class="opt">(optional)</span></label>
            <select id="budget" name="budget">
              <?php foreach ($budgets as $b): ?>
                <option value="<?= e($b) ?>"<?= $old['budget'] === $b ? ' selected' : '' ?>><?= $b === '' ? '—' : e($b) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="message">Message <span class="req">*</span></label>
          <textarea id="message" name="message" rows="7" required maxlength="5000"
                    placeholder="What would you like made? Sizes, finish, quantity, deadline…"<?= $aria('message') ?>><?= e($old['message']) ?></textarea>
          <?= $err('message') ?>
        </div>

        <button class="btn btn-ember btn-block" type="submit">Send Message</button>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
