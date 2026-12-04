<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Log in · <?= e(setting('site_name')) ?></title>
<link rel="icon" href="<?= url('assets/img/favicon.svg') ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<style>:root{--primary:<?= e(setting('color_primary')) ?>;--accent:<?= e(setting('color_accent')) ?>}</style>
</head><body class="auth-page">
<div class="auth-card">
  <div class="auth-brand"><span class="sb-mark"><?= icon('tag', 22) ?></span> <?= e(setting('site_name')) ?></div>
  <h1>Welcome back</h1>
  <p class="muted">Log in to manage your deals.</p>
  <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>" autocomplete="username"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary btn-block">Log in</button>
  </form>
  <p class="muted small center"><a href="<?= url('/') ?>">← Back to website</a></p>
</div>
</body></html>
