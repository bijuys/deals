<?php
/** @var array $pg */
if (!$pg || $pg['pages'] <= 1) return;
$p = $pg['page']; $n = $pg['pages'];
$show = array_unique(array_filter([1, $p - 2, $p - 1, $p, $p + 1, $p + 2, $n], fn($x) => $x >= 1 && $x <= $n));
sort($show);
?>
<nav class="pager" aria-label="Pages">
  <?php if ($p > 1): ?><a href="<?= e(page_link($p - 1)) ?>" aria-label="Previous"><?= icon('chevron-left', 18) ?></a><?php endif; ?>
  <?php $prev = 0; foreach ($show as $i): if ($i - $prev > 1): ?><span class="gap">…</span><?php endif; ?>
    <a href="<?= e(page_link($i)) ?>" class="<?= $i === $p ? 'active' : '' ?>"><?= $i ?></a>
  <?php $prev = $i; endforeach; ?>
  <?php if ($p < $n): ?><a href="<?= e(page_link($p + 1)) ?>" aria-label="Next"><?= icon('chevron-right', 18) ?></a><?php endif; ?>
</nav>
