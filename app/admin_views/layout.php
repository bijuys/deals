<?php
$u = current_user();
$pending = (int) val("SELECT COUNT(*) FROM deals WHERE status='pending'");
$unread = (int) val('SELECT COUNT(*) FROM messages WHERE is_read=0');
$cur = request_path();
$nav = [
    'Overview' => [['', 'Dashboard', 'home', 0]],
    'Deals & offers' => [['c/deals', 'Deals', 'tag', $pending], ['import', 'Import deals', 'download', 0], ['c/coupons', 'Coupons & offers', 'gift', 0], ['c/categories', 'Categories', 'grid', 0], ['c/stores', 'Stores & affiliate', 'store', 0], ['c/slides', 'Hero slider', 'image', 0]],
    'Content' => [['c/blog', 'Blog', 'file', 0], ['c/news', 'News', 'news', 0], ['c/events', 'Events', 'calendar', 0], ['c/pages', 'Pages', 'file', 0], ['c/menus', 'Menus', 'menu', 0]],
    'Audience' => [['c/messages', 'Messages', 'inbox', $unread], ['c/subscribers', 'Subscribers', 'mail', 0]],
];
if (is_admin()) $nav['System'] = [['settings', 'Settings & theme', 'settings', 0], ['c/feeds', 'Auto-import feeds', 'rss', 0], ['c/users', 'Admin users', 'user', 0]];
$isActive = function (string $p) use ($cur) { $full = '/admin' . ($p ? '/' . $p : ''); return $p === '' ? $cur === '/admin' : ($cur === $full || str_starts_with($cur, $full . '/')); };
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title ?? 'Admin') ?> · <?= e(setting('site_name')) ?> admin</title>
<link rel="icon" href="<?= url('assets/img/favicon.svg') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<style>:root{--primary:<?= e(setting('color_primary')) ?>;--accent:<?= e(setting('color_accent')) ?>}</style>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <a class="sb-brand" href="<?= admin_url() ?>"><span class="sb-mark"><?= icon('tag', 20) ?></span><span><?= e(setting('site_name')) ?><small>Admin</small></span></a>
  <nav>
    <?php foreach ($nav as $group => $items): ?>
      <div class="sb-group"><?= e($group) ?></div>
      <?php foreach ($items as [$p, $label, $ic, $badge]): ?>
        <a href="<?= admin_url($p) ?>" class="<?= $isActive($p) ? 'active' : '' ?>"><?= icon($ic, 18) ?> <span><?= e($label) ?></span><?php if ($badge): ?><b class="sb-badge"><?= $badge ?></b><?php endif; ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
</aside>
<div class="sb-overlay" data-sb-close></div>
<div class="main">
  <header class="topbar">
    <button class="icon-btn mob" data-sb-open aria-label="Menu"><?= icon('menu', 22) ?></button>
    <h1><?= e($title ?? '') ?></h1>
    <div class="tb-actions">
      <a class="btn btn-soft btn-sm" href="<?= url('/') ?>" target="_blank"><?= icon('external', 16) ?> <span class="hide-sm">View site</span></a>
      <div class="user-menu">
        <button class="user-btn"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'] ?: 'A', 0, 1))) ?></span><span class="hide-sm"><?= e($u['name']) ?></span><?= icon('chevron-down', 16) ?></button>
        <div class="user-drop">
          <a href="<?= admin_url('profile') ?>"><?= icon('user', 16) ?> My profile & password</a>
          <form method="post" action="<?= admin_url('logout') ?>"><?= csrf_field() ?><button><?= icon('logout', 16) ?> Log out</button></form>
        </div>
      </div>
    </div>
  </header>
  <div class="content">
    <?php foreach (flash() as [$t, $m]): ?><div class="alert alert-<?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
    <?= $content ?>
  </div>
</div>
<script>window.ADM={base:<?= json_encode(base_path()) ?>,csrf:<?= json_encode(csrf_token()) ?>};</script>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body></html>
