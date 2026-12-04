<div class="container article-wrap single">
  <article class="article">
    <nav class="crumbs"><a href="<?= url('/') ?>">Home</a> <span>/</span> <?= e($p['title']) ?></nav>
    <h1><?= e($p['title']) ?></h1>
    <?php if ($p['image']): ?><img class="article-img" src="<?= e(img_url($p['image'])) ?>" alt=""><?php endif; ?>
    <div class="prose"><?= $p['content'] ?></div>

    <?php if ($p['slug'] === 'contact'): ?>
      <?php if ($sent): ?>
        <div class="alert alert-success"><?= icon('check', 18) ?> Thanks! Your message has been sent. We’ll reply soon.</div>
      <?php else: ?>
        <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
        <form method="post" class="contact-form card">
          <?= csrf_field() ?>
          <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
          <div class="form-2">
            <label>Your name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
            <label>Email<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
          </div>
          <label>Subject<input name="subject" value="<?= e($_POST['subject'] ?? '') ?>"></label>
          <label>Message<textarea name="message" rows="6" required><?= e($_POST['message'] ?? '') ?></textarea></label>
          <button class="btn btn-primary"><?= icon('mail', 18) ?> Send message</button>
        </form>
        <?php if (setting('contact_email') || setting('contact_phone')): ?>
          <p class="muted">You can also reach us at <?php if (setting('contact_email')): ?><a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a><?php endif; ?><?php if (setting('contact_phone')): ?> · <?= e(setting('contact_phone')) ?><?php endif; ?></p>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </article>
</div>
