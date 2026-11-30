<?php
/** @var array $customer @var array $order @var array $measurements @var array $errors */
$editing = !empty($order['id']);
$val = static fn(string $k, string $d = '') => e((string) ($order[$k] ?? $d));
?>
<div class="page-head">
  <div>
    <p class="crumb-sm"><a href="<?= e(url('orders')) ?>"><i class="fa-solid fa-scissors"></i> Orders</a> / <?= $editing ? 'Edit' : 'New' ?></p>
    <h1><i class="fa-solid <?= $editing ? 'fa-pen-to-square' : 'fa-file-circle-plus' ?> h-ic"></i> <?= $editing ? 'Edit Order ' . e($order['order_no']) : 'New Order' ?></h1>
    <p class="muted">
      <i class="fa-solid fa-user"></i> Customer:
      <a href="<?= e(url('customer', ['id' => $customer['id']])) ?>"><strong><?= e($customer['name']) ?></strong></a>
      <?php if (!empty($customer['code'])): ?><span class="muted mono">(<?= e($customer['code']) ?>)</span><?php endif; ?>
      · <a href="<?= e(url('measurement_new', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-ruler-combined"></i> New Measurement</a>
    </p>
  </div>
</div>

<form method="post" action="<?= e(url('order_save')) ?>" novalidate>
  <?= csrf_field() ?>
  <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $order['id'] ?>"><?php endif; ?>
  <input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>">

  <div class="grid-2">
    <section class="card">
      <div class="card-head"><h2><span class="h-ic bg-violet"><i class="fa-solid fa-clipboard-list"></i></span> 1 · Order Details</h2></div>
      <div class="form-grid">
        <label class="field">
          <span>Order Type</span>
          <select name="type">
            <?php foreach ($types as $t): ?>
              <option value="<?= e($t) ?>" <?= ($order['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="field <?= isset($errors['pieces']) ? 'has-error' : '' ?>">
          <span>Pieces</span>
          <input type="number" name="pieces" min="1" max="99" value="<?= $val('pieces', '1') ?>">
          <?php if (isset($errors['pieces'])): ?><small class="err"><?= e($errors['pieces']) ?></small><?php endif; ?>
        </label>

        <label class="field">
          <span>Fabric</span>
          <input type="text" name="fabric" maxlength="80" placeholder="Baith, Lawn, Cotton…" value="<?= $val('fabric') ?>">
        </label>

        <label class="field">
          <span>Fabric Qty (yard/meter)</span>
          <input type="text" name="fabric_qty" maxlength="20" placeholder="3.5 m" value="<?= $val('fabric_qty') ?>">
        </label>

        <label class="field <?= isset($errors['order_date']) ? 'has-error' : '' ?>">
          <span>Order Date</span>
          <input type="date" name="order_date" value="<?= $val('order_date', today()) ?>">
          <?php if (isset($errors['order_date'])): ?><small class="err"><?= e($errors['order_date']) ?></small><?php endif; ?>
        </label>

        <label class="field <?= isset($errors['delivery_date']) ? 'has-error' : '' ?>">
          <span>Delivery Date</span>
          <input type="date" name="delivery_date" value="<?= $val('delivery_date') ?>">
          <?php if (isset($errors['delivery_date'])): ?><small class="err"><?= e($errors['delivery_date']) ?></small><?php endif; ?>
        </label>

        <label class="field">
          <span>Status</span>
          <select name="status">
            <?php foreach (ORDER_STATUSES as $st): ?>
              <option value="<?= e($st) ?>" <?= ($order['status'] ?? 'Pending') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="field <?= isset($errors['measurement_id']) ? 'has-error' : '' ?>">
          <span>Attach Measurement</span>
          <select name="measurement_id">
            <option value="">— No measurement —</option>
            <?php foreach ($measurements as $m): ?>
              <option value="<?= (int) $m['id'] ?>" <?= (string) ($order['measurement_id'] ?? '') === (string) $m['id'] ? 'selected' : '' ?>>
                <?= e(($m['title'] ?: 'Measurement') . ' · ' . $m['garment']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['measurement_id'])): ?><small class="err"><?= e($errors['measurement_id']) ?></small><?php endif; ?>
          <small class="hint-small">Attached measurements are printed on the job slip automatically.</small>
        </label>
      </div>
    </section>

    <section class="card">
      <div class="card-head"><h2><span class="h-ic bg-success"><i class="fa-solid fa-sack-dollar"></i></span> 2 · Payment</h2></div>
      <div class="form-grid">
        <label class="field <?= isset($errors['total']) ? 'has-error' : '' ?>">
          <span>Total Amount (<?= e(settings_get('currency_symbol', 'Rs.')) ?>)</span>
          <input type="number" name="total" min="0" step="1" value="<?= $val('total') ?>">
          <?php if (isset($errors['total'])): ?><small class="err"><?= e($errors['total']) ?></small><?php endif; ?>
        </label>
        <label class="field <?= isset($errors['paid']) ? 'has-error' : '' ?>">
          <span>Advance / Received</span>
          <input type="number" name="paid" min="0" step="1" value="<?= $val('paid') ?>">
          <?php if (isset($errors['paid'])): ?><small class="err"><?= e($errors['paid']) ?></small><?php endif; ?>
        </label>
        <div class="field field-full due-box">
          <span>Balance Remaining</span>
          <strong id="dueAmount" data-currency="<?= e(settings_get('currency_symbol', 'Rs.')) ?>">—</strong>
        </div>
        <label class="field field-full">
          <span>Payment Note</span>
          <input type="text" name="payment_note" maxlength="160" placeholder="e.g. balance on delivery" value="<?= $val('payment_note') ?>">
        </label>
        <label class="field field-full">
          <span>Order Notes / Style instructions</span>
          <textarea name="notes" rows="4" maxlength="800" placeholder="e.g. Collar band, 2 side pockets, pleats, loose fit…"><?= $val('notes') ?></textarea>
        </label>
      </div>
    </section>
  </div>

  <div class="form-actions sticky-actions">
    <button class="btn btn-primary btn-lg" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Save Changes' : 'Create Order' ?></button>
    <a class="btn btn-ghost" href="<?= $editing ? e(url('order', ['id' => $order['id']])) : e(url('orders')) ?>"><i class="fa-solid fa-xmark"></i> Cancel</a>
  </div>
</form>
