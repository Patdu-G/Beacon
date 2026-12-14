<?php foreach ($selects as $s): ?>
    <label class="bcn-select <?= $s['width'] ?>">
      <span class="bcn-select-label"><?= e($s['label']) ?>:</span>
      <select name="<?= $s['name'] ?>" aria-label="<?= e($s['aria']) ?>">
<?php if ($s['all']): ?>
        <option value="all"><?= e($s['all']) ?></option>
<?php endif; ?>
<?php foreach ($s['options'] as $value => $text): ?>
        <option value="<?= e($value) ?>"<?= (string) $filters[$s['name']] === (string) $value ? ' selected' : '' ?>><?= e($text) ?></option>
<?php endforeach; ?>
      </select>
    </label>
<?php endforeach; ?>
