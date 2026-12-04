<?php
$k = $E['key'];
$readonly = !empty($E['readonly']);
$filterOpts = [];
foreach ($E['filters'] ?? [] as $fk => $src) $filterOpts[$fk] = is_array($src) ? $src : array_slice(opts_from($src), 1, null, true);
$stores = stores_by_id();
$cats = categories_by_id();
$menuNames = ['header' => 'Header', 'footer_1' => 'Footer 1', 'footer_2' => 'Footer 2', 'footer_3' => 'Footer 3'];
$cols = $E['list'];
$labels = ['image' => '', 'logo' => '', 'icon' => '', 'title' => 'Title', 'name' => 'Name', 'price' => 'Price', 'status' => 'Status', 'expires_at' => 'Ends', 'views' => 'Views', 'clicks' => 'Visits', 'sort_order' => 'Order', 'show_on_home' => 'Home', 'is_active' => 'Active', 'affiliate' => 'Affiliate', 'code' => 'Code', 'store_id' => 'Store', 'published_at' => 'Date', 'event_date' => 'Event date', 'slug' => 'Address', 'location' => 'Menu', 'label' => 'Text', 'url' => 'Link', 'last_run_at' => 'Last run', 'last_result' => 'Result', 'is_read' => '', 'email' => 'Email', 'subject' => 'Subject', 'created_at' => 'Received', 'role' => 'Role', 'last_login' => 'Last login'];
?>
<?php if (!empty($E['note'])): ?><div class="hint"><?= $E['note'] ?></div><?php endif; ?>

<?php if ($k === 'deals'): ?>
<div class="tabs">
  <?php $st = $_GET['status'] ?? ''; foreach (['' => 'All', 'published' => 'Live', 'pending' => 'Suggested', 'draft' => 'Drafts', 'expired' => 'Expired'] as $sv => $sl): $c = $sv === '' ? array_sum($counts) : ($counts[$sv] ?? 0); ?>
    <a href="<?= admin_url('c/deals' . ($sv ? '?status=' . $sv : '')) ?>" class="<?= $st === $sv ? 'active' : '' ?>"><?= $sl ?> <span><?= $c ?></span></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="toolbar">
  <form class="filters-bar" method="get">
    <?php if (!empty($E['search'])): ?><div class="search-in"><?= icon('search', 16) ?><input type="search" name="s" value="<?= e($s) ?>" placeholder="Search…"></div><?php endif; ?>
    <?php foreach ($filterOpts as $fk => $opts): if ($k === 'deals' && $fk === 'status'): ?><input type="hidden" name="status" value="<?= e($_GET['status'] ?? '') ?>"><?php continue; endif; ?>
      <select name="<?= e($fk) ?>" onchange="this.form.submit()"><option value="">All <?= e(strtolower(str_replace('_id', '', $fk)) === 'store' ? 'stores' : (str_contains($fk, 'category') ? 'categories' : ($fk === 'location' ? 'menus' : $fk))) ?></option>
        <?php foreach ($opts as $ov => $ol): ?><option value="<?= e($ov) ?>" <?= (string) ($_GET[$fk] ?? '') === (string) $ov ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
      </select>
    <?php endforeach; ?>
    <?php if ($k === 'deals'): ?>
      <select name="sort" onchange="this.form.submit()"><?php foreach (['' => 'Newest first', 'ending' => 'Ending soonest', 'clicks' => 'Most visits', 'views' => 'Most views', 'discount' => 'Biggest discount'] as $sv => $sl): ?><option value="<?= $sv ?>" <?= ($_GET['sort'] ?? '') === $sv ? 'selected' : '' ?>><?= $sl ?></option><?php endforeach; ?></select>
    <?php endif; ?>
    <?php if (!empty($E['search'])): ?><button class="btn btn-soft btn-sm">Filter</button><?php endif; ?>
  </form>
  <?php if (!$readonly): ?><a class="btn btn-primary" href="<?= admin_url('c/' . $k . '/new') ?>"><?= icon('plus', 18) ?> Add <?= e(strtolower($E['single'])) ?></a><?php endif; ?>
</div>

<form method="post" action="<?= admin_url('c/' . $k . '/bulk') ?>" class="panel flush" data-bulk>
  <?= csrf_field() ?>
  <?php if ($items): ?>
  <div class="table-wrap">
  <table class="table">
    <thead><tr>
      <?php if (!empty($E['bulk'])): ?><th class="w-check"><input type="checkbox" data-check-all></th><?php endif; ?>
      <?php foreach ($cols as $c => $t): ?><th class="<?= in_array($t, ['num'], true) ? 'num' : '' ?>"><?= e($labels[$c] ?? ucfirst($c)) ?></th><?php endforeach; ?>
      <th class="w-actions"></th>
    </tr></thead>
    <tbody>
    <?php foreach ($items as $r):
      $edit = $k === 'messages' ? admin_url('messages/' . $r['id']) : ($readonly ? null : admin_url('c/' . $k . '/' . $r['id'])); ?>
      <tr class="<?= $k === 'messages' && !$r['is_read'] ? 'unread' : '' ?>">
        <?php if (!empty($E['bulk'])): ?><td class="w-check"><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>"></td><?php endif; ?>
        <?php foreach ($cols as $c => $t): $v = $r[$c] ?? null; ?>
          <td class="<?= $t === 'num' ? 'num' : '' ?> <?= in_array($t, ['thumb', 'wide', 'emoji'], true) ? 'w-thumb' : '' ?>">
          <?php switch ($t):
            case 'thumb': ?><img class="thumb" src="<?= e(img_url($v)) ?>" alt="" referrerpolicy="no-referrer" loading="lazy"><?php break;
            case 'wide': ?><img class="thumb wide" src="<?= e(img_url($v)) ?>" alt="" loading="lazy"><?php break;
            case 'emoji': ?><span class="emoji" style="background:<?= e(($r['color'] ?? '#64748b') . '22') ?>"><?= e($v) ?></span><?php break;
            case 'title': ?>
              <?php if ($edit): ?><a class="row-title" href="<?= $edit ?>"><?= e(mb_strimwidth((string) $v, 0, 90, '…')) ?></a><?php else: ?><span class="row-title"><?= e($v) ?></span><?php endif; ?>
              <div class="row-sub">
                <?php if ($k === 'deals'): ?><?= e($stores[(int) $r['store_id']]['name'] ?? 'No store') ?> · <?= e($cats[(int) $r['category_id']]['name'] ?? 'No category') ?><?= $r['coupon_code'] ? ' · code ' . e($r['coupon_code']) : '' ?><?= $r['is_featured'] ? ' · ⭐ pick' : '' ?><?= $r['is_hot'] ? ' · 🔥' : '' ?><?= $r['source'] !== 'manual' ? ' · ' . e($r['source']) : '' ?><?= !empty($r['is_demo']) ? ' · <span class="pill">demo</span>' : '' ?>
                <?php elseif ($k === 'slides'): ?><?= e($r['link'] ?: 'No link') ?>
                <?php elseif ($k === 'messages'): ?><?= e(mb_strimwidth((string) $r['message'], 0, 80, '…')) ?>
                <?php elseif (isset($r['slug'])): ?>/<?= e($r['slug']) ?><?php endif; ?>
              </div>
            <?php break;
            case 'price': ?><b><?= $v !== null ? inr($v) : '—' ?></b><?php if ($r['mrp'] && $r['mrp'] > $v): ?><div class="row-sub"><s><?= inr($r['mrp']) ?></s> <span class="green"><?= (int) $r['discount'] ?>%</span></div><?php endif; ?><?php break;
            case 'status': $cls = ['published' => 'pill-green', 'pending' => 'pill-amber', 'draft' => '', 'expired' => 'pill-red'][$v] ?? ''; $lbl = ['published' => 'Live', 'pending' => 'Suggested', 'draft' => 'Draft', 'expired' => 'Expired'][$v] ?? $v;
              if ($v === 'published' && !empty($r['expires_at']) && strtotime($r['expires_at']) < time()) { $cls = 'pill-red'; $lbl = 'Expired'; } ?><span class="pill <?= $cls ?>"><?= e($lbl) ?></span><?php break;
            case 'expires': ?><?php if ($v): $left = strtotime($v) - time(); ?><span class="<?= $left < 0 ? 'red' : ($left < 86400 ? 'amber' : '') ?>" title="<?= e(date('j M Y, g:i A', strtotime($v))) ?>"><?= $left < 0 ? 'Ended' : e(str_replace('Ends in ', '', ends_in($v))) ?></span><?php else: ?><span class="muted">No end</span><?php endif; ?><?php break;
            case 'num': ?><?= number_format((int) $v) ?><?php break;
            case 'bool': ?><span class="dot <?= $v ? 'on' : '' ?>"></span><?php break;
            case 'unread': ?><?= $v ? '' : '<span class="dot on blue" title="Unread"></span>' ?><?php break;
            case 'code': ?><?php if ($v): ?><code><?= e($v) ?></code><?php else: ?><span class="muted">—</span><?php endif; ?><?php break;
            case 'store': ?><?= e($stores[(int) $v]['name'] ?? '—') ?><?php break;
            case 'date': ?><?= $v ? e(date('j M Y', strtotime($v))) : '<span class="muted">—</span>' ?><?php break;
            case 'link': ?><code>page/<?= e($v) ?></code><?php break;
            case 'menu': ?><span class="pill"><?= e($menuNames[$v] ?? $v) ?></span><?php break;
            case 'affiliate': $on = trim((string) $r['affiliate_param']) !== '' || trim((string) $r['affiliate_template']) !== ''; ?><?= $on ? '<span class="pill pill-green">' . icon('check', 12) . ' Set up</span>' : (setting('global_affiliate_template') ? '<span class="pill">Uses fallback</span>' : '<span class="pill pill-amber">Not set</span>') ?><?php break;
            default: ?><span class="clip"><?= e(mb_strimwidth((string) $v, 0, 80, '…')) ?></span>
          <?php endswitch; ?>
          </td>
        <?php endforeach; ?>
        <td class="w-actions">
          <?php if (!empty($E['row_actions'])) echo $E['row_actions']($r); ?>
          <?php if (!empty($E['view']) && (!isset($r['status']) || $r['status'] === 'published' || $r['status'] === 'expired')): ?><a class="icon-btn sm" href="<?= e($E['view']($r)) ?>" target="_blank" title="View on site"><?= icon('external', 16) ?></a><?php endif; ?>
          <?php if ($edit): ?><a class="icon-btn sm" href="<?= $edit ?>" title="<?= $k === 'messages' ? 'Open' : 'Edit' ?>"><?= icon($k === 'messages' ? 'eye' : 'edit', 16) ?></a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if (!empty($E['bulk'])): ?>
  <div class="bulk-bar">
    <select name="action"><option value="">With selected…</option><?php foreach ($E['bulk'] as $bv => $bl): ?><option value="<?= $bv ?>"><?= e($bl) ?></option><?php endforeach; ?></select>
    <button class="btn btn-soft btn-sm">Apply</button>
    <span class="muted small"><?= number_format($pg['total']) ?> total</span>
  </div>
  <?php endif; ?>
  <?php else: ?>
    <div class="empty-state"><?= icon($E['icon'], 34) ?><h3>Nothing here yet</h3><?php if (!$readonly): ?><a class="btn btn-primary" href="<?= admin_url('c/' . $k . '/new') ?>"><?= icon('plus', 18) ?> Add <?= e(strtolower($E['single'])) ?></a><?php endif; ?></div>
  <?php endif; ?>
</form>
<?php if ($pg['pages'] > 1): ?>
<nav class="pager"><?php for ($i = 1; $i <= $pg['pages']; $i++): if ($pg['pages'] > 12 && abs($i - $pg['page']) > 3 && $i !== 1 && $i !== $pg['pages']) { if (abs($i - $pg['page']) === 4) echo '<span>…</span>'; continue; } ?><a href="<?= e(page_link($i)) ?>" class="<?= $i === $pg['page'] ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></nav>
<?php endif; ?>
