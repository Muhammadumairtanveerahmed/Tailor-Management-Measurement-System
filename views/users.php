<?php /** @var array $users @var array $errors @var ?array $editUser */
$eu = $editUser ?? null;
?>
<div class="page-head">
  <div>
    <h1><i class="fa-solid fa-user-shield h-ic"></i> Users</h1>
    <p class="muted"><i class="fa-solid fa-circle-info"></i> Administrators have full access; staff can manage orders and customers.</p>
  </div>
</div>

<?php foreach ($errors as $err): ?><div class="alert alert-danger"><span><i class="fa-solid fa-circle-xmark"></i> <?= e($err) ?></span></div><?php endforeach; ?>

<div class="grid-2">
  <section class="card">
    <div class="card-head"><h2>Existing Users</h2></div>
    <table class="table table-compact">
      <thead><tr><th>Username</th><th>Name</th><th>Role</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td class="mono"><?= e($u['username']) ?></td>
          <td><?= e($u['name']) ?></td>
          <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-warn' : 'badge-info' ?>"><?= e($u['role']) ?></span></td>
          <td><?= $u['active'] ? '<span class="badge badge-success">active</span>' : '<span class="badge badge-danger">disabled</span>' ?>
            <?php if (!empty($u['must_change_password'])): ?><span class="badge badge-warn" title="Password must be changed at next login">temporary password</span><?php endif; ?></td>
          <td class="ta-r nowrap">
            <a class="btn btn-sm btn-ghost" href="<?= e(url('users', ['edit' => $u['id']])) ?>"><i class="fa-solid fa-pen"></i></a>
            <?php if ((int) $u['id'] !== current_user_id()): ?>
              <form method="post" action="<?= e(url('users')) ?>" class="inline"
                    data-confirm="Delete this user?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
              </form>
            <?php else: ?><span class="muted small">you</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <p class="hint">Login/logout history: <a href="<?= e(url('dashboard')) ?>">Dashboard → Activity</a></p>
  </section>

  <section class="card">
    <div class="card-head">
      <h2><i class="fa-solid <?= $eu ? 'fa-user-pen' : 'fa-user-plus' ?> h-ic"></i> <?= $eu ? 'Update User: ' . e($eu['username']) : 'Add User' ?></h2>
      <?php if ($eu): ?><a class="btn btn-sm btn-ghost" href="<?= e(url('users')) ?>"><i class="fa-solid fa-xmark"></i> Cancel</a><?php endif; ?>
    </div>
    <form method="post" action="<?= e(url('users')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int) ($eu['id'] ?? 0) ?>">
      <div class="form-grid">
        <label class="field"><span>Full Name *</span>
          <input type="text" name="name" required maxlength="60" value="<?= e($eu['name'] ?? '') ?>"></label>
        <label class="field"><span>Username *</span>
          <input type="text" name="username" required maxlength="30" pattern="[A-Za-z0-9_.\-]{3,30}"
                 value="<?= e($eu['username'] ?? '') ?>"></label>
        <label class="field"><span>Password <?= $eu ? '(leave blank to keep unchanged)' : '*' ?></span>
          <input type="password" name="password" minlength="10" maxlength="100" autocomplete="new-password"></label>
        <label class="field"><span>Role</span>
          <select name="role">
            <option value="staff" <?= ($eu['role'] ?? 'staff') === 'staff' ? 'selected' : '' ?>>staff</option>
            <option value="admin" <?= ($eu['role'] ?? '') === 'admin' ? 'selected' : '' ?>>admin</option>
          </select></label>
        <label class="field"><span>Status</span>
          <select name="active">
            <option value="1" <?= (int) ($eu['active'] ?? 1) === 1 ? 'selected' : '' ?>>Active</option>
            <option value="0" <?= (int) ($eu['active'] ?? 1) === 0 ? 'selected' : '' ?>>Disabled</option>
          </select></label>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $eu ? 'Save Changes' : 'Add User' ?></button>
      </div>
    </form>
    <p class="hint">Passwords must be at least 10 characters with uppercase, lowercase and a number. They are stored as bcrypt hashes. New passwords for other users take effect at their next login.</p>
  </section>
</div>
