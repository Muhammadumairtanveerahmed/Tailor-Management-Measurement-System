<?php
/** @var array $stats */
$s = settings_all();
?>
<div class="page-head">
  <div>
    <h1><i class="fa-solid fa-gauge-high h-ic"></i> Dashboard</h1>
    <p class="muted"><i class="fa-regular fa-calendar"></i> <?= e(date('l, d M Y')) ?> · <?= e($s['shop_name'] ?? '') ?></p>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" href="<?= e(url('order_new')) ?>"><i class="fa-solid fa-plus"></i> New Order</a>
    <a class="btn btn-ghost" href="<?= e(url('customers')) ?>"><i class="fa-solid fa-users"></i> Customers</a>
  </div>
</div>

<div class="stats">
  <a class="stat" href="<?= e(url('orders')) ?>">
    <span class="stat-ic bg-info"><i class="fa-solid fa-scissors"></i></span>
    <span class="stat-num"><?= (int) $stats['open'] ?></span>
    <span class="stat-label">Open Orders</span>
  </a>
  <a class="stat <?= $stats['overdue'] > 0 ? 'stat-danger' : '' ?>" href="<?= e(url('orders', ['due' => 'overdue'])) ?>">
    <span class="stat-ic bg-danger"><i class="fa-solid fa-clock"></i></span>
    <span class="stat-num"><?= (int) $stats['overdue'] ?></span>
    <span class="stat-label">Overdue</span>
  </a>
  <a class="stat" href="<?= e(url('orders', ['due' => 'today'])) ?>">
    <span class="stat-ic bg-warn"><i class="fa-solid fa-truck"></i></span>
    <span class="stat-num"><?= (int) $stats['today_delivery'] ?></span>
    <span class="stat-label">Delivery Today</span>
  </a>
  <a class="stat" href="<?= e(url('orders', ['status' => 'Ready'])) ?>">
    <span class="stat-ic bg-success"><i class="fa-solid fa-circle-check"></i></span>
    <span class="stat-num"><?= (int) $stats['ready'] ?></span>
    <span class="stat-label">Ready / To Deliver</span>
  </a>
  <a class="stat" href="<?= e(url('customers')) ?>">
    <span class="stat-ic bg-violet"><i class="fa-solid fa-users"></i></span>
    <span class="stat-num"><?= (int) $stats['customers'] ?></span>
    <span class="stat-label">Customers</span>
  </a>
  <div class="stat">
    <span class="stat-ic bg-teal"><i class="fa-solid fa-calendar-day"></i></span>
    <span class="stat-num"><?= (int) $stats['month_orders'] ?></span>
    <span class="stat-label">Orders This Month</span>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <div class="card-head">
      <h2><span class="h-ic bg-danger"><i class="fa-solid fa-triangle-exclamation"></i></span> Overdue Orders</h2>
      <a class="btn btn-sm btn-ghost" href="<?= e(url('orders', ['due' => 'overdue'])) ?>">View all <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <?php if (!$overdue): ?>
      <p class="empty"><i class="fa-solid fa-circle-check empty-ic"></i><br>No orders are overdue.</p>
    <?php else: ?>
      <table class="table">
        <thead><tr><th><i class="fa-solid fa-hashtag"></i> Order</th><th><i class="fa-solid fa-user"></i> Customer</th><th><i class="fa-regular fa-calendar"></i> Delivery</th><th class="ta-r"><i class="fa-solid fa-wallet"></i> Bal.</th></tr></thead>
        <tbody>
        <?php foreach ($overdue as $o): ?>
          <tr>
            <td><a href="<?= e(url('order', ['id' => $o['id']])) ?>"><i class="fa-solid fa-link"></i> <?= e($o['order_no']) ?></a></td>
            <td><?= e($o['customer_name']) ?></td>
            <td class="text-danger"><i class="fa-solid fa-clock"></i> <?= e(fmt_date($o['delivery_date'])) ?></td>
            <td class="ta-r"><?= e(money((float) $o['total'] - (float) $o['paid'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-head">
      <h2><span class="h-ic bg-teal"><i class="fa-solid fa-sack-dollar"></i></span> Financial Summary (This Month)</h2>
    </div>
    <div class="fin">
      <div class="fin-row"><span><i class="fa-solid fa-file-invoice-dollar ic-m"></i> Billed</span><strong><?= e(money($stats['month_billed'])) ?></strong></div>
      <div class="fin-row"><span><i class="fa-solid fa-circle-down ic-m ic-success"></i> Received</span><strong class="text-success"><?= e(money($stats['month_received'])) ?></strong></div>
      <div class="fin-row"><span><i class="fa-solid fa-hourglass-half ic-m ic-danger"></i> Outstanding (total)</span><strong class="text-danger"><?= e(money($stats['due'])) ?></strong></div>
    </div>
    <div class="card-head" style="margin-top:18px">
      <h2><span class="h-ic bg-info"><i class="fa-solid fa-clock-rotate-left"></i></span> Recent Activity</h2>
    </div>
    <?php if (!$activity): ?>
      <p class="empty"><i class="fa-solid fa-inbox empty-ic"></i><br>No activity recorded yet.</p>
    <?php else: ?>
      <ul class="activity">
        <?php foreach ($activity as $a): ?>
          <li>
            <span class="act-dot"></span>
            <div>
              <strong><?= e(str_replace('.', ' › ', $a['action'])) ?></strong>
              <span class="muted"><?= e($a['user_name'] ?? 'system') ?> · <?= e($a['detail'] ?? '') ?></span>
            </div>
            <time><?= e(date('d M H:i', strtotime($a['created_at']))) ?></time>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<section class="card">
  <div class="card-head">
    <h2><span class="h-ic bg-violet"><i class="fa-solid fa-list-check"></i></span> Latest Orders</h2>
    <a class="btn btn-sm btn-ghost" href="<?= e(url('orders')) ?>">All orders <i class="fa-solid fa-arrow-right"></i></a>
  </div>
  <?php if (!$latest): ?>
    <p class="empty"><i class="fa-solid fa-scissors empty-ic"></i><br>No orders yet.
      <a href="<?= e(url('order_new')) ?>">Create your first order →</a></p>
  <?php else: ?>
    <div class="table-scroll">
    <table class="table">
      <thead>
      <tr><th><i class="fa-solid fa-hashtag"></i> Order #</th><th><i class="fa-solid fa-user"></i> Customer</th>
        <th><i class="fa-solid fa-shirt"></i> Type</th><th><i class="fa-regular fa-calendar"></i> Ordered</th>
        <th><i class="fa-solid fa-truck"></i> Delivery</th><th><i class="fa-solid fa-flag"></i> Status</th>
        <th class="ta-r"><i class="fa-solid fa-wallet"></i> Balance</th></tr>
      </thead>
      <tbody>
      <?php foreach ($latest as $o): ?>
        <tr>
          <td><a href="<?= e(url('order', ['id' => $o['id']])) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
          <td><?= e($o['customer_name']) ?><div class="muted small"><i class="fa-solid fa-phone"></i> <?= e($o['customer_phone'] ?? '') ?></div></td>
          <td><?= e($o['type']) ?> <span class="muted small">×<?= (int) $o['pieces'] ?></span></td>
          <td><?= e(fmt_date($o['order_date'])) ?></td>
          <td><?= e(fmt_date($o['delivery_date'])) ?></td>
          <td><?= status_badge($o['status']) ?></td>
          <td class="ta-r"><?= e(money((float) $o['total'] - (float) $o['paid'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  <?php endif; ?>
</section>
