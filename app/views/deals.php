<?php
$cats = active_categories();
$storesAll = active_stores();
$action = $category ? url('category/' . $category['slug']) : url('deals');
$selStores = array_map('strval', (array) $f['store']);
$hasFilters = $f['q'] !== '' || $selStores || $f['min'] !== '' || $f['max'] !== '' || $f['off'] || $f['coupon'] || (!$category && $f['category']);
?>
<div class="page-head">
  <div class="container">
    <nav class="crumbs"><a href="<?= url('/') ?>">Home</a> <span>/</span> <?php if ($category): ?><a href="<?= url('deals') ?>">Deals</a> <span>/</span> <?= e($category['name']) ?><?php else: ?>Deals<?php endif; ?></nav>
    <h1><?php if ($category && $category['icon']): ?><span class="h-emoji"><?= e($category['icon']) ?></span><?php endif; ?><?= e($title) ?></h1>
    <p><?= number_format($pg['total']) ?> live deal<?= $pg['total'] === 1 ? '' : 's' ?><?= $category && $category['description'] ? ' · ' . e($category['description']) : '' ?></p>
  </div>
</div>

<div class="container listing">
  <aside class="filters" id="filters">
    <form method="get" action="<?= $action ?>" class="filter-form" data-autosubmit>
      <div class="filters-head only-mobile"><strong>Filters</strong><button type="button" class="icon-btn" data-close-filters aria-label="Close filters"><?= icon('x', 20) ?></button></div>
      <?php if ($f['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($f['q']) ?>"><?php endif; ?>
      <input type="hidden" name="sort" value="<?= e($f['sort']) ?>">

      <?php if (!$category): ?>
      <div class="filter-block">
        <h4>Category</h4>
        <label class="radio"><input type="radio" name="category" value="" <?= !$f['category'] ? 'checked' : '' ?>> All categories</label>
        <?php foreach ($cats as $c): ?>
          <label class="radio"><input type="radio" name="category" value="<?= e($c['slug']) ?>" <?= $f['category'] === $c['slug'] ? 'checked' : '' ?>> <?= e($c['icon']) ?> <?= e($c['name']) ?></label>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="filter-block">
        <h4>Category</h4>
        <a class="chip-link" href="<?= url('deals') ?>">← All categories</a>
      </div>
      <?php endif; ?>

      <div class="filter-block">
        <h4>Store</h4>
        <?php foreach ($storesAll as $s): ?>
          <label class="check"><input type="checkbox" name="store[]" value="<?= e($s['slug']) ?>" <?= in_array($s['slug'], $selStores, true) ? 'checked' : '' ?>> <?= e($s['name']) ?></label>
        <?php endforeach; ?>
      </div>

      <div class="filter-block">
        <h4>Price (₹)</h4>
        <div class="price-inputs">
          <input type="number" name="min" min="0" placeholder="Min" value="<?= e($f['min']) ?>" inputmode="numeric">
          <span>–</span>
          <input type="number" name="max" min="0" placeholder="Max" value="<?= e($f['max']) ?>" inputmode="numeric">
        </div>
        <div class="price-presets">
          <?php foreach ([['', 499, 'Under ₹500'], [500, 999, '₹500 – ₹999'], [1000, 4999, '₹1,000 – ₹4,999'], [5000, 19999, '₹5,000 – ₹19,999'], [20000, '', '₹20,000+']] as [$a, $b, $l]): ?>
            <button type="button" data-price="<?= $a ?>,<?= $b ?>"><?= $l ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-block">
        <h4>Discount</h4>
        <?php foreach ([0 => 'Any discount', 10 => '10% or more', 25 => '25% or more', 50 => '50% or more', 70 => '70% or more'] as $v => $l): ?>
          <label class="radio"><input type="radio" name="off" value="<?= $v ?>" <?= (int) $f['off'] === $v ? 'checked' : '' ?>> <?= $l ?></label>
        <?php endforeach; ?>
      </div>

      <div class="filter-block">
        <label class="check"><input type="checkbox" name="coupon" value="1" <?= $f['coupon'] ? 'checked' : '' ?>> Has coupon code</label>
      </div>

      <div class="filter-foot">
        <button class="btn btn-primary btn-block">Apply filters</button>
        <?php if ($hasFilters): ?><a class="btn btn-ghost btn-block" href="<?= $action ?>">Clear all</a><?php endif; ?>
      </div>
    </form>
  </aside>

  <section class="results">
    <div class="results-bar">
      <button class="btn btn-ghost btn-sm only-mobile" data-open-filters><?= icon('filter', 16) ?> Filters</button>
      <div class="sort-tabs hide-mobile">
        <?php foreach (['latest', 'discount', 'popular', 'clicked', 'ending'] as $k): $qq = $_GET; $qq['sort'] = $k; unset($qq['page']); ?>
          <a href="?<?= e(http_build_query($qq)) ?>" class="<?= $f['sort'] === $k ? 'active' : '' ?>"><?= e(SORTS[$k][0]) ?></a>
        <?php endforeach; ?>
      </div>
      <label class="sort-select">Sort
        <select data-sort>
          <?php foreach (SORTS as $k => [$l]): ?><option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>

    <?php if ($hasFilters): ?>
    <div class="active-filters">
      <?php if ($f['q'] !== ''): ?><span>“<?= e($f['q']) ?>”</span><?php endif; ?>
      <?php foreach ($selStores as $ss): ?><span><?= e(row('SELECT name FROM stores WHERE slug=?', [$ss])['name'] ?? $ss) ?></span><?php endforeach; ?>
      <?php if ($f['min'] !== '' || $f['max'] !== ''): ?><span><?= $f['min'] !== '' ? inr($f['min']) : '₹0' ?> – <?= $f['max'] !== '' ? inr($f['max']) : 'any' ?></span><?php endif; ?>
      <?php if ($f['off']): ?><span><?= (int) $f['off'] ?>%+ off</span><?php endif; ?>
      <?php if ($f['coupon']): ?><span>With coupon</span><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($deals): ?>
      <div class="deal-grid"><?php foreach ($deals as $d) partial('deal-card', ['d' => $d]); ?></div>
      <?php partial('pager', ['pg' => $pg]); ?>
    <?php else: ?>
      <div class="empty">
        <div class="empty-ic"><?= icon('search', 34) ?></div>
        <h3>No deals match your search</h3>
        <p>Try a different word, remove a filter, or browse today’s top deals.</p>
        <a class="btn btn-primary" href="<?= url('deals?sort=discount') ?>">See top deals</a>
      </div>
    <?php endif; ?>
  </section>
</div>
