<?php $max = max(1, max($days)); ?>
<?php if ($demo): ?>
<div class="notice">
  <div><?= icon('gift', 22) ?><div><strong>Your site has demo content.</strong> The sample deals, slides and posts show you how everything looks. Remove them when you’re ready to go live.</div></div>
  <form method="post" action="<?= admin_url('demo/remove') ?>" data-confirm="Remove all demo deals, coupons, slides and posts? Your own content is not touched."><?= csrf_field() ?><button class="btn btn-sm btn-dark">Remove demo content</button></form>
</div>
<?php endif; ?>

<?php if ($storesNoAff && is_admin()): ?>
<div class="notice warn">
  <div><?= icon('link', 22) ?><div><strong>Add your affiliate IDs to earn commission.</strong> These stores have no affiliate settings yet, so clicks go to the store without your reference:
    <?= implode(', ', array_map(fn($s) => '<a href="' . admin_url('c/stores/' . $s['id']) . '">' . e($s['name']) . '</a>', array_slice($storesNoAff, 0, 8))) ?><?= count($storesNoAff) > 8 ? '…' : '' ?></div></div>
  <a class="btn btn-sm btn-dark" href="<?= admin_url('c/stores') ?>">Set up stores</a>
</div>
<?php endif; ?>

<div class="quick">
  <a href="<?= admin_url('c/deals/new') ?>" class="q-card q-primary"><?= icon('plus', 22) ?><span><strong>Add a deal</strong><small>Paste a link, we fill the details</small></span></a>
  <a href="<?= admin_url('import') ?>" class="q-card"><?= icon('download', 22) ?><span><strong>Import deals</strong><small>Many links, or a CSV file</small></span></a>
  <a href="<?= admin_url('c/coupons/new') ?>" class="q-card"><?= icon('gift', 22) ?><span><strong>Add a coupon</strong><small>Codes & bank offers</small></span></a>
  <a href="<?= admin_url('c/slides/new') ?>" class="q-card"><?= icon('image', 22) ?><span><strong>Add a slide</strong><small>Home page banner</small></span></a>
</div>

<div class="stats">
  <?php foreach ($stats as [$label, $num, $ic, $link]): ?>
    <<?= $link ? 'a href="' . admin_url($link) . '"' : 'div' ?> class="stat">
      <span class="stat-ic"><?= icon($ic, 20) ?></span>
      <span><b><?= number_format($num) ?></b><small><?= e($label) ?></small></span>
    </<?= $link ? 'a' : 'div' ?>>
  <?php endforeach; ?>
</div>

<div class="dash-grid">
  <section class="panel">
    <div class="panel-head"><h2>Visits sent to stores — last 14 days</h2></div>
    <div class="bars">
      <?php foreach ($days as $d => $n): ?>
        <div class="bar" title="<?= e(date('j M', strtotime($d))) ?>: <?= $n ?> visits"><span style="height:<?= max(2, round($n / $max * 100)) ?>%"><?= $n ?: '' ?></span><em><?= date('j', strtotime($d)) ?></em></div>
      <?php endforeach; ?>
    </div>
    <?php if ($byStore): ?>
    <div class="by-store">
      <?php $tot = max(1, array_sum(array_column($byStore, 'n'))); foreach ($byStore as $b): ?>
        <div><span><i style="background:<?= e($b['color']) ?>"></i><?= e($b['name']) ?></span><b><?= (int) $b['n'] ?></b><div class="meter"><span style="width:<?= round($b['n'] / $tot * 100) ?>%;background:<?= e($b['color']) ?>"></span></div></div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="muted small">Every “Get Deal” click is counted here, so you can see which stores and deals earn the most.</p><?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Ending soon</h2><a href="<?= admin_url('c/deals?status=published&sort=ending') ?>">All</a></div>
    <?php if ($ending): ?>
    <ul class="mini-list">
      <?php foreach ($ending as $d): ?><li><a href="<?= admin_url('c/deals/' . $d['id']) ?>"><?= e(mb_strimwidth($d['title'], 0, 52, '…')) ?></a><span class="pill <?= strtotime($d['expires_at']) - time() < 86400 ? 'pill-red' : '' ?>"><?= e(str_replace('Ends in ', '', ends_in($d['expires_at']))) ?></span></li><?php endforeach; ?>
    </ul>
    <?php else: ?><p class="muted small">No deals are ending soon.</p><?php endif; ?>
  </section>

  <section class="panel span-2">
    <div class="panel-head"><h2>Top deals by store visits</h2><a href="<?= admin_url('c/deals?sort=clicks') ?>">All</a></div>
    <table class="table compact">
      <thead><tr><th></th><th>Deal</th><th class="num">Views</th><th class="num">Store visits</th><th class="num">Conversion</th></tr></thead>
      <tbody>
      <?php foreach ($top as $d): ?>
        <tr><td class="w-thumb"><img class="thumb" src="<?= e(img_url($d['image'])) ?>" alt="" referrerpolicy="no-referrer"></td>
          <td><a href="<?= admin_url('c/deals/' . $d['id']) ?>"><?= e(mb_strimwidth($d['title'], 0, 70, '…')) ?></a></td>
          <td class="num"><?= number_format((int) $d['views']) ?></td><td class="num"><b><?= number_format((int) $d['clicks']) ?></b></td>
          <td class="num"><?= $d['views'] ? round($d['clicks'] / $d['views'] * 100) . '%' : '—' ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>

<div class="panel help-panel">
  <h2>Getting started checklist</h2>
  <ol class="checklist">
    <li class="<?= $storesNoAff ? '' : 'done' ?>"><a href="<?= admin_url('c/stores') ?>">Add your affiliate IDs</a> for each store (Amazon tag, Flipkart affid, or a network link like Cuelinks / EarnKaro).</li>
    <li class="<?= setting('logo') ? 'done' : '' ?>"><a href="<?= admin_url('settings') ?>">Upload your logo</a> and pick your <a href="<?= admin_url('settings?tab=appearance') ?>">theme colours</a>.</li>
    <li class="<?= setting('social_telegram') || setting('social_instagram') ? 'done' : '' ?>"><a href="<?= admin_url('settings?tab=social') ?>">Add your Telegram / social links</a> — deal sites grow fastest on Telegram and WhatsApp.</li>
    <li class="<?= $demo ? '' : 'done' ?>">Remove the demo content and <a href="<?= admin_url('c/deals/new') ?>">add your first real deal</a>.</li>
    <li>Set up the <a href="<?= admin_url('c/feeds') ?>">auto-import feed</a> and the cron job (see README) so expired deals clean up and new suggestions arrive automatically.</li>
  </ol>
  <form method="post" action="<?= admin_url('housekeeping') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-soft btn-sm"><?= icon('refresh', 15) ?> Run expiry clean-up now</button></form>
</div>
