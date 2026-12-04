<?php
$save = ($d['mrp'] && $d['price'] !== null && $d['mrp'] > $d['price']) ? $d['mrp'] - $d['price'] : 0;
$gallery = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string) $d['gallery']))));
$images = array_values(array_unique(array_merge(array_filter([$d['image']]), $gallery)));
$features = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string) $d['features']))));
$shareUrl = full_url('deal/' . $d['slug']);
$shareText = $d['title'] . ($d['price'] !== null ? ' at ' . inr($d['price']) : '') . ($d['discount'] ? ' (' . $d['discount'] . '% off)' : '');
$storeName = $store['name'] ?? 'the store';
?>
<div class="container">
  <nav class="crumbs crumbs-pad"><a href="<?= url('/') ?>">Home</a> <span>/</span>
    <?php if ($category): ?><a href="<?= url('category/' . $category['slug']) ?>"><?= e($category['name']) ?></a> <span>/</span><?php endif; ?>
    <span class="crumb-current"><?= e(mb_strimwidth($d['title'], 0, 60, '…')) ?></span></nav>

  <?php if ($expired): ?>
  <div class="alert alert-warn"><?= icon('clock', 18) ?> This deal has ended. The price may have changed — check the similar deals below.</div>
  <?php endif; ?>

  <div class="deal-detail">
    <div class="gallery" data-gallery>
      <div class="gallery-main">
        <img src="<?= e(img_url($images[0] ?? '')) ?>" alt="<?= e($d['title']) ?>" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='<?= url('assets/img/placeholder.svg') ?>'">
        <?php if ($d['discount'] > 0): ?><span class="off-badge big"><?= (int) $d['discount'] ?>% OFF</span><?php endif; ?>
      </div>
      <?php if (count($images) > 1): ?>
      <div class="thumbs"><?php foreach ($images as $i => $im): ?><button class="<?= $i === 0 ? 'active' : '' ?>" data-src="<?= e(img_url($im)) ?>"><img src="<?= e(img_url($im)) ?>" alt="" referrerpolicy="no-referrer"></button><?php endforeach; ?></div>
      <?php endif; ?>
    </div>

    <div class="deal-info">
      <div class="deal-meta">
        <?php if ($store): ?><a class="store-chip lg" href="<?= url('store/' . $store['slug']) ?>" style="--sc:<?= e($store['color']) ?>"><?php if ($store['logo']): ?><img src="<?= e(img_url($store['logo'])) ?>" alt=""><?php endif; ?><?= e($store['name']) ?></a><?php endif; ?>
        <?php if ($d['is_hot']): ?><span class="tag tag-hot"><?= icon('fire', 13) ?> Hot deal</span><?php endif; ?>
        <?php if ($d['rating']): ?><span class="tag"><?= icon('star', 13) ?> <?= e($d['rating']) ?></span><?php endif; ?>
      </div>
      <h1 class="deal-h1"><?= e($d['title']) ?></h1>
      <?php if ($d['short_desc']): ?><p class="lead"><?= e($d['short_desc']) ?></p><?php endif; ?>

      <div class="price-box">
        <div class="price-row lg">
          <?php if ($d['price'] !== null): ?><span class="price"><?= inr($d['price']) ?></span><?php endif; ?>
          <?php if ($d['mrp'] && $d['mrp'] > $d['price']): ?><span class="mrp">M.R.P. <?= inr($d['mrp']) ?></span><?php endif; ?>
          <?php if ($d['discount'] > 0): ?><span class="pct"><?= (int) $d['discount'] ?>% off</span><?php endif; ?>
        </div>
        <?php if ($save > 0): ?><div class="save-line big">You save <?= inr($save) ?></div><?php endif; ?>
        <?php if ($d['expires_at'] && !$expired): ?><div class="countdown" data-countdown="<?= e(date('c', strtotime($d['expires_at']))) ?>"><?= icon('clock', 16) ?> Offer ends in <b>—</b></div><?php endif; ?>

        <?php if ($d['coupon_code']): ?>
        <div class="coupon-inline">
          <span>Use coupon code</span>
          <button class="code-box" data-copy="<?= e($d['coupon_code']) ?>"><code><?= e($d['coupon_code']) ?></code> <?= icon('copy', 16) ?> <em>Copy</em></button>
        </div>
        <?php endif; ?>

        <a class="btn btn-primary btn-lg btn-block<?= $expired ? ' btn-muted' : '' ?>" href="<?= url('go/' . $d['id']) ?>" target="_blank" rel="nofollow sponsored noopener">
          <?= $expired ? 'Check current price at ' : 'Get this deal on ' ?><?= e($storeName) ?> <?= icon('external', 18) ?>
        </a>
        <div class="deal-secondary">
          <button class="btn btn-ghost btn-sm" data-save="<?= (int) $d['id'] ?>"><?= icon('heart', 16) ?> <span>Save</span></button>
          <a class="btn btn-ghost btn-sm" href="https://wa.me/?text=<?= rawurlencode($shareText . ' ' . $shareUrl) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> WhatsApp</a>
          <a class="btn btn-ghost btn-sm" href="https://t.me/share/url?url=<?= rawurlencode($shareUrl) ?>&text=<?= rawurlencode($shareText) ?>" target="_blank" rel="noopener"><?= icon('telegram', 16) ?> Telegram</a>
          <button class="btn btn-ghost btn-sm" data-share data-title="<?= e($shareText) ?>" data-url="<?= e($shareUrl) ?>"><?= icon('share', 16) ?> Share</button>
        </div>
      </div>

      <ul class="trust-list">
        <li><?= icon('shield', 16) ?> You buy directly from <?= e($storeName) ?> — secure checkout, their returns & warranty.</li>
        <li><?= icon('eye', 16) ?> <?= short_num($d['views']) ?> people viewed · <?= short_num($d['clicks']) ?> went to the store</li>
        <li><?= icon('refresh', 16) ?> Posted <?= e(time_ago($d['created_at'])) ?><?= $d['updated_at'] && $d['updated_at'] !== $d['created_at'] ? ' · updated ' . e(time_ago($d['updated_at'])) : '' ?></li>
      </ul>
    </div>
  </div>

  <div class="detail-cols">
    <div class="detail-main">
      <?php if ($features): ?>
      <div class="card"><h2>Highlights</h2><ul class="features"><?php foreach ($features as $ft): ?><li><?= icon('check', 16) ?> <?= e($ft) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <?php if (trim(strip_tags((string) $d['description'])) !== ''): ?>
      <div class="card prose"><h2>About this deal</h2><?= $d['description'] ?></div>
      <?php endif; ?>
      <p class="disclosure small"><?= e(setting('affiliate_disclosure')) ?></p>
    </div>
    <aside class="detail-side">
      <?php if ($coupons): ?>
        <h3 class="side-h"><?= e($storeName) ?> coupons</h3>
        <?php foreach ($coupons as $c) partial('coupon-card', ['c' => $c]); ?>
      <?php endif; ?>
      <?php if (setting('social_telegram')): ?>
      <div class="cta-card"><?= icon('telegram', 28) ?><h3>Get deals like this instantly</h3><p>Join our Telegram channel for real-time price drops.</p><a class="btn btn-tg btn-block" href="<?= e(setting('social_telegram')) ?>" target="_blank" rel="noopener">Join Telegram</a></div>
      <?php endif; ?>
    </aside>
  </div>

  <?php if ($related): ?>
  <section class="section">
    <div class="section-head"><div><h2><span class="sh-ic"><?= icon('tag', 20) ?></span>Similar deals</h2></div></div>
    <div class="deal-grid row-scroll"><?php foreach ($related as $r) partial('deal-card', ['d' => $r]); ?></div>
  </section>
  <?php endif; ?>
</div>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $d['title'], 'image' => preg_match('~^https?://~', img_url($d['image'])) ? img_url($d['image']) : full_url((string) $d['image']),
    'description' => $d['short_desc'] ?: excerpt($d['description']),
    'offers' => array_filter(['@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => $d['price'], 'url' => $shareUrl, 'availability' => $expired ? 'https://schema.org/Discontinued' : 'https://schema.org/InStock', 'priceValidUntil' => $d['expires_at'] ? date('Y-m-d', strtotime($d['expires_at'])) : null]),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
