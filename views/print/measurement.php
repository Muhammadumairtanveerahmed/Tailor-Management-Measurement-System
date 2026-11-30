<?php
/** Measurement slip – printable */
$s = settings_all();
$hasVal = fn(string $k) => isset($m['data'][$k]) && $m['data'][$k] !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<link rel="stylesheet" href="assets/vendor/css/all.min.css">
<style>
  @page { size: A4; margin: 12mm; }
  * { box-sizing: border-box; }
  body { font-family: "Segoe UI", Arial, sans-serif; color: #111; margin: 0; font-size: 13px; }
  .sheet { max-width: 800px; margin: 0 auto; padding: 14px; }
  .head { display: flex; justify-content: space-between; align-items: flex-start;
          border-bottom: 3px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
  .shop { font-size: 22px; font-weight: 800; letter-spacing: -.5px; }
  .shop small { display: block; font-size: 12px; font-weight: 500; color: #555; }
  .title { text-align: right; }
  .title h1 { margin: 0; font-size: 18px; }
  .cust { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px 14px; margin-bottom: 14px;
          background: #f4f6f8; border: 1px solid #e2e6ea; padding: 10px; border-radius: 6px; }
  .cust div span { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .6px; color: #666; }
  .cust div strong { font-size: 14px; }
  h2.sec { font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin: 16px 0 6px;
           color: #0f172a; border-left: 4px solid #0ea5a4; padding-left: 8px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #d7dce1; padding: 7px 9px; text-align: left; }
  th { background: #f4f6f8; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; }
  td.val { width: 110px; font-weight: 700; font-size: 15px; text-align: center; }
  td.val.empty { background: repeating-linear-gradient(45deg,#fff,#fff 6px,#f7f7f7 6px,#f7f7f7 12px); }
  .notes { border: 1px dashed #94a3b8; padding: 8px 10px; min-height: 52px; border-radius: 6px; white-space: pre-wrap; }
  .hint { font-size: 11px; color: #64748b; margin: 4px 0 0; }
  .foot { display: flex; justify-content: space-between; margin-top: 26px; font-size: 12px; color: #333; }
  .sign { text-align: center; width: 180px; border-top: 1px solid #333; padding-top: 4px; }
  .screen-bar { background: #0f172a; color: #fff; padding: 8px 14px; display: flex; gap: 8px;
                justify-content: space-between; align-items: center; }
  .screen-bar button, .screen-bar a { background: #0ea5a4; color: #fff; border: 0; padding: 7px 14px;
                border-radius: 5px; font-size: 13px; cursor: pointer; text-decoration: none; }
  @media print { .screen-bar { display: none; } }
</style>
</head>
<body>
<div class="screen-bar">
  <span>Measurement Slip — Preview</span>
  <span>
    <button type="button" data-print><i class="fa-solid fa-print"></i> Print</button>
    <a href="<?= e(url('measurement_edit', ['id' => $m['id']])) ?>"><i class="fa-solid fa-pen"></i> Edit</a>
  </span>
</div>

<div class="sheet">
  <div class="head">
    <div class="shop"><?= e($s['shop_name'] ?? 'Tailor Shop') ?>
      <small><?= e($s['shop_tagline'] ?? '') ?></small>
      <small><?= e($s['shop_address'] ?? '') ?> · <?= e($s['shop_phone'] ?? '') ?></small>
    </div>
    <div class="title">
      <h1>MEASUREMENT SLIP</h1>
      <div class="hint"><?= e($m['garment']) ?> · <?= e(date('d M Y', strtotime($m['updated_at'] ?: $m['created_at']))) ?></div>
    </div>
  </div>

  <div class="cust">
    <div><span>Customer</span><strong><?= e($customer['name']) ?></strong></div>
    <div><span>Code</span><strong><?= e($customer['code']) ?></strong></div>
    <div><span>Phone</span><strong><?= e($customer['phone'] ?: '—') ?></strong></div>
    <div><span>Measurement Title</span><strong><?= e($m['title'] ?: '—') ?></strong></div>
    <div><span>Method</span><strong><?= e(MEASUREMENT_METHODS[$m['method']] ?? 'Body Measurement') ?></strong></div>
    <div><span>Fitting / Unit</span><strong><?= e($m['fitting'] ?: 'Regular') ?> · <?= e(MEASUREMENT_UNITS[$m['unit']] ?? 'Inches') ?></strong></div>
    <?php if (($m['method'] ?? 'body') === 'body'): ?>
      <div><span>Ease Allowance</span><strong><?= e($m['ease'] ?: '—') ?></strong></div>
    <?php endif; ?>
  </div>

  <?php foreach ($groups as $g):
      $fields = array_filter($g['fields'], fn($f) => $hasVal($f[0]));
      if (!$fields) continue; ?>
    <h2 class="sec"><?= e($g['label']) ?></h2>
    <table>
      <?php foreach ($fields as $f): ?>
        <tr>
          <td><strong><?= e($f[1]) ?></strong><div class="hint"><?= e($f[2]) ?></div></td>
          <td class="val"><?= e($m['data'][$f[0]]) ?><?= $f[3] === 'in' ? (($m['unit'] ?? 'in') === 'cm' ? ' cm' : '″') : '' ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endforeach; ?>

  <?php if ($m['notes']): ?>
    <h2 class="sec">Style / Notes</h2>
    <div class="notes"><?= e($m['notes']) ?></div>
  <?php endif; ?>

  <div class="foot">
    <div class="hint">
      ⚠ Loosing: always add 2–3 inches of ease after taking body rounds.<br>
      Measured on: <?= e(date('d M Y')) ?> · <?= e($s['shop_name'] ?? '') ?>
    </div>
    <div class="sign">Customer Signature</div>
    <div class="sign">Tailor Signature</div>
  </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
