<?php
global $genders;
$val    = $val ?? [];
$errors = $errors ?? [];
$prefix = $prefix ?? 'p';
$v   = fn($k) => e($val[$k] ?? '');
$err = fn($k) => isset($errors[$k]) ? '<p class="bcn-field-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="bcn-auth-row">
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>First">First name <span class="bcn-req">*</span></label>
    <div class="bcn-box<?= $inv('first_name') ?>"><input id="<?= $prefix ?>First" name="first_name" class="bcn-upper" value="<?= $v('first_name') ?>" autocomplete="given-name" maxlength="100" placeholder="e.g. Juan" required></div>
    <?= $err('first_name') ?>
  </div>
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>Last">Last name <span class="bcn-req">*</span></label>
    <div class="bcn-box<?= $inv('last_name') ?>"><input id="<?= $prefix ?>Last" name="last_name" class="bcn-upper" value="<?= $v('last_name') ?>" autocomplete="family-name" maxlength="100" placeholder="e.g. Dela Cruz" required></div>
    <?= $err('last_name') ?>
  </div>
</div>

<div class="bcn-auth-row">
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>Middle">Middle name <span class="bcn-opt">(optional)</span></label>
    <div class="bcn-box"><input id="<?= $prefix ?>Middle" name="middle_name" class="bcn-upper" value="<?= $v('middle_name') ?>" autocomplete="additional-name" maxlength="100" placeholder="e.g. Santos"></div>
  </div>
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>Gender">Gender <span class="bcn-req">*</span></label>
    <div class="bcn-box is-select<?= $inv('gender') ?>">
      <select id="<?= $prefix ?>Gender" name="gender" required>
        <option value="">Select</option>
        <?php foreach ($genders as $g): ?><option<?= ($val['gender'] ?? '') === $g ? ' selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
      </select>
    </div>
    <?= $err('gender') ?>
  </div>
</div>

<div class="bcn-auth-row">
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>Birth">Birthdate <span class="bcn-req">*</span></label>
    <div class="bcn-box<?= $inv('birth_date') ?>"><input type="date" id="<?= $prefix ?>Birth" name="birth_date" value="<?= $v('birth_date') ?>" min="1900-01-01" max="<?= date('Y-m-d', strtotime('-12 years')) ?>" autocomplete="bday" title="You must be at least 12 years old" required></div>
    <p class="bcn-caption text-secondary-bcn mb-0">Must be 12 years old or older.</p>
    <?= $err('birth_date') ?>
  </div>
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>Mobile">Mobile number <span class="bcn-req">*</span></label>
    <div class="bcn-box has-prefix<?= $inv('mobile_no') ?>">
      <span class="bcn-prefix">+63</span>
      <input id="<?= $prefix ?>Mobile" name="mobile_no" value="<?= e(substr(str_replace(' ', '', format_mobile($val['mobile_no'] ?? '')), 1)) ?>" inputmode="numeric" autocomplete="tel-national" placeholder="912 345 6789" maxlength="12" data-mobile required>
    </div>
    <?= $err('mobile_no') ?>
  </div>
</div>

<div class="bcn-auth-row">
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>Purok">Purok <span class="bcn-req">*</span></label>
    <div class="bcn-box is-select<?= $inv('purok_id') ?>">
      <select id="<?= $prefix ?>Purok" name="purok_id" required>
        <option value="">Select purok</option>
        <?php foreach (puroks() as $id => $p): ?><option value="<?= $id ?>"<?= (int) ($val['purok_id'] ?? 0) === $id ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <?= $err('purok_id') ?>
  </div>
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>House">House no. <span class="bcn-req">*</span></label>
    <div class="bcn-box<?= $inv('house_no') ?>"><input id="<?= $prefix ?>House" name="house_no" value="<?= $v('house_no') ?>" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="e.g. 12" title="Numbers only, up to 3 digits" data-digits required></div>
    <?= $err('house_no') ?>
  </div>
</div>

<?php if ($prefix !== 'su'): /* Sign up does not ask for the street */ ?>
<div class="bcn-auth-row">
  <div class="bcn-field">
    <label class="bcn-field-label" for="<?= $prefix ?>Street">Street <span class="bcn-opt">(optional)</span></label>
    <div class="bcn-box<?= $inv('street') ?>"><input id="<?= $prefix ?>Street" name="street" class="bcn-upper" value="<?= $v('street') ?>" autocomplete="address-line1" maxlength="150" placeholder="e.g. Rizal St."></div>
    <?= $err('street') ?>
  </div>
</div>
<?php endif; ?>
