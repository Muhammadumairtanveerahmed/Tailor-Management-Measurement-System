<div class="page-head">
  <div>
    <h1><i class="fa-solid fa-scissors h-ic"></i> Orders / Jobs</h1>
    <p class="muted">All jobs, deliveries and payments</p>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" href="<?= e(url('order_new')) ?>"><i class="fa-solid fa-plus"></i> New Order</a>
  </div>
</div>

<section class="card">
  <form class="toolbar toolbar-wrap" method="get" action="index.php">
    <input type="hidden" name="page" value="orders">
    <div class="input-icon search-wrap">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input class="input search" type="search" name="q" placeholder="Order #, customer, phone…" value="<?= e($filters['q']) ?>">
    </div>
    <div class="select-icon"><i class="fa-solid fa-flag"></i>
      <select class="input" name="status">
        <?php foreach ($statuses as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="select-icon"><i class="fa-solid fa-calendar"></i>
      <select class="input" name="due">
        <?php foreach (['' => 'All dates', 'today' => 'Due today', 'overdue' => 'Overdue', 'unpaid' => 'Unpaid'] as $v => $l): ?>
          <option value="<?= e($v) ?>" <?= $filters['due'] === $v ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button class="btn btn-ghost" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
    <a class="btn btn-ghost" href="<?= e(url('orders')) ?>"><i class="fa-solid fa-rotate-left"></i> Reset</a>
  </form>

  <?php if (!$orders): ?>
    <p class="empty"><i class="fa-solid fa-inbox empty-ic"></i><br>No orders found.
      <a href="<?= e(url('order_new')) ?>">Create a new order →</a></p>
  <?php else: ?>
    <div class="table-scroll">
    <table class="table">
      <thead>
      <tr>
        <th><i class="fa-solid fa-hashtag"></i> Order #</th><th><i class="fa-solid fa-user"></i> Customer</th>
        <th><i class="fa-solid fa-shirt"></i> Type</th><th><i class="fa-regular fa-calendar"></i> Ordered</th>
        <th><i class="fa-solid fa-truck"></i> Delivery</th><th><i class="fa-solid fa-flag"></i> Status</th>
        <th class="ta-r"><i class="fa-solid fa-wallet"></i> Total</th><th class="ta-r"><i class="fa-solid fa-hourglass-half"></i> Balance</th><th></th>
      </tr>
      </thead>
      <tbody>
      <?php foreach ($orders as $o):
          $bal = (float) $o['total'] - (float) $o['paid'];
          $late = $o['delivery_date'] && $o['delivery_date'] < today() && !is_delivered_or_cancelled($o['status']);
          ?>
        <tr class="<?= $late ? 'row-late' : '' ?>">
          <td><a href="<?= e(url('order', ['id' => $o['id']])) ?>"><strong><?= e($o['order_no']) ?></strong></a></td>
          <td>
            <a href="<?= e(url('customer', ['id' => $o['customer_id']])) ?>"><?= e($o['customer_name']) ?></a>
            <div class="muted small mono"><i class="fa-solid fa-phone"></i> <?= e($o['customer_phone'] ?? '') ?></div>
          </td>
          <td><?= e($o['type']) ?> <span class="muted small">×<?= (int) $o['pieces'] ?></span></td>
          <td class="muted"><?= e(fmt_date($o['order_date'])) ?></td>
          <td>
            <?= e(fmt_date($o['delivery_date'])) ?>
            <?php if ($late): ?><div class="small text-danger"><i class="fa-solid fa-triangle-exclamation"></i> late</div><?php endif; ?>
          </td>
          <td><?= status_badge($o['status']) ?></td>
          <td class="ta-r mono"><?= e(money((float) $o['total'])) ?></td>
          <td class="ta-r mono <?= $bal > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($bal)) ?></td>
          <td class="ta-r nowrap">
            <a class="btn btn-sm btn-ghost" target="_blank" href="<?= e(url('order_print', ['id' => $o['id']])) ?>"><i class="fa-solid fa-print"></i></a>
            <a class="btn btn-sm btn-ghost" href="<?= e(url('order_edit', ['id' => $o['id']])) ?>"><i class="fa-solid fa-pen"></i></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  <?php endif; ?>
</section>
