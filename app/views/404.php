<div class="container">
  <div class="empty big">
    <div class="empty-ic"><?= icon('search', 38) ?></div>
    <h1>Oops — this page took a holiday</h1>
    <p>The deal or page you’re looking for may have ended or moved.</p>
    <div class="btn-row"><a class="btn btn-primary" href="<?= url('/') ?>">Go to home</a><a class="btn btn-ghost" href="<?= url('deals') ?>">Browse all deals</a></div>
  </div>
  <?php if ($deals): ?>
  <section class="section">
    <div class="section-head"><div><h2>Top deals right now</h2></div></div>
    <div class="deal-grid"><?php foreach ($deals as $d) partial('deal-card', ['d' => $d]); ?></div>
  </section>
  <?php endif; ?>
</div>
