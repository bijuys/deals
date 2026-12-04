<?php $intro = ['blog' => 'Shopping guides, money-saving tips and buying advice.', 'news' => 'The latest shopping news, sale announcements and upcoming events.', 'event' => 'Upcoming sales and shopping events — mark your calendar.'][$type]; ?>
<div class="page-head">
  <div class="container">
    <nav class="crumbs"><a href="<?= url('/') ?>">Home</a> <span>/</span> <?= e($title) ?></nav>
    <h1><?= e($title) ?></h1>
    <p><?= e($intro) ?></p>
    <?php if ($type !== 'blog'): ?>
    <div class="chip-row tight">
      <a class="chip<?= $type === 'news' ? ' active' : '' ?>" href="<?= url('news') ?>">News</a>
      <a class="chip<?= $type === 'event' ? ' active' : '' ?>" href="<?= url('events') ?>">Events</a>
    </div>
    <?php endif; ?>
  </div>
</div>
<div class="container section-tight">
  <?php if (!empty($events)): ?>
    <h2 class="block-h"><?= icon('calendar', 20) ?> Upcoming events</h2>
    <div class="post-grid four"><?php foreach ($events as $p) partial('post-card', ['p' => $p]); ?></div>
    <h2 class="block-h"><?= icon('news', 20) ?> Latest news</h2>
  <?php endif; ?>
  <?php if ($posts): ?>
    <div class="post-grid"><?php foreach ($posts as $p) partial('post-card', ['p' => $p]); ?></div>
    <?php if ($pg) partial('pager', ['pg' => $pg]); ?>
  <?php else: ?>
    <div class="empty"><div class="empty-ic"><?= icon('file', 34) ?></div><h3>Nothing here yet</h3><p>Check back soon.</p></div>
  <?php endif; ?>
  <?php if (!empty($past)): ?>
    <h2 class="block-h"><?= icon('clock', 20) ?> Past events</h2>
    <div class="post-grid four muted-cards"><?php foreach ($past as $p) partial('post-card', ['p' => $p]); ?></div>
  <?php endif; ?>
</div>
