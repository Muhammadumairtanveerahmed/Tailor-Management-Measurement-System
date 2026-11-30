<?php
$s = settings_all();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · <?= e($s['shop_name'] ?? 'TailorPro') ?></title>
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
<body class="login-page">
<div class="login-card">
  <button class="theme-btn login-theme" id="themeToggle" type="button" aria-label="Switch to dark mode" title="Switch to dark mode" aria-pressed="false">
    <i class="fa-solid fa-moon"></i><i class="fa-solid fa-sun"></i>
  </button>
  <div class="login-brand">
    <span class="brand-mark big"><i class="fa-solid fa-scissors"></i></span>
    <h1><?= e($s['shop_name'] ?? 'TailorPro') ?></h1>
    <p><?= e($s['shop_tagline'] ?? 'Tailor Management System') ?></p>
  </div>

  <?php foreach (($flashes ?? []) as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>">
      <span><i class="fa-solid fa-circle-info"></i> <?= e($f['message']) ?></span>
    </div>
  <?php endforeach; ?>
  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><span><i class="fa-solid fa-circle-xmark"></i> <?= e($error) ?></span></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('login')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <label class="field">
      <span><i class="fa-solid fa-user"></i> Username</span>
      <div class="input-icon">
        <i class="fa-solid fa-user"></i>
        <input type="text" name="username" required autofocus maxlength="30" placeholder="admin" value="<?= e($_POST['username'] ?? '') ?>">
      </div>
    </label>
    <label class="field">
      <span><i class="fa-solid fa-lock"></i> Password</span>
      <div class="input-icon">
        <i class="fa-solid fa-lock"></i>
        <input type="password" name="password" required maxlength="100" placeholder="••••••••">
        <button type="button" class="peek" onclick="var p=this.previousElementSibling;p.type=p.type==='password'?'text':'password';this.innerHTML='<i class=&quot;fa-solid fa-eye'+(p.type==='password'?'':'-slash')+'&quot;></i>'"><i class="fa-solid fa-eye"></i></button>
      </div>
    </label>
    <button class="btn btn-primary btn-block btn-lg" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Login</button>
  </form>

  <p class="login-hint"><i class="fa-solid fa-circle-info"></i> First time? Default: <code>admin / admin123</code> — change the password under <strong>Users</strong> after logging in.</p>
</div>
<script src="assets/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
