<?php [$tabTitle, $tabIcon, $fields] = $schema[$tab]; ?>
<div class="tabs">
  <?php foreach ($schema as $tk => [$tl, $ti]): ?><a href="<?= admin_url('settings?tab=' . $tk) ?>" class="<?= $tk === $tab ? 'active' : '' ?>"><?= icon($ti, 15) ?> <?= e($tl) ?></a><?php endforeach; ?>
</div>
<form method="post" enctype="multipart/form-data" class="panel settings-form">
  <?= csrf_field() ?>
  <input type="hidden" name="tab" value="<?= e($tab) ?>">

  <?php if ($tab === 'appearance'): ?>
  <div class="presets-themes">
    <span>Quick themes:</span>
    <?php foreach ([
      'Trust Blue' => ['#1d4ed8', '#f97316', '#16a34a', '#f5f7fb', '#0f172a', '#ffffff', '#0b1739'],
      'Saffron' => ['#ea580c', '#1d4ed8', '#15803d', '#fffaf5', '#1c1917', '#ffffff', '#1c1917'],
      'Emerald' => ['#047857', '#f59e0b', '#16a34a', '#f3f8f6', '#052e2b', '#ffffff', '#052e2b'],
      'Royal Purple' => ['#6d28d9', '#ec4899', '#16a34a', '#f7f5fc', '#1e1b2e', '#ffffff', '#1e1238'],
      'Crimson' => ['#be123c', '#f59e0b', '#15803d', '#fbf6f7', '#1f1315', '#ffffff', '#2a0f17'],
      'Midnight' => ['#2563eb', '#22c55e', '#16a34a', '#eef2f7', '#0f172a', '#ffffff', '#020617'],
    ] as $tn => $c): ?>
      <button type="button" class="theme-chip" data-theme='<?= e(json_encode($c)) ?>'><i style="background:<?= $c[0] ?>"></i><i style="background:<?= $c[1] ?>"></i> <?= e($tn) ?></button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="fields settings-fields">
  <?php foreach ($fields as $key => $def):
    [$label, $type] = $def; $help = $def[2] ?? ''; $opts = $def[3] ?? [];
    $v = setting($key, ''); ?>
    <?php if ($type === 'checkbox'): ?>
      <div class="field wide"><label class="switch"><input type="checkbox" name="<?= e($key) ?>" value="1" <?= $v === '1' ? 'checked' : '' ?>><span class="sw"></span> <?= e($label) ?></label><?php if ($help): ?><p class="help"><?= $help ?></p><?php endif; ?></div>
    <?php continue; endif; ?>
    <div class="field <?= in_array($type, ['textarea', 'code', 'sections', 'image'], true) || strlen($help) > 90 ? 'wide' : '' ?>">
      <label for="s_<?= e($key) ?>"><?= $label ?></label>
      <?php switch ($type):
        case 'textarea': ?><textarea id="s_<?= e($key) ?>" name="<?= e($key) ?>" rows="3"><?= e($v) ?></textarea><?php break;
        case 'code': ?><textarea id="s_<?= e($key) ?>" name="<?= e($key) ?>" rows="6" class="code" spellcheck="false"><?= e($v) ?></textarea><?php break;
        case 'color': ?><div class="color-in"><input type="color" value="<?= e($v ?: '#000000') ?>" data-color-for="s_<?= e($key) ?>"><input type="text" id="s_<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($v) ?>" data-theme-key="<?= e($key) ?>"></div><?php break;
        case 'number': ?><input type="number" id="s_<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($v) ?>"><?php break;
        case 'select': ?><select id="s_<?= e($key) ?>" name="<?= e($key) ?>"><?php foreach ($opts as $ov => $ol): ?><option value="<?= e($ov) ?>" <?= $ov === $v ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select><?php break;
        case 'image': ?>
          <div class="img-field" data-img-field><div class="img-preview"><?= $v ? '<img src="' . e(img_url($v)) . '" alt="">' : icon('image', 28) ?></div>
            <div class="img-inputs"><input type="text" id="s_<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($v) ?>" placeholder="Image link, or upload →" data-img-url>
            <label class="btn btn-soft btn-sm file-btn"><?= icon('download', 15) ?> Upload<input type="file" name="<?= e($key) ?>" accept="image/*" data-img-file></label>
            <?php if ($v): ?><button type="button" class="btn btn-soft btn-sm" data-img-clear>Remove</button><?php endif; ?></div></div>
        <?php break;
        case 'sections':
          $on = array_filter(explode(',', $v));
          $order = array_merge($on, array_diff(array_keys(HOME_SECTIONS), $on)); ?>
          <input type="hidden" name="home_sections_order" value="<?= e(implode(',', $order)) ?>" data-sections-order>
          <ul class="sortable" data-sortable>
            <?php foreach ($order as $sk): ?>
              <li data-key="<?= e($sk) ?>"><label class="switch"><input type="checkbox" name="home_sections[]" value="<?= e($sk) ?>" <?= in_array($sk, $on, true) ? 'checked' : '' ?>><span class="sw"></span> <?= e(HOME_SECTIONS[$sk]) ?></label>
                <span class="move"><button type="button" data-move="-1" aria-label="Move up"><?= icon('chevron-down', 16, 'up') ?></button><button type="button" data-move="1" aria-label="Move down"><?= icon('chevron-down', 16) ?></button></span></li>
            <?php endforeach; ?>
          </ul>
        <?php break;
        default: ?><input type="text" id="s_<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($v) ?>"><?php
      endswitch; ?>
      <?php if ($help && $type !== 'checkbox'): ?><p class="help"><?= $help ?></p><?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>

  <?php if ($tab === 'appearance'): ?>
  <div class="theme-preview" data-theme-preview>
    <div class="tp-head"><span class="tp-logo"></span><span class="tp-search"></span><span class="tp-btn"></span></div>
    <div class="tp-body"><div class="tp-card"><span class="tp-badge">45% OFF</span><b>₹1,299</b><span class="tp-cta">Get Deal</span></div><div class="tp-card"><span class="tp-badge">60% OFF</span><b>₹849</b><span class="tp-cta">Get Deal</span></div><div class="tp-coupon">SAVE10</div></div>
    <div class="tp-foot"></div>
  </div>
  <?php endif; ?>

  <div class="settings-save"><button class="btn btn-primary"><?= icon('check', 17) ?> Save <?= e(strtolower($tabTitle)) ?> settings</button></div>
</form>
