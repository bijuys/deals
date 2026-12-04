<?php
/** @var array $c */
$s = store_of($c);
?>
<article class="coupon-card<?= $c['is_exclusive'] ? ' exclusive' : '' ?>">
  <div class="coupon-left" style="--sc:<?= e($s['color'] ?? '#334155') ?>">
    <?php if ($s && $s['logo']): ?><img src="<?= e(img_url($s['logo'])) ?>" alt="<?= e($s['name']) ?>"><?php else: ?><span class="store-initial"><?= e($s['name'] ?? 'Offer') ?></span><?php endif; ?>
    <strong><?= e($c['discount_text'] ?: 'OFFER') ?></strong>
  </div>
  <div class="coupon-body">
    <div class="coupon-tags">
      <?php if ($c['is_exclusive']): ?><span class="tag tag-accent">Exclusive</span><?php endif; ?>
      <?php if ($c['is_verified']): ?><span class="tag tag-ok"><?= icon('check', 12) ?> Verified</span><?php endif; ?>
      <?php if ($c['expires_at']): ?><span class="tag"><?= icon('clock', 12) ?> <?= e(ends_in($c['expires_at'])) ?></span><?php endif; ?>
    </div>
    <h3><?= e($c['title']) ?></h3>
    <?php if ($c['description']): ?><p><?= e($c['description']) ?></p><?php endif; ?>
    <div class="coupon-action">
      <?php if ($c['code']): ?>
        <button class="code-reveal" data-code="<?= e($c['code']) ?>" data-href="<?= url('go/c/' . $c['id']) ?>"><span class="code-mask"><?= e(substr($c['code'], -3)) ?></span><span class="code-cta">Show Code</span></button>
      <?php else: ?>
        <a class="btn btn-accent btn-sm" href="<?= url('go/c/' . $c['id']) ?>" target="_blank" rel="nofollow sponsored noopener">Get Offer <?= icon('external', 15) ?></a>
      <?php endif; ?>
    </div>
  </div>
</article>
