<?php
$section = ['blog' => ['Blog', 'blog'], 'news' => ['News', 'news'], 'event' => ['Events', 'events']][$p['type']];
$shareUrl = full_url($section[1] . '/' . $p['slug']);
?>
<div class="container article-wrap">
  <article class="article">
    <nav class="crumbs"><a href="<?= url('/') ?>">Home</a> <span>/</span> <a href="<?= url($section[1]) ?>"><?= $section[0] ?></a></nav>
    <span class="post-kicker"><?= $section[0] ?> · <?= e(date('j M Y', strtotime($p['published_at'] ?: $p['created_at']))) ?></span>
    <h1><?= e($p['title']) ?></h1>
    <?php if ($p['excerpt']): ?><p class="lead"><?= e($p['excerpt']) ?></p><?php endif; ?>
    <?php if ($p['type'] === 'event'): ?>
      <div class="event-box">
        <?php if ($p['event_date']): ?><span><?= icon('calendar', 18) ?> <?= e(date('l, j F Y' . (date('H:i', strtotime($p['event_date'])) !== '00:00' ? ', g:i A' : ''), strtotime($p['event_date']))) ?></span><?php endif; ?>
        <?php if ($p['event_location']): ?><span><?= icon('pin', 18) ?> <?= e($p['event_location']) ?></span><?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($p['image']): ?><img class="article-img" src="<?= e(img_url($p['image'])) ?>" alt=""><?php endif; ?>
    <div class="prose"><?= $p['content'] ?></div>
    <div class="share-row">Share:
      <a href="https://wa.me/?text=<?= rawurlencode($p['title'] . ' ' . $shareUrl) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 18) ?></a>
      <a href="https://t.me/share/url?url=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener"><?= icon('telegram', 18) ?></a>
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener"><?= icon('facebook', 18) ?></a>
      <a href="https://twitter.com/intent/tweet?url=<?= rawurlencode($shareUrl) ?>&text=<?= rawurlencode($p['title']) ?>" target="_blank" rel="noopener"><?= icon('x-social', 18) ?></a>
    </div>
  </article>
  <aside class="article-side">
    <?php if ($deals): ?><h3 class="side-h">Top deals today</h3>
      <?php foreach ($deals as $d): ?>
        <a class="mini-deal" href="<?= url('deal/' . $d['slug']) ?>"><img src="<?= e(img_url($d['image'])) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><span><strong><?= e(mb_strimwidth($d['title'], 0, 56, '…')) ?></strong><em><?= $d['price'] !== null ? inr($d['price']) : '' ?> <?php if ($d['discount']): ?><b><?= (int) $d['discount'] ?>% off</b><?php endif; ?></em></span></a>
      <?php endforeach; ?>
    <?php endif; ?>
  </aside>
</div>
<?php if ($more): ?>
<section class="section"><div class="container">
  <div class="section-head"><div><h2>More from <?= $section[0] ?></h2></div></div>
  <div class="post-grid"><?php foreach ($more as $m) partial('post-card', ['p' => $m]); ?></div>
</div></section>
<?php endif; ?>
