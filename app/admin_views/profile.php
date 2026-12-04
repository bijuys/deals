<form method="post" class="panel narrow stack">
  <?= csrf_field() ?>
  <label>Name<input name="name" value="<?= e($u['name']) ?>" required></label>
  <label>Email<input value="<?= e($u['email']) ?>" disabled></label>
  <h3>Change password</h3>
  <label>Current password<input type="password" name="current" autocomplete="current-password"></label>
  <label>New password<input type="password" name="password" minlength="8" autocomplete="new-password"></label>
  <button class="btn btn-primary"><?= icon('check', 17) ?> Save</button>
</form>
