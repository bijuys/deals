<div class="store-hero" style="--sc:<?= e($s['color'] ?: '#334155') ?>">
  <div class="container store-hero-inner">
    <div class="store-logo big"><?php if ($s['logo']): ?><img src="<?= e(img_url($s['logo'])) ?>" alt="<?= e($s['name']) ?>"><?php else: ?><span class="store-word"><?= e($s['name']) ?></span><?php endif; ?></div>
    <div>
      <nav class="crumbs"><a href="<?= url('/') ?>">Home</a> <span>/</span> <a href="<?= url('stores') ?>">Stores</a> <span>/</span> <?= e($s['name']) ?></nav>
      <h1><?= e($s['name']) ?> deals & coupons</h1>
      <?php if ($s['description']): ?><p><?= e($s['description']) ?></p><?php endif; ?>
      <div class="store-hero-stats"><span><b><?= (int) $pg['total'] ?></b> live deals</span><span><b><?= count($coupons) ?></b> coupons</span>
        <?php if ($s['website']): ?><a class="btn btn-light btn-sm" href="<?= e(build_affiliate_url((string) $s['website'], $s)) ?>" target="_blank" rel="nofollow sponsored noopener">Visit <?= e($s['name']) ?> <?= icon('external', 15) ?></a><?php endif; ?>
      </div>
    </div>
  </div>
</div>
<div class="container">
  <?php if ($coupons): ?>
  <section class="section section-tight">
    <div class="section-head"><div><h2><span class="sh-ic tone-accent"><?= icon('gift', 20) ?></span><?= e($s['name']) ?> coupons</h2></div></div>
    <div class="coupon-grid"><?php foreach ($coupons as $c) partial('coupon-card', ['c' => $c]); ?></div>
  </section>
  <?php endif; ?>
  <section class="section section-tight">
    <div class="results-bar">
      <h2 class="rb-title"><?= e($s['name']) ?> deals</h2>
      <label class="sort-select">Sort
        <select data-sort><?php foreach (SORTS as $k => [$l]): ?><option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      </label>
    </div>
    <?php if ($deals): ?>
      <div class="deal-grid"><?php foreach ($deals as $d) partial('deal-card', ['d' => $d]); ?></div>
      <?php partial('pager', ['pg' => $pg]); ?>
    <?php else: ?>
      <div class="empty"><div class="empty-ic"><?= icon('store', 34) ?></div><h3>No live deals from <?= e($s['name']) ?> right now</h3><p>New deals are added every day. Check back soon or browse other stores.</p><a class="btn btn-primary" href="<?= url('deals') ?>">Browse all deals</a></div>
    <?php endif; ?>
  </section>
</div>
