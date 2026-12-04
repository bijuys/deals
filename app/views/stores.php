<div class="page-head">
  <div class="container">
    <nav class="crumbs"><a href="<?= url('/') ?>">Home</a> <span>/</span> Stores</nav>
    <h1>All stores</h1>
    <p>Deals and coupons from India’s most trusted online shopping sites.</p>
  </div>
</div>
<div class="container section-tight">
  <div class="stores-grid">
    <?php foreach ($stores as $s): $n = $counts[(int) $s['id']] ?? 0; $cn = $ccounts[(int) $s['id']] ?? 0; ?>
      <a class="store-card" href="<?= url('store/' . $s['slug']) ?>" style="--sc:<?= e($s['color'] ?: '#334155') ?>">
        <div class="store-logo"><?php if ($s['logo']): ?><img src="<?= e(img_url($s['logo'])) ?>" alt="<?= e($s['name']) ?>"><?php else: ?><span class="store-word"><?= e($s['name']) ?></span><?php endif; ?></div>
        <strong><?= e($s['name']) ?></strong>
        <small><?= $n ?> deal<?= $n === 1 ? '' : 's' ?> · <?= $cn ?> coupon<?= $cn === 1 ? '' : 's' ?></small>
      </a>
    <?php endforeach; ?>
  </div>
</div>
