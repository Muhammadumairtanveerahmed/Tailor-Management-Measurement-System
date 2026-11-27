<?php /** @var array $customer @var array $measurements */ ?>
<div class="page-head">
  <div>
    <p class="crumb-sm"><a href="<?= e(url('customers')) ?>"><i class="fa-solid fa-users"></i> Customers</a> /
      <a href="<?= e(url('customer', ['id' => $customer['id']])) ?>"><?= e($customer['name']) ?></a> /
      Measurement History</p>
    <h1><i class="fa-solid fa-clock-rotate-left h-ic"></i> Measurement History</h1>
    <p class="muted"><i class="fa-solid fa-user"></i> <?= e($customer['name']) ?>
      &nbsp;·&nbsp; <i class="fa-solid fa-phone"></i> <?= e($customer['phone'] ?: 'No phone') ?>
      &nbsp;·&nbsp; <?= count($measurements) ?> saved profile<?= count($measurements) === 1 ? '' : 's' ?></p>
  </div>
  <div class="head-actions">
    <a class="btn btn-ghost" href="<?= e(url('customer', ['id' => $customer['id']])) ?>"><i class="fa-solid fa-eye"></i> View Profile</a>
    <a class="btn btn-primary" href="<?= e(url('measurement_new', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-plus"></i> Add Measurement</a>
    <a class="btn btn-ghost" href="<?= e(url('order_new', ['customer_id' => $customer['id']])) ?>"><i class="fa-solid fa-scissors"></i> Create Stitching Order</a>
  </div>
</div>

<section class="card">
  <?php if (!$measurements): ?>
    <p class="empty"><i class="fa-solid fa-ruler empty-ic"></i><br>No measurement profiles saved yet.
      <a href="<?= e(url('measurement_new', ['customer_id' => $customer['id']])) ?>">Add the first measurement →</a></p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="table">
        <thead>
        <tr>
          <th><i class="fa-solid fa-clipboard-list"></i> Profile</th>
          <th><i class="fa-solid fa-ruler-combined"></i> Method</th>
          <th><i class="fa-solid fa-ruler"></i> Unit</th>
          <th><i class="fa-solid fa-user-gear"></i> Fitting</th>
          <th><i class="fa-solid fa-hand"></i> Ease</th>
          <th><i class="fa-regular fa-calendar"></i> Saved</th>
          <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($measurements as $m): ?>
          <tr>
            <td><strong><?= e($m['title'] ?: 'Measurement') ?></strong>
              <div class="muted small"><?= e($m['garment']) ?></div></td>
            <td>
              <span class="badge badge-<?= $m['method'] === 'suit' ? 'info' : 'success' ?>">
                <i class="fa-solid <?= $m['method'] === 'suit' ? 'fa-shirt' : 'fa-person' ?>"></i>
                <?= e(MEASUREMENT_METHODS[$m['method']] ?? 'Body Measurement') ?>
              </span>
            </td>
            <td class="mono"><?= e(MEASUREMENT_UNITS[$m['unit']] ?? 'Inches') ?></td>
            <td><?= e($m['fitting'] ?: 'Regular') ?></td>
            <td><?= $m['method'] === 'body' ? e($m['ease'] ?: '—') : '<span class="muted">Not applied</span>' ?></td>
            <td class="muted"><?= e(fmt_date($m['updated_at'] ?: $m['created_at'])) ?></td>
            <td class="ta-r nowrap">
              <a class="btn btn-sm btn-ghost" target="_blank" href="<?= e(url('measurement_print', ['id' => $m['id']])) ?>"><i class="fa-solid fa-print"></i></a>
              <a class="btn btn-sm btn-ghost" href="<?= e(url('measurement_edit', ['id' => $m['id']])) ?>"><i class="fa-solid fa-pen"></i></a>
              <a class="btn btn-sm btn-ghost" href="<?= e(url('measurement_new', ['customer_id' => $customer['id'], 'copy' => $m['id']])) ?>"><i class="fa-solid fa-copy"></i></a>
              <?php if (is_admin()): ?>
                <form method="post" action="<?= e(url('measurement_delete', ['id' => $m['id']])) ?>" class="inline"
                      onsubmit="return confirm('Delete this measurement profile?')">
                  <?= csrf_field() ?>
                  <button class="btn btn-sm btn-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
