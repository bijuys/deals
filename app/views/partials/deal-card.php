<?php
/** @var array $d */
$s = store_of($d);
$save = ($d['mrp'] && $d['price'] !== null && $d['mrp'] > $d['price']) ? $d['mrp'] - $d['price'] : 0;
$link = url('deal/' . $d['slug']);
$soon = $d['expires_at'] && strtotime($d['expires_at']) - time() < 86400;
?>
<article class="deal-card" data-id="<?= (int) $d['id'] ?>">
  <a class="deal-media" href="<?= $link ?>" tabindex="-1">
    <img src="<?= e(img_url($d['image'])) ?>" alt="<?= e($d['title']) ?>" loading="lazy" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='<?= url('assets/img/placeholder.svg') ?>'">
    <?php if ((int) $d['discount'] > 0): ?><span class="off-badge"><?= (int) $d['discount'] ?>% OFF</span><?php endif; ?>
    <?php if ($d['is_hot']): ?><span class="hot-badge"><?= icon('fire', 13) ?> Hot</span><?php endif; ?>
  </a>
  <button class="save-btn" data-save="<?= (int) $d['id'] ?>" aria-label="Save deal" title="Save deal"><?= icon('heart', 18) ?></button>
  <div class="deal-body">
    <div class="deal-meta">
      <?php if ($s): ?><a class="store-chip" href="<?= url('store/' . $s['slug']) ?>" style="--sc:<?= e($s['color'] ?: '#334155') ?>"><?php if ($s['logo']): ?><img src="<?= e(img_url($s['logo'])) ?>" alt=""><?php endif; ?><?= e($s['name']) ?></a><?php endif; ?>
      <?php if ($d['expires_at']): ?><span class="ends<?= $soon ? ' soon' : '' ?>" data-ends="<?= e(date('c', strtotime($d['expires_at']))) ?>"><?= icon('clock', 13) ?> <span><?= e(ends_in($d['expires_at'])) ?></span></span><?php endif; ?>
    </div>
    <h3 class="deal-title"><a href="<?= $link ?>"><?= e($d['title']) ?></a></h3>
    <div class="price-row">
      <?php if ($d['price'] !== null && $d['price'] !== ''): ?><span class="price"><?= inr($d['price']) ?></span><?php endif; ?>
      <?php if ($d['mrp'] && $d['mrp'] > $d['price']): ?><span class="mrp"><?= inr($d['mrp']) ?></span><?php endif; ?>
    </div>
    <?php if ($save > 0): ?><div class="save-line">You save <?= inr($save) ?></div><?php elseif ($d['short_desc']): ?><div class="save-line muted"><?= e(mb_strimwidth($d['short_desc'], 0, 48, '…')) ?></div><?php endif; ?>
    <div class="deal-actions">
      <a class="btn btn-primary btn-sm btn-grow" href="<?= url('go/' . $d['id']) ?>" target="_blank" rel="nofollow sponsored noopener">Get Deal <?= icon('external', 15) ?></a>
      <a class="btn btn-ghost btn-sm" href="<?= $link ?>">Details</a>
    </div>
  </div>
</article>
