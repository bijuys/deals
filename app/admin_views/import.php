<?php $catOpts = opts_from('categories'); $storeOpts = opts_from('stores'); ?>
<div class="import-grid">
  <section class="panel">
    <h2><?= icon('bolt', 20) ?> One product link</h2>
    <p class="muted">Paste a product page from Amazon, Flipkart, Croma, Reliance Digital, Tata CLiQ, Myntra and others. We read the title, image and price, then open the deal form for you to check and save.</p>
    <form method="post" class="stack">
      <?= csrf_field() ?><input type="hidden" name="mode" value="single">
      <input type="url" name="url" required placeholder="https://www.amazon.in/dp/B0XXXXXXX">
      <button class="btn btn-primary"><?= icon('bolt', 16) ?> Fetch & open the form</button>
    </form>
  </section>

  <section class="panel">
    <h2><?= icon('link', 20) ?> Many links at once</h2>
    <p class="muted">Up to 25 product links, one per line. Each one is turned into a deal.</p>
    <form method="post" class="stack">
      <?= csrf_field() ?><input type="hidden" name="mode" value="bulk">
      <textarea name="urls" rows="6" required placeholder="https://www.flipkart.com/…&#10;https://www.croma.com/…"><?= e($_POST['urls'] ?? '') ?></textarea>
      <div class="grid-3">
        <label>Add as<select name="status"><option value="pending">Suggested (review first)</option><option value="published">Published</option></select></label>
        <label>Category<select name="category_id"><?php foreach ($catOpts as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
        <label>Ends after (days)<input type="number" name="days" value="3" min="1"></label>
      </div>
      <label class="tiny-check"><input type="checkbox" name="download_images" value="1"> Save product images on my server</label>
      <button class="btn btn-primary"><?= icon('download', 16) ?> Import links</button>
    </form>
  </section>
</div>

<?php if ($results !== null): ?>
<section class="panel">
  <h2>Import results</h2>
  <table class="table compact">
    <thead><tr><th>Link</th><th>Result</th><th></th></tr></thead>
    <tbody><?php foreach ($results as $r): ?>
      <tr><td class="clip"><?= e(mb_strimwidth($r['url'], 0, 70, '…')) ?></td>
        <td><?= $r['ok'] ? '<span class="pill pill-green">Added</span> ' . e(mb_strimwidth($r['title'], 0, 60, '…')) . ($r['price'] ? ' · ' . inr($r['price']) : '') . ($r['warn'] ? '<div class="row-sub amber">' . e($r['warn']) . '</div>' : '') : '<span class="pill pill-red">Failed</span> <span class="small">' . e($r['error']) . '</span>' ?></td>
        <td><?= $r['ok'] ? '<a class="btn btn-soft btn-xs" href="' . admin_url('c/deals/' . $r['id']) . '">Edit</a>' : '' ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
</section>
<?php endif; ?>

<section class="panel">
  <h2><?= icon('file', 20) ?> Upload a CSV or JSON file</h2>
  <p class="muted">Import hundreds of deals from a spreadsheet or an affiliate network export. Common column names (title, url, image, price, mrp, category, store, coupon, expiry…) are detected automatically. Re-importing the same file updates prices instead of creating duplicates. <a href="<?= admin_url('import/sample.csv') ?>">Download a sample CSV</a>.</p>
  <?php if ($stats): ?><div class="alert alert-success">Import finished: <?= $stats['added'] ?> added, <?= $stats['updated'] ?> updated, <?= $stats['skipped'] ?> skipped (missing title or link).<?= $stats['errors'] ? ' Errors: ' . e(implode('; ', $stats['errors'])) : '' ?> <a href="<?= admin_url('c/deals?status=pending') ?>">Review suggested deals →</a></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="stack">
    <?= csrf_field() ?><input type="hidden" name="mode" value="csv">
    <input type="file" name="file" accept=".csv,.json,.txt,.tsv" required>
    <div class="grid-4">
      <label>Add as<select name="status"><option value="pending">Suggested (review first)</option><option value="published">Published</option></select></label>
      <label>Default store<select name="store_id"><?php foreach ($storeOpts as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label>Default category<select name="category_id"><?php foreach ($catOpts as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
      <label>Ends after (days, if no date)<input type="number" name="days" value="7" min="1"></label>
    </div>
    <details><summary>Custom column names (optional)</summary>
      <textarea name="mapping" rows="4" placeholder="title=Product Name&#10;price=Offer Price&#10;product_url=Deep Link"></textarea>
      <p class="help">Format: <code>field=Your Column Name</code>. Fields: title, product_url, affiliate_url, image, price, mrp, category, store, short_desc, description, coupon_code, expires_at, id.</p>
    </details>
    <label class="tiny-check"><input type="checkbox" name="download_images" value="1"> Save product images on my server (slower)</label>
    <button class="btn btn-primary"><?= icon('download', 16) ?> Import file</button>
  </form>
</section>

<div class="hint">Want deals to arrive automatically? Add a feed link under <a href="<?= admin_url('c/feeds') ?>">Auto-import feeds</a> and set up the cron job described in the README. New deals arrive as <b>Suggested</b> for you to approve.</div>
