<?php
$section = function (string $title, string $sub, string $ic, string $more, array $deals, string $tone = '') {
    if (!$deals) return;
    ?>
    <section class="section">
      <div class="container">
        <div class="section-head">
          <div><h2><span class="sh-ic <?= $tone ?>"><?= icon($ic, 20) ?></span><?= e($title) ?></h2><p><?= e($sub) ?></p></div>
          <a class="link-more" href="<?= url($more) ?>">View all <?= icon('arrow-right', 16) ?></a>
        </div>
        <div class="deal-grid row-scroll"><?php foreach ($deals as $d) partial('deal-card', ['d' => $d]); ?></div>
      </div>
    </section>
    <?php
};

foreach ($sections as $sec):
switch ($sec):

case 'hero': ?>
<section class="hero">
  <div class="container hero-grid<?= $featured ? '' : ' no-side' ?>">
    <?php if ($slides): ?>
    <div class="slider" data-slider>
      <div class="slides">
        <?php foreach ($slides as $i => $s): $tag = $s['link'] ? 'a' : 'div'; ?>
        <<?= $tag ?> class="slide<?= $i === 0 ? ' active' : '' ?>"<?= $s['link'] ? ' href="' . e(menu_href($s['link'])) . '"' . ($s['new_tab'] ? ' target="_blank" rel="noopener"' : '') : '' ?>>
          <img src="<?= e(img_url($s['image'])) ?>" alt="<?= e($s['title']) ?>"<?= $i ? ' loading="lazy"' : '' ?>>
          <?php if ($s['title'] || $s['subtitle']): ?>
          <div class="slide-text">
            <?php if ($s['title']): ?><h2><?= e($s['title']) ?></h2><?php endif; ?>
            <?php if ($s['subtitle']): ?><p><?= e($s['subtitle']) ?></p><?php endif; ?>
            <?php if ($s['button_text'] && $s['link']): ?><span class="btn btn-light"><?= e($s['button_text']) ?> <?= icon('arrow-right', 16) ?></span><?php endif; ?>
          </div>
          <?php endif; ?>
        </<?= $tag ?>>
        <?php endforeach; ?>
      </div>
      <?php if (count($slides) > 1): ?>
      <button class="slider-nav prev" aria-label="Previous slide"><?= icon('chevron-left', 22) ?></button>
      <button class="slider-nav next" aria-label="Next slide"><?= icon('chevron-right', 22) ?></button>
      <div class="dots"><?php foreach ($slides as $i => $s): ?><button class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach; ?></div>
      <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="hero-plain">
      <h1>Today’s best deals, <span>all in one place</span></h1>
      <p><?= e(setting('tagline')) ?></p>
      <a class="btn btn-light" href="<?= url('deals') ?>">Browse deals <?= icon('arrow-right', 16) ?></a>
    </div>
    <?php endif; ?>
    <?php if ($featured): ?>
    <aside class="hero-side">
      <div class="hero-side-head"><?= icon('star', 16) ?> Editor’s picks</div>
      <?php foreach ($featured as $d): ?>
        <a class="mini-deal" href="<?= url('deal/' . $d['slug']) ?>">
          <img src="<?= e(img_url($d['image'])) ?>" alt="" loading="lazy" referrerpolicy="no-referrer">
          <span><strong><?= e(mb_strimwidth($d['title'], 0, 58, '…')) ?></strong>
          <em><?= $d['price'] !== null ? inr($d['price']) : '' ?><?php if ($d['discount']): ?> <b><?= (int) $d['discount'] ?>% off</b><?php endif; ?></em></span>
        </a>
      <?php endforeach; ?>
    </aside>
    <?php endif; ?>
  </div>
  <div class="container hero-stats">
    <span><?= icon('tag', 16) ?> <b><?= number_format($liveCount) ?></b> live deals</span>
    <span><?= icon('store', 16) ?> <b><?= count($stores) ?>+</b> trusted stores</span>
    <span><?= icon('refresh', 16) ?> Updated <b><?= e(time_ago(val("SELECT MAX(created_at) FROM deals WHERE status='published'")) ?: 'daily') ?></b></span>
    <span><?= icon('shield', 16) ?> Expired deals removed automatically</span>
  </div>
</section>
<?php break;

case 'categories': if (!$categories) break; ?>
<section class="section section-tight">
  <div class="container">
    <div class="section-head"><div><h2><span class="sh-ic"><?= icon('grid', 20) ?></span>Shop by category</h2></div><a class="link-more" href="<?= url('deals') ?>">All deals <?= icon('arrow-right', 16) ?></a></div>
    <div class="cat-grid">
      <?php foreach ($categories as $c): ?>
        <a class="cat-tile" href="<?= url('category/' . $c['slug']) ?>" style="--c:<?= e($c['color'] ?: '#64748b') ?>">
          <span class="cat-ic"><?= e($c['icon'] ?: '🏷️') ?></span>
          <strong><?= e($c['name']) ?></strong>
          <small><?= (int) ($catCounts[(int) $c['id']] ?? 0) ?> deals</small>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php break;

case 'top': $section('Top deals', 'The biggest discounts right now', 'percent', 'deals?sort=discount', $top, 'tone-accent'); break;
case 'latest': $section('Latest deals', 'Fresh offers just added', 'bolt', 'deals?sort=latest', $latest); break;
case 'popular': $section('Most watched', 'Deals other shoppers are looking at', 'eye', 'deals?sort=popular', $popular, 'tone-purple'); break;
case 'clicked': $section('Most grabbed', 'Deals people are buying the most', 'trend', 'deals?sort=clicked', $clicked, 'tone-green'); break;

case 'coupons': if (!$coupons) break; ?>
<section class="section section-soft">
  <div class="container">
    <div class="section-head"><div><h2><span class="sh-ic tone-accent"><?= icon('gift', 20) ?></span>Coupons & offers</h2><p>Copy a code and save extra at checkout</p></div><a class="link-more" href="<?= url('coupons') ?>">All coupons <?= icon('arrow-right', 16) ?></a></div>
    <div class="coupon-grid"><?php foreach ($coupons as $c) partial('coupon-card', ['c' => $c]); ?></div>
  </div>
</section>
<?php break;

case 'stores': if (!$stores) break; ?>
<section class="section">
  <div class="container">
    <div class="section-head"><div><h2><span class="sh-ic"><?= icon('store', 20) ?></span>Top stores</h2><p>Deals from India’s most trusted shopping sites</p></div><a class="link-more" href="<?= url('stores') ?>">All stores <?= icon('arrow-right', 16) ?></a></div>
    <div class="store-strip">
      <?php foreach ($stores as $s): ?>
        <a class="store-tile" href="<?= url('store/' . $s['slug']) ?>" style="--sc:<?= e($s['color'] ?: '#334155') ?>">
          <?php if ($s['logo']): ?><img src="<?= e(img_url($s['logo'])) ?>" alt="<?= e($s['name']) ?>"><?php else: ?><span class="store-word"><?= e($s['name']) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php break;

case 'blog': if (!$posts) break; ?>
<section class="section">
  <div class="container">
    <div class="section-head"><div><h2><span class="sh-ic"><?= icon('file', 20) ?></span>Shopping guides</h2><p>Tips to save more on every purchase</p></div><a class="link-more" href="<?= url('blog') ?>">Read the blog <?= icon('arrow-right', 16) ?></a></div>
    <div class="post-grid"><?php foreach ($posts as $p) partial('post-card', ['p' => $p]); ?></div>
  </div>
</section>
<?php break;

case 'news': if (!$news) break; ?>
<section class="section section-soft">
  <div class="container">
    <div class="section-head"><div><h2><span class="sh-ic tone-purple"><?= icon('calendar', 20) ?></span>News & events</h2><p>Upcoming sales and shopping news</p></div><a class="link-more" href="<?= url('news') ?>">See all <?= icon('arrow-right', 16) ?></a></div>
    <div class="post-grid four"><?php foreach ($news as $p) partial('post-card', ['p' => $p]); ?></div>
  </div>
</section>
<?php break;

case 'newsletter': ?>
<section class="section">
  <div class="container">
    <div class="newsletter">
      <div>
        <h2>Never miss a price drop</h2>
        <p>Get the day’s best deals in your inbox. No spam — unsubscribe any time.</p>
      </div>
      <form action="<?= url('subscribe') ?>" method="post" data-ajax-subscribe>
        <?= csrf_field() ?>
        <input type="email" name="email" required placeholder="Your email address" aria-label="Email address">
        <button class="btn btn-accent">Subscribe</button>
      </form>
      <?php if (setting('social_telegram') || setting('social_whatsapp')): ?>
      <div class="newsletter-alt">or get instant alerts on
        <?php if (setting('social_telegram')): ?><a href="<?= e(setting('social_telegram')) ?>" target="_blank" rel="noopener"><?= icon('telegram', 16) ?> Telegram</a><?php endif; ?>
        <?php if (setting('social_whatsapp')): ?><a href="<?= e(setting('social_whatsapp')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?> WhatsApp</a><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php break;

endswitch;
endforeach;
