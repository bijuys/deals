<?php if (!$msg): ?>
<div class="panel empty-state"><?= icon('search', 34) ?><h3>Page not found</h3><a class="btn btn-primary" href="<?= admin_url() ?>">Back to dashboard</a></div>
<?php else: ?>
<div class="form-top"><a class="back" href="<?= admin_url('c/messages') ?>"><?= icon('chevron-left', 16) ?> Messages</a></div>
<article class="panel narrow">
  <h2><?= e($msg['subject'] ?: '(no subject)') ?></h2>
  <p class="muted">From <b><?= e($msg['name']) ?></b> &lt;<a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a>&gt; · <?= e(date('j M Y, g:i A', strtotime($msg['created_at']))) ?></p>
  <div class="msg-body"><?= nl2br(e($msg['message'])) ?></div>
  <a class="btn btn-primary" href="mailto:<?= e($msg['email']) ?>?subject=<?= rawurlencode('Re: ' . ($msg['subject'] ?: 'Your message')) ?>"><?= icon('mail', 16) ?> Reply by email</a>
</article>
<?php endif; ?>
