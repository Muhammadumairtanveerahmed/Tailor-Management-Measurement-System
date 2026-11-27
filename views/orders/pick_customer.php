<div class="page-head">
  <div>
    <h1><i class="fa-solid fa-user-check h-ic"></i> New Order — Select a Customer</h1>
    <p class="muted">Select a customer first, then enter the measurements and order details.</p>
  </div>
  <div class="head-actions">
    <a class="btn btn-primary" href="<?= e(url('customer_new', ['ret' => 'order'])) ?>"><i class="fa-solid fa-user-plus"></i> New Customer</a>
  </div>
</div>

<section class="card">
  <form class="toolbar" method="get" action="index.php">
    <input type="hidden" name="page" value="order_new">
    <div class="input-icon search-wrap">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input class="input search" type="search" name="find" placeholder="Type a customer name or phone number…"
             value="<?= e(get('find')) ?>" autofocus oninput="filterRows(this)">
    </div>
  </form>

  <?php if (!$customers): ?>
    <p class="empty"><i class="fa-solid fa-user-slash empty-ic"></i><br>No customers available.
      <a href="<?= e(url('customer_new', ['ret' => 'order'])) ?>">Add a customer first →</a></p>
  <?php else: ?>
    <ul class="pick-list" id="pickList">
      <?php foreach ($customers as $c): ?>
        <li data-search="<?= e(strtolower($c['name'] . ' ' . $c['phone'] . ' ' . $c['code'])) ?>">
          <div>
            <i class="fa-solid fa-circle-user ic-m ic-teal"></i>
            <strong><?= e($c['name']) ?></strong>
            <span class="muted mono small"><?= e($c['code']) ?> · <?= e($c['phone'] ?: 'no phone') ?></span>
          </div>
          <a class="btn btn-sm btn-primary" href="<?= e(url('order_new', ['customer_id' => $c['id']])) ?>">Select <i class="fa-solid fa-arrow-right"></i></a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<script>
function filterRows(input){
  const q = input.value.trim().toLowerCase();
  document.querySelectorAll('#pickList li').forEach(li => {
    li.style.display = li.dataset.search.includes(q) ? '' : 'none';
  });
}
</script>
