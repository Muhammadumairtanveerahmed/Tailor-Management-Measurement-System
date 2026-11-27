<?php /** @var array $order */
$o = $order;
$bal = (float) $o['total'] - (float) $o['paid'];
$idx = array_search($o['status'], ORDER_STATUS_STEPS, true);
?>
<div class="page-head">
  <div>
    <p class="crumb-sm"><a href="<?= e(url('orders')) ?>"><i class="fa-solid fa-scissors"></i> Orders</a> / <?= e($o['order_no']) ?></p>
    <h1><i class="fa-solid fa-receipt h-ic"></i> <?= e($o['order_no']) ?> <?= status_badge($o['status']) ?></h1>
    <p class="muted">
      <a href="<?= e(url('customer', ['id' => $o['customer_id']])) ?>"><i class="fa-solid fa-user"></i> <?= e($o['customer_name']) ?></a>
      &nbsp;·&nbsp; <i class="fa-solid fa-phone"></i> <?= e($o['customer_phone'] ?: 'no phone') ?>
      &nbsp;·&nbsp; <i class="fa-solid fa-shirt"></i> <?= e($o['type']) ?> ×<?= (int) $o['pieces'] ?>
    </p>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" target="_blank" href="<?= e(url('order_print', ['id' => $o['id']])) ?>"><i class="fa-solid fa-print"></i> Print Slip</a>
    <a class="btn btn-ghost" href="<?= e(url('order_edit', ['id' => $o['id']])) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
    <?php if (is_admin()): ?>
      <form method="post" action="<?= e(url('order_delete', ['id' => $o['id']])) ?>" class="inline"
            onsubmit="return confirm('This order will be deleted. Continue?')">
        <?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- status stepper -->
<section class="card">
  <div class="steps">
    <?php foreach (ORDER_STATUS_STEPS as $i => $st):
        $done = $idx !== false && $i <= $idx; ?>
      <form method="post" action="<?= e(url('order_status')) ?>" class="step-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
        <input type="hidden" name="status" value="<?= e($st) ?>">
        <button type="submit" class="step <?= $done ? 'done' : '' ?> <?= $o['status'] === $st ? 'current' : '' ?>"
                <?= $o['status'] === $st ? 'disabled' : '' ?> title="Set status to <?= e($st) ?>">
          <?php if ($done): ?><i class="fa-solid fa-check"></i> <?php endif; ?><?= e($st) ?>
        </button>
      </form>
    <?php endforeach; ?>
    <span class="muted small" style="margin-left:auto"><i class="fa-solid fa-hand-pointer"></i> Update status with one click</span>
  </div>
</section>

<div class="grid-2">
  <section class="card">
    <div class="card-head"><h2><span class="h-ic bg-info"><i class="fa-solid fa-clipboard-list"></i></span> Job Detail</h2></div>
    <dl class="dl">
      <dt><i class="fa-regular fa-calendar ic-m"></i> Ordered on</dt><dd><?= e(fmt_date($o['order_date'])) ?></dd>
      <dt><i class="fa-solid fa-truck ic-m"></i> Delivery due</dt>
      <dd class="<?= ($o['delivery_date'] && $o['delivery_date'] < today() && !is_delivered_or_cancelled($o['status'])) ? 'text-danger' : '' ?>">
        <?= e(fmt_date($o['delivery_date'])) ?></dd>
      <dt><i class="fa-solid fa-shirt ic-m"></i> Fabric</dt>
      <dd><?= e($o['fabric'] ?: '—') ?> <?= $o['fabric_qty'] ? '· ' . e($o['fabric_qty']) : '' ?></dd>
      <dt><i class="fa-solid fa-ruler-combined ic-m"></i> Measurement</dt><dd>
        <?php if ($o['measurement_id']): ?>
          <a href="<?= e(url('measurement_edit', ['id' => $o['measurement_id']])) ?>"><?= e($o['measurement_title'] ?: 'Attached Measurement') ?></a>
          · <a target="_blank" href="<?= e(url('measurement_print', ['id' => $o['measurement_id']])) ?>"><i class="fa-solid fa-print"></i> print</a>
        <?php else: ?>—<?php endif; ?>
      </dd>
      <dt><i class="fa-solid fa-pen ic-m"></i> Notes</dt><dd><?= nl2br(e($o['notes'] ?: '—')) ?></dd>
    </dl>
  </section>

  <section class="card">
    <div class="card-head"><h2><span class="h-ic bg-success"><i class="fa-solid fa-sack-dollar"></i></span> Payment</h2></div>
    <div class="fin">
      <div class="fin-row"><span><i class="fa-solid fa-file-invoice-dollar ic-m"></i> Total</span><strong><?= e(money((float) $o['total'])) ?></strong></div>
      <div class="fin-row"><span><i class="fa-solid fa-circle-down ic-m ic-success"></i> Received</span><strong class="text-success"><?= e(money((float) $o['paid'])) ?></strong></div>
      <div class="fin-row fin-total"><span><i class="fa-solid fa-hourglass-half ic-m ic-danger"></i> Balance</span><strong class="<?= $bal > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money(max(0, $bal))) ?></strong></div>
    </div>
    <?php if ($o['payment_note']): ?><p class="note"><i class="fa-solid fa-pen"></i> <?= e($o['payment_note']) ?></p><?php endif; ?>
    <p class="muted small"><i class="fa-solid fa-circle-info"></i> To edit the payment, open
      <a href="<?= e(url('order_edit', ['id' => $o['id']])) ?>">Order Edit</a>.</p>
  </section>
</div>

<?php if (!empty($o['measurement_data'])): ?>
  <section class="card">
    <div class="card-head">
      <h2><span class="h-ic bg-teal"><i class="fa-solid fa-ruler-combined"></i></span> Measurements (<?= e($o['measurement_title'] ?: 'Measurement') ?>)</h2>
      <a class="btn btn-sm btn-ghost" target="_blank" href="<?= e(url('measurement_print', ['id' => $o['measurement_id']])) ?>"><i class="fa-solid fa-print"></i> Print</a>
    </div>
    <?php foreach ($groups as $g):
        $has = array_filter($g['fields'], fn($f) => isset($o['measurement_data'][$f[0]]));
        if (!$has) continue; ?>
      <div class="m-group">
        <h3><i class="fa-solid fa-tag ic-m"></i> <?= e($g['label']) ?></h3>
        <div class="chips">
          <?php foreach ($g['fields'] as $f): if (!isset($o['measurement_data'][$f[0]])) continue; ?>
            <span class="chip chip-lg"><span class="muted"><?= e($f[1]) ?></span>
              <strong><?= e($o['measurement_data'][$f[0]]) ?>″</strong></span>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
