<?php /** @var array $customer @var array $measurements @var array $orders */ ?>
<div class="page-head">
  <div>
    <p class="crumb-sm"><a href="<?= e(url('customers')) ?>"><i class="fa-solid fa-users"></i> Customers</a> / <?= e($customer['code']) ?></p>
    <h1><i class="fa-solid fa-user-tag h-ic"></i> <?= e($customer['name']) ?></h1>
    <p class="muted">
      <i class="fa-solid fa-phone"></i> <?= e($customer['phone'] ?: 'No phone') ?>
      <?php if (!empty($customer['email'])): ?>&nbsp;·&nbsp; <i class="fa-solid fa-envelope"></i> <?= e($customer['email']) ?><?php endif; ?>
      &nbsp;·&nbsp; <i class="fa-solid fa-venus-mars"></i> <?= e($customer['gender'] ?: '—') ?>
      <?php if ($customer['address']): ?>&nbsp;·&nbsp; <i class="fa-solid fa-location-dot"></i> <?= e($customer['address']) ?><?php endif; ?>
    </p>
    <p class="muted small"><i class="fa-regular fa-calendar-plus"></i>
      Registered: <strong><?= e(fmt_date($customer['created_at'])) ?></strong>
      <?php if (!empty($customer['updated_at'])): ?>&nbsp;·&nbsp; Last updated: <?= e(fmt_date($customer['updated_at'])) ?><?php endif; ?>
    </p>
    <?php if ($customer['notes']): ?><p class="note"><i class="fa-solid fa-pen"></i> <?= e($customer['notes']) ?></p><?php endif; ?>
  </div>
  <div class="head-actions">
    <a class="btn btn-ghost" href="<?= e(url('customer', ['id' => $customer['id']])) ?>"><i class="fa-solid fa-eye"></i> View Profile</a>
    <a class="btn btn-primary" href="<?= e(url('measurement_new', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-ruler-combined"></i> Add Measurement</a>
    <a class="btn btn-ghost" href="<?= e(url('measurement_history', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-clock-rotate-left"></i> Measurement History</a>
    <a class="btn btn-ghost" href="<?= e(url('order_new', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-scissors"></i> Create Stitching Order</a>
    <a class="btn btn-ghost" href="<?= e(url('customer_edit', ['id' => $customer['id']])) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
    <?php if (is_admin()): ?>
      <form method="post" action="<?= e(url('customer_delete', ['id' => $customer['id']])) ?>" class="inline"
            onsubmit="return confirm('This will delete the customer and all related orders and measurements. Continue?')">
        <?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
      </form>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <div class="card-head">
      <h2><span class="h-ic bg-teal"><i class="fa-solid fa-ruler-combined"></i></span> Measurements</h2>
      <a class="btn btn-sm btn-primary" href="<?= e(url('measurement_new', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-plus"></i> Add</a>
    </div>
    <?php if (!$measurements): ?>
      <p class="empty"><i class="fa-solid fa-ruler empty-ic"></i><br>No measurements recorded yet.
        <a href="<?= e(url('measurement_new', ['customer_id' => $customer['id']])) ?>">Add the first measurement →</a></p>
    <?php else: ?>
      <ul class="m-list">
        <?php foreach ($measurements as $m): ?>
          <li>
            <div>
              <strong><i class="fa-solid fa-clipboard-list ic-m"></i><?= e($m['title'] ?: 'Measurement') ?></strong>
              <div class="muted small"><?= e($m['garment']) ?> · <?= e(fmt_date($m['updated_at'] ?: $m['created_at'])) ?></div>
              <div class="chips">
                <?php
                $preview = [];
                foreach (['chest', 'waist', 'hip', 'kameez_length', 'sw_length', 'paincha'] as $k) {
                    if (!empty($m['data'][$k])) {
                        $preview[] = $m['data'][$k] . '"';
                    }
                }
                ?>
                <?php foreach ($preview as $p): ?><span class="chip"><?= e($p) ?></span><?php endforeach; ?>
              </div>
            </div>
            <div class="item-actions">
              <a class="btn btn-sm btn-ghost" target="_blank" href="<?= e(url('measurement_print', ['id' => $m['id']])) ?>"><i class="fa-solid fa-print"></i></a>
              <a class="btn btn-sm btn-ghost" href="<?= e(url('measurement_edit', ['id' => $m['id']])) ?>"><i class="fa-solid fa-pen"></i></a>
              <a class="btn btn-sm btn-ghost" href="<?= e(url('measurement_new', ['customer_id' => $customer['id'], 'copy' => $m['id']])) ?>"><i class="fa-solid fa-copy"></i></a>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head">
      <h2><span class="h-ic bg-violet"><i class="fa-solid fa-scissors"></i></span> Orders / Jobs</h2>
      <a class="btn btn-sm btn-primary" href="<?= e(url('order_new', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-plus"></i> Add</a>
    </div>
    <?php if (!$orders): ?>
      <p class="empty"><i class="fa-solid fa-inbox empty-ic"></i><br>No orders found.</p>
    <?php else: ?>
      <table class="table table-compact">
        <thead><tr><th><i class="fa-solid fa-hashtag"></i> Order</th><th><i class="fa-solid fa-shirt"></i> Type</th>
          <th><i class="fa-solid fa-truck"></i> Delivery</th><th><i class="fa-solid fa-flag"></i> Status</th>
          <th class="ta-r"><i class="fa-solid fa-wallet"></i> Balance</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><a href="<?= e(url('order', ['id' => $o['id']])) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
            <td><?= e($o['type']) ?></td>
            <td><?= e(fmt_date($o['delivery_date'])) ?></td>
            <td><?= status_badge($o['status']) ?></td>
            <td class="ta-r"><?= e(money((float) $o['total'] - (float) $o['paid'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</div>
