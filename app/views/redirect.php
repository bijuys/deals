<?php $name = $store['name'] ?? 'the store'; ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Taking you to <?= e($name) ?>…</title>
<?php if (!$code): ?><meta http-equiv="refresh" content="1;url=<?= e($target) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<style>:root{--primary:<?= e(setting('color_primary')) ?>;--accent:<?= e(setting('color_accent')) ?>;--success:<?= e(setting('color_success')) ?>;--font:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}</style>
</head>
<body class="redirect-page">
  <div class="redirect-card">
    <div class="redirect-logo"><?= icon('tag', 26) ?> <strong><?= e(setting('site_name')) ?></strong></div>
    <div class="spinner" aria-hidden="true"></div>
    <h1>Taking you to <?= e($name) ?></h1>
    <?php if ($code): ?>
      <p>Your coupon code has been copied. Paste it at checkout:</p>
      <button class="code-box big" data-copy="<?= e($code) ?>"><code><?= e($code) ?></code> <?= icon('copy', 16) ?> <em>Copy</em></button>
      <a class="btn btn-primary btn-lg btn-block" href="<?= e($target) ?>" rel="nofollow sponsored">Continue to <?= e($name) ?> <?= icon('arrow-right', 18) ?></a>
    <?php else: ?>
      <p>Opening the store’s secure website…</p>
      <a class="btn btn-ghost btn-sm" href="<?= e($target) ?>" rel="nofollow sponsored">Click here if nothing happens</a>
    <?php endif; ?>
    <p class="muted small"><?= icon('shield', 14) ?> You’ll complete your purchase on <?= e($name) ?>. Prices can change — please check the final price before you pay.</p>
  </div>
<script>
(function(){var c=<?= json_encode($code) ?>,t=<?= json_encode($target) ?>;
function copy(v){try{navigator.clipboard.writeText(v)}catch(e){}}
if(c){copy(c);setTimeout(function(){location.href=t},3500);}
document.querySelectorAll('[data-copy]').forEach(function(b){b.addEventListener('click',function(){copy(b.dataset.copy);b.querySelector('em').textContent='Copied!';});});
})();
</script>
</body></html>
