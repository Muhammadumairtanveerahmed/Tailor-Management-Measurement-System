<?php
/**
 * @var string $content
 * @var string $title
 */
$u = auth_user();
$s = settings_all();
$current = get('page', 'dashboard');
$nav = [
    'dashboard' => ['Dashboard', 'fa-gauge-high'],
    'customers' => ['Customers', 'fa-users'],
    'orders' => ['Orders / Jobs', 'fa-scissors'],
    'order_new' => ['New Order', 'fa-plus'],
];
$adminNav = [
    'users' => ['Users', 'fa-user-shield'],
    'settings' => ['Settings', 'fa-gear'],
];
// which nav item should light up for the current page
$activeMap = [
    'dashboard' => ['dashboard'],
    'customers' => ['customers', 'customer', 'customer_new', 'customer_edit'],
    'orders' => ['orders', 'order', 'order_edit', 'order_status'],
    'order_new' => ['order_new'],
    'users' => ['users'],
    'settings' => ['settings'],
];
$activeNav = '';
foreach ($activeMap as $k => $pages) {
    if (in_array($current, $pages, true)) {
        $activeNav = $k;
        break;
    }
}
$initial = strtoupper(substr($u['name'] ?: $u['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="same-origin">
<title><?= e($title ?? 'Dashboard') ?> · <?= e($s['shop_name'] ?? 'TailorPro') ?></title>
<script>
(function () {
  try {
    var saved = localStorage.getItem('tailor-theme');
    if (saved !== 'light' && saved !== 'dark') {
      saved = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    document.documentElement.setAttribute('data-theme', saved);
  } catch (e) {
    document.documentElement.setAttribute('data-theme', 'light');
  }
})();
</script>
<link rel="stylesheet" href="assets/vendor/css/all.min.css?v=<?= APP_VERSION ?>">
<link rel="stylesheet" href="assets/style.css?v=<?= APP_VERSION ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>%E2%9C%82</text></svg>">
</head>
<body>
<div class="app">

  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <span class="brand-mark"><i class="fa-solid fa-scissors"></i></span>
      <div>
        <strong><?= e($s['shop_name'] ?? 'TailorPro') ?></strong>
        <small><?= e($s['shop_tagline'] ?? 'Tailor Management') ?></small>
      </div>
    </div>

    <nav class="nav">
      <p class="nav-title">Menu</p>
      <?php foreach ($nav as $key => [$label, $icon]): ?>
        <a class="<?= $activeNav === $key ? 'active' : '' ?>" href="<?= e(url($key)) ?>">
          <span class="ic"><i class="fa-solid <?= e($icon) ?>"></i></span><?= e($label) ?>
        </a>
      <?php endforeach; ?>

      <?php if (is_admin()): ?>
        <p class="nav-title">Administration</p>
        <?php foreach ($adminNav as $key => [$label, $icon]): ?>
          <a class="<?= $activeNav === $key ? 'active' : '' ?>" href="<?= e(url($key)) ?>">
            <span class="ic"><i class="fa-solid <?= e($icon) ?>"></i></span><?= e($label) ?>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>

      <p class="nav-title">Session</p>
      <form method="post" action="<?= e(url('logout')) ?>" class="nav-form">
        <?= csrf_field() ?>
        <button type="submit" class="nav-link"><span class="ic"><i class="fa-solid fa-right-from-bracket"></i></span> Logout</button>
      </form>
    </nav>

    <div class="sidebar-foot"><i class="fa-solid fa-shield-halved"></i> TailorPro v<?= APP_VERSION ?></div>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn" id="menuToggle" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
      <div class="crumb"><?= e($title ?? '') ?></div>
      <div class="top-actions">
        <button class="theme-btn" id="themeToggle" type="button" aria-label="Switch to dark mode" title="Switch to dark mode" aria-pressed="false">
          <i class="fa-solid fa-moon"></i><i class="fa-solid fa-sun"></i>
        </button>
        <span class="user-chip" title="<?= e($u['name'] ?: $u['username']) ?> (<?= e($u['role']) ?>)">
          <span class="avatar"><?= e($initial) ?></span>
          <span class="user-meta"><strong><?= e($u['name'] ?: $u['username']) ?></strong><small><?= e($u['role']) ?></small></span>
        </span>
        <a class="btn btn-sm btn-primary" href="<?= e(url('order_new')) ?>"><i class="fa-solid fa-plus"></i> New Order</a>
        <a class="btn btn-sm btn-ghost" href="<?= e(url('customer_new')) ?>"><i class="fa-solid fa-user-plus"></i> Customer</a>
      </div>
    </header>

    <?php foreach (take_flashes() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>">
        <span><i class="fa-solid <?= $f['type'] === 'success' ? 'fa-circle-check' : ($f['type'] === 'danger' ? 'fa-circle-xmark' : ($f['type'] === 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-info')) ?>"></i> <?= e($f['message']) ?></span>
        <button class="alert-close" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
      </div>
    <?php endforeach; ?>

    <main class="content">
      <?= $content ?>
    </main>
  </div>
</div>
<script src="assets/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
