<div class="page-head">
  <div>
    <h1><i class="fa-solid fa-users h-ic"></i> Customers</h1>
    <p class="muted"><?= (int) $counts['total'] ?> customers registered</p>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" href="<?= e(url('customer_new')) ?>"><i class="fa-solid fa-user-plus"></i> New Customer</a>
  </div>
</div>

<section class="card">
  <form class="toolbar" method="get" action="index.php">
    <input type="hidden" name="page" value="customers">
    <div class="input-icon search-wrap">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input class="input search" type="search" name="q" placeholder="Search by name, phone or code…  (press /)" value="<?= e($search) ?>" autofocus>
    </div>
    <button class="btn btn-ghost" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    <?php if ($search !== ''): ?><a class="btn btn-ghost" href="<?= e(url('customers')) ?>"><i class="fa-solid fa-xmark"></i> Clear</a><?php endif; ?>
  </form>

  <?php if (!$customers): ?>
    <p class="empty"><i class="fa-solid fa-user-slash empty-ic"></i><br>No customers found.
      <a href="<?= e(url('customer_new')) ?>">Add a new customer →</a></p>
  <?php else: ?>
    <div class="table-scroll">
    <table class="table">
      <thead>
      <tr><th><i class="fa-solid fa-id-badge"></i> Code</th><th><i class="fa-solid fa-user"></i> Name</th>
        <th><i class="fa-solid fa-phone"></i> Phone</th><th><i class="fa-solid fa-venus-mars"></i> Gender</th>
        <th><i class="fa-solid fa-location-dot"></i> Address</th><th><i class="fa-regular fa-clock"></i> Last visit</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td class="mono"><?= e($c['code']) ?></td>
          <td><a href="<?= e(url('customer', ['id' => $c['id']])) ?>"><strong><?= e($c['name']) ?></strong></a></td>
          <td class="mono"><?= e($c['phone'] ?: '—') ?></td>
          <td><?= $c['gender'] === 'Female' ? '<i class="fa-solid fa-venus ic-success"></i>' : '<i class="fa-solid fa-mars" style="color:#2563eb"></i>' ?> <?= e($c['gender'] ?: '—') ?></td>
          <td class="muted"><?= e($c['address'] ?: '—') ?></td>
          <td class="muted"><?= e(fmt_date($c['updated_at'] ?: $c['created_at'])) ?></td>
          <td class="ta-r nowrap">
            <a class="btn btn-sm btn-ghost" href="<?= e(url('customer', ['id' => $c['id']])) ?>"><i class="fa-solid fa-eye"></i> View Profile</a>
            <a class="btn btn-sm btn-ghost" href="<?= e(url('order_new', ['customer_id' => $c['id']])) ?>"><i class="fa-solid fa-plus"></i> Order</a>
            <a class="btn btn-sm btn-ghost" href="<?= e(url('customer_edit', ['id' => $c['id']])) ?>"><i class="fa-solid fa-pen"></i></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  <?php endif; ?>
</section>
