<?php
/** @var array $customer @var array $errors @var string $ret */
$editing = !empty($customer['id']);
$action = url('customer_save');
?>
<div class="page-head">
  <div>
    <h1><i class="fa-solid <?= $editing ? 'fa-user-pen' : 'fa-user-plus' ?> h-ic"></i> <?= $editing ? 'Edit Customer' : 'New Customer' ?></h1>
    <p class="muted"><i class="fa-solid fa-circle-info"></i> Only the name is required — other details can be added later.</p>
  </div>
</div>

<section class="card card-narrow">
  <form method="post" action="<?= e($action) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $customer['id'] ?>"><?php endif; ?>
    <input type="hidden" name="ret" value="<?= e($ret) ?>">

    <div class="form-grid">
      <label class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
        <span>Full Name *</span>
        <input type="text" name="name" required maxlength="80" value="<?= e($customer['name'] ?? '') ?>">
        <?php if (isset($errors['name'])): ?><small class="err"><?= e($errors['name']) ?></small><?php endif; ?>
      </label>

      <label class="field <?= isset($errors['phone']) ? 'has-error' : '' ?>">
        <span>Phone / WhatsApp</span>
        <input type="tel" name="phone" maxlength="20" placeholder="0300-1234567" value="<?= e($customer['phone'] ?? '') ?>">
        <?php if (isset($errors['phone'])): ?><small class="err"><?= e($errors['phone']) ?></small><?php endif; ?>
      </label>

      <label class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
        <span>Email (optional)</span>
        <input type="email" name="email" maxlength="120" placeholder="name@example.com" value="<?= e($customer['email'] ?? '') ?>">
        <?php if (isset($errors['email'])): ?><small class="err"><?= e($errors['email']) ?></small><?php endif; ?>
      </label>

      <label class="field">
        <span>Gender</span>
        <select name="gender">
          <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
            <option value="<?= $g ?>" <?= ($customer['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label class="field">
        <span>City / Address</span>
        <input type="text" name="address" maxlength="120" value="<?= e($customer['address'] ?? '') ?>">
      </label>

      <label class="field field-full">
        <span>Notes / Special Instructions</span>
        <textarea name="notes" rows="3" maxlength="500"><?= e($customer['notes'] ?? '') ?></textarea>
      </label>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Save Changes' : 'Add Customer' ?></button>
      <a class="btn btn-ghost" href="<?= $editing ? e(url('customer', ['id' => $customer['id']])) : e(url('customers')) ?>"><i class="fa-solid fa-xmark"></i> Cancel</a>
    </div>
  </form>
</section>
