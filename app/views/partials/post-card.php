<?php
/** @var array $p */
$base = ['blog' => 'blog/', 'news' => 'news/', 'event' => 'events/', 'page' => 'page/'][$p['type']] ?? 'blog/';
$href = url($base . $p['slug']);
?>
<article class="post-card">
  <a class="post-media" href="<?= $href ?>">
    <?php if ($p['image']): ?><img src="<?= e(img_url($p['image'])) ?>" alt="" loading="lazy">
    <?php else: ?><span class="post-ph post-ph-<?= e($p['type']) ?>"><?= icon($p['type'] === 'event' ? 'calendar' : ($p['type'] === 'news' ? 'news' : 'file'), 34) ?></span><?php endif; ?>
    <?php if ($p['type'] === 'event' && $p['event_date']): ?><span class="date-badge"><b><?= date('d', strtotime($p['event_date'])) ?></b><?= date('M', strtotime($p['event_date'])) ?></span><?php endif; ?>
  </a>
  <div class="post-body">
    <span class="post-kicker"><?= $p['type'] === 'event' ? 'Event' : ($p['type'] === 'news' ? 'News' : 'Blog') ?> · <?= e($p['type'] === 'event' && $p['event_date'] ? date('j M Y', strtotime($p['event_date'])) : date('j M Y', strtotime($p['published_at'] ?: $p['created_at']))) ?></span>
    <h3><a href="<?= $href ?>"><?= e($p['title']) ?></a></h3>
    <p><?= e($p['excerpt'] ?: excerpt($p['content'], 130)) ?></p>
  </div>
</article>
