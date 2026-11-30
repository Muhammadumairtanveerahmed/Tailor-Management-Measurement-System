<div class="page-head">
  <div>
    <h1><i class="fa-solid fa-gear h-ic"></i> Settings</h1>
    <p class="muted"><i class="fa-solid fa-circle-info"></i> Shop name, currency and order number prefix</p>
  </div>
</div>

<section class="card card-narrow">
  <form method="post" action="<?= e(url('settings')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <label class="field"><span>Shop Name</span>
        <input type="text" name="shop_name" maxlength="80" value="<?= e($settings['shop_name'] ?? '') ?>"></label>
      <label class="field"><span>Tagline</span>
        <input type="text" name="shop_tagline" maxlength="120" value="<?= e($settings['shop_tagline'] ?? '') ?>"></label>
      <label class="field"><span>Address</span>
        <input type="text" name="shop_address" maxlength="160" value="<?= e($settings['shop_address'] ?? '') ?>"></label>
      <label class="field"><span>Phone</span>
        <input type="text" name="shop_phone" maxlength="30" value="<?= e($settings['shop_phone'] ?? '') ?>"></label>
      <label class="field"><span>Currency symbol</span>
        <input type="text" name="currency_symbol" maxlength="6" value="<?= e($settings['currency_symbol'] ?? 'Rs.') ?>"></label>
      <label class="field"><span>Order number prefix</span>
        <input type="text" name="order_prefix" maxlength="6" pattern="[A-Za-z0-9]+"
               value="<?= e($settings['order_prefix'] ?? 'ORD') ?>">
        <small class="hint-small">Example: ORD → ORD-1001, ORD-1002 …</small></label>
      <label class="field field-full"><span>Default Loosing (reference note)</span>
        <input type="text" name="default_loosing" maxlength="120" value="<?= e($settings['default_loosing'] ?? '') ?>"></label>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Settings</button>
    </div>
  </form>
</section>

<div class="grid-2">
  <section class="card">
    <div class="card-head"><h2>System info</h2></div>
    <dl class="dl">
      <dt>App</dt><dd>TailorPro v<?= APP_VERSION ?></dd>
      <dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd>
      <dt>Database</dt><dd><?= DB_DRIVER === 'mysql' ? 'MySQL / MariaDB · ' . e(DB_NAME) : 'SQLite · ' . e(DB_FILE) ?></dd>
      <dt>Backup</dt><dd><?= DB_DRIVER === 'mysql'
          ? 'Export the <code>' . e(DB_NAME) . '</code> database with <code>mysqldump</code>.'
          : 'Copy <code>data/tailor.sqlite</code> — the complete database is in that single file.' ?></dd>
    </dl>
  </section>
  <section class="card">
    <div class="card-head"><h2>Security notes</h2></div>
    <ul class="bullets">
      <li>Every POST form includes a <strong>CSRF token</strong>.</li>
      <li>Passwords are stored as <strong>bcrypt hashes</strong> (never in plain text).</li>
      <li>Login is throttled after 5 failed attempts and the session ID is regenerated.</li>
      <li>All inputs use <strong>prepared statements</strong> (SQL injection safe).</li>
      <li>Always use <strong>HTTPS</strong> in production (Let's Encrypt / hosting panel).</li>
      <li>The <code>data/</code> folder must not be web-accessible.</li>
    </ul>
  </section>
</div>
