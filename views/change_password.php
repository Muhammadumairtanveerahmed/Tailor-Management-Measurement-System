<?php
/** @var array $errors */
$me = auth_user();
$mustChange = $me !== null && (int) ($me['must_change_password'] ?? 0) === 1;
$errors = $errors ?? [];
?>
<div class="page-head">
  <div>
    <h1><i class="fa-solid fa-key h-ic"></i> Change Password</h1>
    <p class="muted"><i class="fa-solid fa-shield-halved"></i>
      Use a strong password that you do not use on any other website.</p>
  </div>
</div>

<section class="card card-narrow">
  <?php if ($mustChange): ?>
    <div class="alert alert-warning">
      <span><i class="fa-solid fa-triangle-exclamation"></i>
        Your account is using a temporary password. Set a new password to continue.</span>
    </div>
  <?php endif; ?>

  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><span><i class="fa-solid fa-circle-xmark"></i> <?= e($err) ?></span></div>
  <?php endforeach; ?>

  <form method="post" action="<?= e(url('change_password')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <div class="form-grid">
      <label class="field field-full">
        <span>Current Password *</span>
        <input type="password" name="current_password" required maxlength="100"
               autocomplete="current-password">
      </label>
      <label class="field">
        <span>New Password *</span>
        <input type="password" name="new_password" required minlength="10" maxlength="100"
               autocomplete="new-password">
      </label>
      <label class="field">
        <span>Confirm New Password *</span>
        <input type="password" name="confirm_password" required minlength="10" maxlength="100"
               autocomplete="new-password">
      </label>
    </div>
    <p class="hint-small"><i class="fa-solid fa-circle-info"></i>
      Minimum 10 characters with at least one uppercase letter, one lowercase letter and one number.</p>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Update Password</button>
      <?php if (!$mustChange): ?>
        <a class="btn btn-ghost" href="<?= e(url('dashboard')) ?>"><i class="fa-solid fa-xmark"></i> Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</section>
