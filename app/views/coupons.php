<div class="page-head">
  <div class="container">
    <nav class="crumbs"><a href="<?= url('/') ?>">Home</a> <span>/</span> Coupons</nav>
    <h1>Coupons & offers</h1>
    <p>Verified coupon codes and bank offers. Tap <b>Show Code</b> — we’ll copy the code and open the store for you.</p>
  </div>
</div>
<div class="container section-tight">
  <div class="chip-row">
    <a class="chip<?= !$storeId ? ' active' : '' ?>" href="<?= url('coupons') ?>">All stores</a>
    <?php foreach ($stores as $s): ?><a class="chip<?= $storeId === (int) $s['id'] ? ' active' : '' ?>" href="<?= url('coupons?store=' . $s['id']) ?>"><?= e($s['name']) ?></a><?php endforeach; ?>
  </div>
  <?php if ($coupons): ?>
    <div class="coupon-grid"><?php foreach ($coupons as $c) partial('coupon-card', ['c' => $c]); ?></div>
  <?php else: ?>
    <div class="empty"><div class="empty-ic"><?= icon('gift', 34) ?></div><h3>No coupons right now</h3><p>New offers are added often. Meanwhile, take a look at today’s top deals.</p><a class="btn btn-primary" href="<?= url('deals?sort=discount') ?>">Top deals</a></div>
  <?php endif; ?>
</div>
