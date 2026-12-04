<?php
$siteName = setting('site_name', 'DealsIndia');
$pageTitle = isset($title) && empty($is_home) ? $title . ' | ' . $siteName : setting('meta_title', $siteName);
$metaDesc = !empty($meta_desc) ? $meta_desc : setting('meta_description', '');
$font = setting('font_family', 'Plus Jakarta Sans');
$fontUrl = 'https://fonts.googleapis.com/css2?family=' . str_replace(' ', '+', $font) . ':wght@400;500;600;700;800&display=swap';
$radius = (int) setting('radius', '16');
$cats = active_categories();
$q = $_GET['q'] ?? '';
$nameParts = preg_split('/(?<=[a-z])(?=[A-Z])/', $siteName, 2);
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e(mb_substr($metaDesc, 0, 300)) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($title ?? $siteName) ?>">
<meta property="og:description" content="<?= e(mb_substr($metaDesc, 0, 300)) ?>">
<?php if (!empty($og_image)): ?><meta property="og:image" content="<?= e(preg_match('~^https?://~', $og_image) ? $og_image : full_url(ltrim(substr($og_image, strlen(base_path())), '/'))) ?>"><?php endif; ?>
<meta name="theme-color" content="<?= e(setting('color_primary')) ?>">
<link rel="icon" href="<?= e(setting('favicon') ? img_url(setting('favicon')) : url('assets/img/favicon.svg')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= e($fontUrl) ?>">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<style>:root{--primary:<?= e(setting('color_primary')) ?>;--accent:<?= e(setting('color_accent')) ?>;--success:<?= e(setting('color_success')) ?>;--bg:<?= e(setting('color_bg')) ?>;--text:<?= e(setting('color_text')) ?>;--header-bg:<?= e(setting('color_header_bg')) ?>;--footer-bg:<?= e(setting('color_footer_bg')) ?>;--radius:<?= $radius ?>px;--font:'<?= e($font) ?>',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}<?= setting('custom_css') ?></style>
<?= setting('head_code') ?>
<?= setting('analytics_code') ?>
</head>
<body>
<?php if (setting('announcement')): ?>
<div class="announce"><div class="container">
  <?php if (setting('announcement_link')): ?><a href="<?= e(menu_href(setting('announcement_link'))) ?>"><?= e(setting('announcement')) ?> <?= icon('arrow-right', 14) ?></a>
  <?php else: ?><span><?= e(setting('announcement')) ?></span><?php endif; ?>
</div></div>
<?php endif; ?>

<header class="site-header" id="top">
  <div class="container header-main">
    <button class="icon-btn only-mobile" data-open="drawer" aria-label="Open menu"><?= icon('menu', 24) ?></button>
    <a class="brand" href="<?= url('/') ?>" aria-label="<?= e($siteName) ?> home">
      <?php if (setting('logo')): ?>
        <img src="<?= e(img_url(setting('logo'))) ?>" alt="<?= e($siteName) ?>" style="height:<?= (int) setting('logo_height', '40') ?>px">
      <?php else: ?>
        <span class="brand-mark"><?= icon('tag', 22) ?></span>
        <span class="brand-name"><?= e($nameParts[0]) ?><?php if (isset($nameParts[1])): ?><b><?= e($nameParts[1]) ?></b><?php endif; ?></span>
      <?php endif; ?>
    </a>
    <form class="search" action="<?= url('deals') ?>" method="get" role="search" autocomplete="off">
      <span class="search-ic"><?= icon('search', 19) ?></span>
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search phones, laptops, shoes, brands…" aria-label="Search deals" data-suggest>
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <div class="suggest" hidden></div>
    </form>
    <div class="header-actions">
      <a class="icon-btn saved-link" href="<?= url('saved') ?>" aria-label="Saved deals"><?= icon('heart', 22) ?><span class="badge-count" data-saved-count hidden>0</span></a>
      <?php if (setting('social_telegram')): ?><a class="btn btn-tg hide-mobile" href="<?= e(setting('social_telegram')) ?>" target="_blank" rel="noopener"><?= icon('telegram', 18) ?> Join Telegram</a><?php endif; ?>
    </div>
  </div>
  <nav class="main-nav hide-mobile" aria-label="Main">
    <div class="container nav-inner">
      <div class="nav-cats">
        <button class="nav-cats-btn"><?= icon('grid', 18) ?> Categories <?= icon('chevron-down', 16) ?></button>
        <div class="mega">
          <?php foreach ($cats as $c): ?><a href="<?= url('category/' . $c['slug']) ?>"><span class="mega-ic" style="--c:<?= e($c['color'] ?: '#64748b') ?>"><?= e($c['icon'] ?: '🏷️') ?></span><?= e($c['name']) ?></a><?php endforeach; ?>
        </div>
      </div>
      <?php foreach (menu('header') as $m): ?>
        <a href="<?= e(menu_href($m['url'])) ?>"<?= $m['new_tab'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($m['label']) ?></a>
      <?php endforeach; ?>
    </div>
  </nav>
</header>

<aside class="drawer" id="drawer" aria-hidden="true">
  <div class="drawer-panel">
    <div class="drawer-head"><strong><?= e($siteName) ?></strong><button class="icon-btn" data-close aria-label="Close menu"><?= icon('x', 22) ?></button></div>
    <nav class="drawer-nav">
      <?php foreach (menu('header') as $m): ?><a href="<?= e(menu_href($m['url'])) ?>"><?= e($m['label']) ?></a><?php endforeach; ?>
      <a href="<?= url('saved') ?>">♥ Saved deals</a>
    </nav>
    <div class="drawer-title">Categories</div>
    <div class="drawer-cats">
      <?php foreach ($cats as $c): ?><a href="<?= url('category/' . $c['slug']) ?>"><span><?= e($c['icon']) ?></span> <?= e($c['name']) ?></a><?php endforeach; ?>
    </div>
    <?php if (setting('social_telegram')): ?><a class="btn btn-tg btn-block" href="<?= e(setting('social_telegram')) ?>" target="_blank" rel="noopener"><?= icon('telegram', 18) ?> Join our Telegram</a><?php endif; ?>
  </div>
</aside>

<main id="main">
<?php foreach (flash() as [$t, $m]): ?><div class="container"><div class="alert alert-<?= e($t) ?>"><?= e($m) ?></div></div><?php endforeach; ?>
<?= $content ?>
</main>

<footer class="site-footer">
  <div class="container footer-trust">
    <div><?= icon('shield', 26) ?><div><strong>Verified deals</strong><span>Checked by real people before listing</span></div></div>
    <div><?= icon('bolt', 26) ?><div><strong>Updated all day</strong><span>Expired offers are removed automatically</span></div></div>
    <div><?= icon('store', 26) ?><div><strong>Buy from the store</strong><span>You pay the store directly — never us</span></div></div>
    <div><?= icon('gift', 26) ?><div><strong>100% free</strong><span>No sign-up, no hidden charges</span></div></div>
  </div>
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand brand-light" href="<?= url('/') ?>">
        <?php if (setting('logo_footer') || setting('logo')): ?><img src="<?= e(img_url(setting('logo_footer') ?: setting('logo'))) ?>" alt="<?= e($siteName) ?>" style="height:<?= (int) setting('logo_height', '40') ?>px">
        <?php else: ?><span class="brand-mark"><?= icon('tag', 22) ?></span><span class="brand-name"><?= e($nameParts[0]) ?><?php if (isset($nameParts[1])): ?><b><?= e($nameParts[1]) ?></b><?php endif; ?></span><?php endif; ?>
      </a>
      <p><?= e(setting('about_short')) ?></p>
      <?php if ($soc = social_links()): ?><div class="socials"><?php foreach ($soc as $s): ?><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>"><?= icon($s['icon'], 18) ?></a><?php endforeach; ?></div><?php endif; ?>
    </div>
    <?php foreach ([1, 2, 3] as $i): $items = menu('footer_' . $i); if (!$items) continue; ?>
      <div class="footer-col"><h4><?= e(setting('footer_col' . $i . '_title')) ?></h4>
        <?php foreach ($items as $m): ?><a href="<?= e(menu_href($m['url'])) ?>"<?= $m['new_tab'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e($m['label']) ?></a><?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="container footer-bottom">
    <p class="disclosure"><?= e(setting('affiliate_disclosure')) ?></p>
    <p><?= e(str_replace('{year}', date('Y'), setting('footer_copyright'))) ?><?php if (setting('contact_email')): ?> · <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a><?php endif; ?></p>
  </div>
</footer>
<button class="to-top" aria-label="Back to top" data-top><?= icon('chevron-down', 20) ?></button>
<div class="toast" role="status" aria-live="polite"></div>
<script>window.DI={base:<?= json_encode(base_path()) ?>,csrf:<?= json_encode(csrf_token()) ?>};</script>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
