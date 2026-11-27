<?php
/** @var array $customer @var array $measurement @var array $errors */
$editing = !empty($measurement['id']);
$val = $measurement['data'] ?? [];
$groups = measurement_groups();
$method = $measurement['method'] ?? 'body';
$unit = $measurement['unit'] ?? 'in';
$fitting = $measurement['fitting'] ?? 'Regular';
$ease = $measurement['ease'] ?? '';
$errors = $errors ?? [];
?>
<div class="page-head">
  <div>
    <p class="crumb-sm"><a href="<?= e(url('customers')) ?>"><i class="fa-solid fa-users"></i> Customers</a> /
      <a href="<?= e(url('customer', ['id' => $customer['id']])) ?>"><?= e($customer['name']) ?></a> /
      <a href="<?= e(url('measurement_history', ['customer_id' => $customer['id']])) ?>">Measurement History</a> /
      <?= $editing ? 'Edit' : 'New' ?></p>
    <h1><i class="fa-solid fa-ruler-combined h-ic"></i> <?= $editing ? 'Edit Measurement' : 'New Measurement' ?></h1>
    <p class="muted"><i class="fa-solid fa-circle-info"></i>
      Choose a method, unit and fitting. Values are saved exactly as entered.</p>
  </div>
  <div class="head-actions">
    <a class="btn btn-ghost" href="<?= e(url('measurement_history', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-clock-rotate-left"></i> History</a>
    <?php if ($editing): ?>
      <a class="btn btn-ghost" target="_blank" href="<?= e(url('measurement_print', ['id' => $measurement['id']])) ?>"><i class="fa-solid fa-print"></i> Print Slip</a>
    <?php endif; ?>
  </div>
</div>

<?php if (isset($errors['values'])): ?>
  <div class="alert alert-danger"><span><i class="fa-solid fa-circle-xmark"></i> <?= e($errors['values']) ?></span></div>
<?php endif; ?>

<form method="post" action="<?= e(url('measurement_save')) ?>" novalidate id="measureForm">
  <?= csrf_field() ?>
  <input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>">
  <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $measurement['id'] ?>"><?php endif; ?>

  <!-- Method + unit + fit -->
  <section class="card">
    <div class="card-head"><h2><span class="h-ic bg-info"><i class="fa-solid fa-list-check"></i></span> 1 · Measurement Method</h2></div>
    <div class="method-grid">
      <label class="method-card">
        <input type="radio" name="method" value="body" <?= $method === 'body' ? 'checked' : '' ?> onchange="syncMethod()">
        <span><i class="fa-solid fa-person"></i> <strong>Body Measurement</strong>
          <small>Taken on the customer's body. Ease is recorded separately.</small></span>
      </label>
      <label class="method-card">
        <input type="radio" name="method" value="suit" <?= $method === 'suit' ? 'checked' : '' ?> onchange="syncMethod()">
        <span><i class="fa-solid fa-shirt"></i> <strong>Existing Stitched Suit</strong>
          <small>Measured flat from a stitched suit. No ease is applied.</small></span>
      </label>
    </div>
    <div class="form-grid" style="margin-top:14px">
      <label class="field"><span>Unit</span>
        <select name="unit" id="unitSelect" onchange="syncUnit()">
          <?php foreach (MEASUREMENT_UNITS as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $unit === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>Fitting Preference</span>
        <select name="fitting">
          <?php foreach (MEASUREMENT_FITTINGS as $f): ?>
            <option value="<?= e($f) ?>" <?= $fitting === $f ? 'selected' : '' ?>><?= e($f) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field" id="easeBox"><span>Ease Allowance (body only)</span>
        <input type="text" name="ease" maxlength="80" placeholder="e.g. +3 or 3"
               value="<?= e($ease) ?>" <?= isset($errors['ease']) ? 'class="input-invalid"' : '' ?>>
        <?php if (isset($errors['ease'])): ?><small class="err"><?= e($errors['ease']) ?></small><?php endif; ?>
        <small class="hint-small">Recorded as a note only — values below are never auto-adjusted.</small>
      </label>
      <label class="field"><span>Garment</span>
        <select name="garment">
          <?php foreach (['Shalwar Kameez', '3 pc Suit', 'Shirt only', 'Shalwar / Trouser', 'Kids Wear', 'Other'] as $g): ?>
            <option value="<?= e($g) ?>" <?= ($measurement['garment'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field field-full <?= isset($errors['title']) ? 'has-error' : '' ?>"><span>Profile Title *</span>
        <input type="text" name="title" maxlength="100" placeholder="e.g. Eid Stitch / Daily Wear / Body Naap"
               value="<?= e($measurement['title'] ?? '') ?>">
        <?php if (isset($errors['title'])): ?><small class="err"><?= e($errors['title']) ?></small><?php endif; ?>
      </label>
    </div>
  </section>

  <!-- Measurement values -->
  <div class="form-sections">
    <?php foreach ($groups as $key => $g): ?>
      <section class="card">
        <div class="card-head">
          <h2><span class="h-ic bg-<?= $key === 'kameez' ? 'violet' : ($key === 'shalwar' ? 'teal' : 'warn') ?>"><i
                  class="fa-solid <?= $key === 'kameez' ? 'fa-shirt' : ($key === 'shalwar' ? 'fa-male' : 'fa-pen') ?>"></i></span>
            <?= e($g['label']) ?></h2>
        </div>
        <p class="hint"><?= e($g['hint']) ?></p>
        <div class="form-grid measure-grid">
          <?php foreach ($g['fields'] as [$fk, $label, $hint, $fieldUnit]): ?>
            <label class="field <?= isset($errors[$fk]) ? 'has-error' : '' ?>">
              <span><?= e($label) ?></span>
              <?php if ($fieldUnit === 'in'): ?>
                <div class="input-suffix">
                  <input type="text" inputmode="decimal" name="<?= e($fk) ?>" maxlength="12"
                         placeholder="0" value="<?= e($val[$fk] ?? '') ?>">
                  <em class="unit-suffix"><?= $unit === 'cm' ? 'cm' : 'in' ?></em>
                </div>
              <?php else: ?>
                <input type="text" name="<?= e($fk) ?>" maxlength="240" value="<?= e($val[$fk] ?? '') ?>">
              <?php endif; ?>
              <small class="hint-small"><?= e($hint) ?></small>
              <?php if (isset($errors[$fk])): ?><small class="err"><?= e($errors[$fk]) ?></small><?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>

    <section class="card card-narrow">
      <div class="form-grid">
        <label class="field field-full">
          <span>Measurement Notes</span>
          <textarea name="notes" rows="3" maxlength="800"
                    placeholder="e.g. Collar band, 2 side pockets, pleats, loose fit"><?= e($measurement['notes'] ?? '') ?></textarea>
        </label>
      </div>
      <div class="tip">
        <i class="fa-solid fa-lightbulb"></i>
        <span><strong>Ease:</strong> For body measurements, record your custom ease allowance in the box above.
          For an existing stitched suit, no ease is added — measure the garment as it is.</span>
      </div>
      <div class="form-actions sticky-actions">
        <button class="btn btn-primary btn-lg" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Save Changes' : 'Save Measurement' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('measurement_history', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-xmark"></i> Cancel</a>
        <span class="muted small auto-note"><i class="fa-solid fa-pen"></i> Tip: record each measurement immediately.</span>
      </div>
    </section>
  </div>
</form>

<script>
function syncMethod() {
  const method = document.querySelector('input[name="method"]:checked').value;
  document.getElementById('easeBox').style.display = (method === 'body') ? '' : 'none';
}
function syncUnit() {
  const label = document.getElementById('unitSelect').value === 'cm' ? 'cm' : 'in';
  document.querySelectorAll('.unit-suffix').forEach(el => { el.textContent = label; });
}
syncMethod();
syncUnit();
</script>
