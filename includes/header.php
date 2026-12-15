<?php
/**
 * Shared page header.
 * Pages set before including:
 *   $page_title  (string)  — e.g. 'Shop'
 *   $page_desc   (string)  — meta description
 *   $active      (string)  — nav key: home|shop|custom|about|contact
 *   $body_class  (string, optional)
 */
if (!defined('WF_APP')) { http_response_code(403); exit; }

$name       = cfg('business_name');
$page_title = $page_title ?? '';
$full_title = $page_title ? $page_title . ' | ' . $name : $name . ' — ' . cfg('tagline') . ' | ' . cfg('region');
$page_desc  = $page_desc ?? 'Hand-forged ironwork, custom commissions and blacksmithing from ' . cfg('region') . '.';
$active     = $active ?? '';
$body_class = $body_class ?? '';
$canonical  = rtrim(cfg('site_url'), '/') . '/' . ($active === 'home' ? '' : basename($_SERVER['SCRIPT_NAME']));

$nav = [
    'home'    => ['Home', 'index.php'],
    'shop'    => ['Shop', 'shop.php'],
    'custom'  => ['Custom Work', 'custom.php'],
    'about'   => ['About', 'about.php'],
    'contact' => ['Contact', 'contact.php'],
];

$schema = [
    '@context'     => 'https://schema.org',
    '@type'        => 'LocalBusiness',
    'name'         => $name,
    'description'  => cfg('tagline') . ' — hand-forged ironwork and custom blacksmithing.',
    'url'          => cfg('site_url'),
    'logo'         => rtrim(cfg('site_url'), '/') . '/assets/img/logo-400.png',
    'image'        => rtrim(cfg('site_url'), '/') . '/assets/img/og-image.jpg',
    'foundingDate' => (string) cfg('established'),
    'areaServed'   => ['@type' => 'AdministrativeArea', 'name' => 'Ontario, Canada'],
    'address'      => ['@type' => 'PostalAddress', 'addressRegion' => 'ON', 'addressCountry' => 'CA'],
];
if (cfg('public_email')) { $schema['email'] = cfg('public_email'); }
if (cfg('phone'))        { $schema['telephone'] = cfg('phone'); }
?><!doctype html>
<html lang="en-CA">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($full_title) ?></title>
<meta name="description" content="<?= e($page_desc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta name="theme-color" content="#16130f">

<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($name) ?>">
<meta property="og:title" content="<?= e($full_title) ?>">
<meta property="og:description" content="<?= e($page_desc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e(rtrim(cfg('site_url'), '/') . '/assets/img/og-image.jpg') ?>">
<meta name="twitter:card" content="summary_large_image">

<link rel="icon" href="<?= e(url('favicon.ico')) ?>" sizes="any">
<link rel="icon" type="image/png" href="<?= e(img('favicon-32.png')) ?>" sizes="32x32">
<link rel="apple-touch-icon" href="<?= e(img('apple-touch-icon.png')) ?>">

<link rel="preload" href="<?= e(url('assets/fonts/cinzel-latin-700-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('assets/fonts/source-sans-3-latin-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</head>
<body class="<?= e($body_class) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header" id="top">
  <div class="container header-inner">
    <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="<?= e($name) ?> home">
      <img src="<?= e(img('logo-192.png')) ?>" alt="" width="56" height="56">
      <span class="brand-text">
        <span class="brand-name"><?= e($name) ?></span>
        <span class="brand-tag"><?= e(cfg('tagline')) ?></span>
      </span>
    </a>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
      <span class="nav-toggle-bar"></span><span class="nav-toggle-bar"></span><span class="nav-toggle-bar"></span>
      <span class="sr-only">Menu</span>
    </button>

    <nav class="site-nav" id="site-nav" aria-label="Main">
      <ul>
        <?php foreach ($nav as $key => [$label, $href]): ?>
          <li><a href="<?= e(url($href)) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php if (shop_open()): $cc = cart_count(); ?>
        <a class="cart-link" href="<?= e(url('cart.php')) ?>" aria-label="Cart, <?= $cc ?> item<?= $cc === 1 ? '' : 's' ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2M10 20.5a.5.5 0 1 1-1 0 .5.5 0 0 1 1 0zm8 0a.5.5 0 1 1-1 0 .5.5 0 0 1 1 0z"/></svg>
          <span class="cart-label">Cart</span><?php if ($cc): ?><span class="cart-count"><?= $cc ?></span><?php endif; ?>
        </a>
      <?php endif; ?>
      <a class="btn btn-ember btn-sm nav-cta" href="<?= e(url('custom.php#start')) ?>">Request a Commission</a>
    </nav>
  </div>
</header>

<main id="main">
