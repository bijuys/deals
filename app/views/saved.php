<div class="page-head">
  <div class="container">
    <nav class="crumbs"><a href="<?= url('/') ?>">Home</a> <span>/</span> Saved</nav>
    <h1>Your saved deals</h1>
    <p>Deals you’ve tapped ♥ on are kept on this device. Expired deals disappear automatically.</p>
  </div>
</div>
<div class="container section-tight">
  <div class="deal-grid" data-saved-list></div>
  <div class="empty" data-saved-empty hidden>
    <div class="empty-ic"><?= icon('heart', 34) ?></div>
    <h3>No saved deals yet</h3>
    <p>Tap the heart on any deal to save it here for later.</p>
    <a class="btn btn-primary" href="<?= url('deals') ?>">Browse deals</a>
  </div>
</div>
