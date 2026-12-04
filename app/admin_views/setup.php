<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Set up <?= e(setting('site_name')) ?></title>
<link rel="icon" href="<?= url('assets/img/favicon.svg') ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<style>:root{--primary:<?= e(setting('color_primary')) ?>;--accent:<?= e(setting('color_accent')) ?>}</style>
</head><body class="auth-page">
<div class="auth-card wide">
  <div class="auth-brand"><span class="sb-mark"><?= icon('tag', 22) ?></span> <?= e(setting('site_name')) ?></div>
  <h1>Let’s set up your site 🎉</h1>
  <p class="muted">Create the main administrator account. You’ll use this email and password to log in to the admin area.</p>
  <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Website name<input name="site_name" value="<?= e($_POST['site_name'] ?? setting('site_name')) ?>"></label>
    <label>Your name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
    <label>Email (used to log in)<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" autocomplete="username"></label>
    <div class="grid-2">
      <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label>Repeat password<input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
    </div>
    <button class="btn btn-primary btn-block">Create account & open admin</button>
  </form>
</div>
</body></html>
