<?php
$k = $E['key'];
$main = array_filter($E['fields'], fn($f) => empty($f['side']));
$side = array_filter($E['fields'], fn($f) => !empty($f['side']));
$hasHtml = (bool) array_filter($E['fields'], fn($f) => $f['type'] === 'html');

$render = function (string $name, array $f) use ($item, $id) {
    $type = $f['type'];
    $v = $item[$name] ?? ($id ? '' : ($f['default'] ?? ''));
    if ($type === 'select' && $v === '' && !$id) { $o = field_options($f); if (!isset($o[''])) $v = array_key_first($o); }
    $req = !empty($f['required']) ? ' required' : '';
    $ph = isset($f['placeholder']) ? ' placeholder="' . e($f['placeholder']) . '"' : '';
    $cls = 'field' . (!empty($f['half']) ? ' half' : '') . ' f-' . $type;
    if ($type === 'checkbox') {
        echo '<label class="switch"><input type="checkbox" name="' . e($name) . '" value="1"' . ((int) $v ? ' checked' : '') . '><span class="sw"></span> ' . e($f['label']) . '</label>';
        if (!empty($f['help'])) echo '<p class="help">' . $f['help'] . '</p>';
        return;
    }
    echo '<div class="' . $cls . '"><label for="f_' . e($name) . '">' . e($f['label']) . (!empty($f['required']) ? ' <i>*</i>' : '') . '</label>';
    switch ($type) {
        case 'textarea':
            echo '<textarea id="f_' . e($name) . '" name="' . e($name) . '" rows="' . (int) ($f['rows'] ?? 4) . '"' . $ph . $req . '>' . e($v) . '</textarea>'; break;
        case 'html':
            echo '<div class="editor-wrap" data-editor><div class="editor-tabs"><button type="button" class="active" data-mode="visual">Visual</button><button type="button" data-mode="html">HTML</button></div><div class="editor"></div><textarea name="' . e($name) . '" class="editor-src" rows="14">' . e($v) . '</textarea></div>'; break;
        case 'select':
            echo '<select id="f_' . e($name) . '" name="' . e($name) . '"' . $req . '>';
            foreach (field_options($f) as $ov => $ol) echo '<option value="' . e($ov) . '"' . ((string) $ov === (string) $v ? ' selected' : '') . '>' . e($ol) . '</option>';
            echo '</select>'; break;
        case 'image':
            echo '<div class="img-field" data-img-field><div class="img-preview">' . ($v ? '<img src="' . e(img_url($v)) . '" alt="" referrerpolicy="no-referrer">' : icon('image', 28)) . '</div><div class="img-inputs">'
               . '<input type="text" id="f_' . e($name) . '" name="' . e($name) . '" value="' . e($v) . '" placeholder="Paste an image link, or upload a file →"' . $req . ' data-img-url>'
               . '<label class="btn btn-soft btn-sm file-btn">' . icon('download', 15) . ' Upload<input type="file" name="' . e($name) . '" accept="image/*" data-img-file></label>'
               . '<label class="tiny-check"><input type="checkbox" name="' . e($name) . '_download" value="1"> Save a copy of the linked image on my server</label></div></div>'; break;
        case 'datetime':
            echo '<input type="datetime-local" id="f_' . e($name) . '" name="' . e($name) . '" value="' . ($v ? e(date('Y-m-d\TH:i', strtotime($v))) : '') . '"' . $req . '>';
            if (!empty($f['presets'])) echo '<div class="presets" data-target="f_' . e($name) . '"><button type="button" data-add="6h">+6 hours</button><button type="button" data-add="1d">+1 day</button><button type="button" data-add="3d">+3 days</button><button type="button" data-add="7d">+1 week</button><button type="button" data-add="30d">+1 month</button><button type="button" data-add="">No end</button></div>';
            break;
        case 'color':
            $v = $v ?: '#334155';
            echo '<div class="color-in"><input type="color" value="' . e($v) . '" data-color-for="f_' . e($name) . '"><input type="text" id="f_' . e($name) . '" name="' . e($name) . '" value="' . e($v) . '" pattern="#[0-9a-fA-F]{3,8}"></div>'; break;
        case 'money':
            echo '<div class="prefix-in"><span>₹</span><input type="text" inputmode="decimal" id="f_' . e($name) . '" name="' . e($name) . '" value="' . ($v !== null && $v !== '' ? e(rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.')) : '') . '"' . $ph . $req . '></div>'; break;
        case 'number':
            echo '<input type="number" id="f_' . e($name) . '" name="' . e($name) . '" value="' . e($v) . '"' . (isset($f['step']) ? ' step="' . e($f['step']) . '"' : '') . $ph . $req . '>'; break;
        case 'password':
            echo '<input type="password" id="f_' . e($name) . '" name="' . e($name) . '" autocomplete="new-password" minlength="8">'; break;
        case 'url':
            if (!empty($f['fetch'])) {
                echo '<div class="fetch-row"><input type="url" id="f_' . e($name) . '" name="' . e($name) . '" value="' . e($v) . '"' . $ph . $req . ' data-fetch-url><button type="button" class="btn btn-accent" data-fetch>' . icon('bolt', 16) . ' Fetch details</button></div><div class="fetch-status" data-fetch-status></div>';
            } else echo '<input type="url" id="f_' . e($name) . '" name="' . e($name) . '" value="' . e($v) . '"' . $ph . $req . '>';
            break;
        case 'slug':
            echo '<div class="prefix-in"><span>/</span><input type="text" id="f_' . e($name) . '" name="' . e($name) . '" value="' . e($v) . '" placeholder="created automatically" data-slug-from="f_' . e($f['from']) . '"></div>'; break;
        default:
            echo '<input type="' . ($type === 'email' ? 'email' : 'text') . '" id="f_' . e($name) . '" name="' . e($name) . '" value="' . e($v) . '"' . $ph . $req . '>';
    }
    if (!empty($f['help'])) echo '<p class="help">' . $f['help'] . '</p>';
    echo '</div>';
};
?>
<?php if ($hasHtml): ?>
<link rel="stylesheet" href="<?= asset('vendor/quill/quill.snow.css') ?>">
<script src="<?= asset('vendor/quill/quill.js') ?>" defer></script>
<?php endif; ?>
<div class="form-top">
  <a class="back" href="<?= admin_url('c/' . $k) ?>"><?= icon('chevron-left', 16) ?> <?= e($E['title']) ?></a>
  <?php if ($id && !empty($E['view']) && !empty($item['slug'])): ?><a class="btn btn-soft btn-sm" href="<?= e($E['view']($item)) ?>" target="_blank"><?= icon('external', 15) ?> View on site</a><?php endif; ?>
</div>
<?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="edit-form" id="editForm">
  <?= csrf_field() ?>
  <div class="form-grid<?= $side ? '' : ' single' ?>">
    <div class="panel form-main">
      <div class="fields"><?php foreach ($main as $n => $f) $render($n, $f); ?></div>
    </div>
    <aside class="form-side">
      <div class="panel sticky">
        <div class="fields"><?php foreach ($side as $n => $f) $render($n, $f); ?></div>
        <div class="save-row">
          <button class="btn btn-primary btn-block" name="_next" value="stay"><?= icon('check', 17) ?> Save</button>
          <div class="save-more">
            <button class="btn btn-soft btn-sm" name="_next" value="list">Save & close</button>
            <button class="btn btn-soft btn-sm" name="_next" value="new">Save & add another</button>
          </div>
        </div>
        <?php if ($k === 'deals' && $id): ?>
          <div class="side-stats"><span><?= icon('eye', 15) ?> <?= number_format((int) ($item['views'] ?? 0)) ?> views</span><span><?= icon('cursor', 15) ?> <?= number_format((int) ($item['clicks'] ?? 0)) ?> store visits</span></div>
          <div class="side-link"><small>Visitors are sent to:</small><code><?= e(mb_strimwidth(deal_out_url($item), 0, 140, '…')) ?></code></div>
        <?php endif; ?>
        <?php if ($k === 'stores' && $id && !empty($item['website'])): ?>
          <div class="side-link"><small>Test — the store home page becomes:</small><code><?= e(build_affiliate_url((string) $item['website'], $item)) ?></code><a class="small" href="<?= e(build_affiliate_url((string) $item['website'], $item)) ?>" target="_blank" rel="noopener">Open test link ↗</a></div>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</form>

<?php if ($id): ?>
<div class="danger-zone">
  <form method="post" action="<?= admin_url('c/' . $k . '/' . $id . '/duplicate') ?>"><?= csrf_field() ?><button class="btn btn-soft btn-sm"><?= icon('copy', 15) ?> Duplicate</button></form>
  <form method="post" action="<?= admin_url('c/' . $k . '/' . $id . '/delete') ?>" data-confirm="Delete this <?= e(strtolower($E['single'])) ?>? This cannot be undone."><?= csrf_field() ?><button class="btn btn-danger btn-sm"><?= icon('trash', 15) ?> Delete</button></form>
</div>
<?php endif; ?>
