<?php
/** Order job card / delivery slip – printable */
$s = settings_all();
$o = $order;
$bal = max(0, (float) $o['total'] - (float) $o['paid']);
$hasVal = fn(string $k) => isset($o['measurement_data'][$k]) && $o['measurement_data'][$k] !== '';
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
  .head { display: flex; justify-content: space-between; border-bottom: 3px solid #0f172a;
          padding-bottom: 8px; margin-bottom: 12px; }
  .shop { font-size: 22px; font-weight: 800; }
  .shop small { display: block; font-size: 12px; font-weight: 500; color: #555; }
  .title { text-align: right; }
  .ono { font-size: 20px; font-weight: 800; }
  .grid2 { display: grid; grid-template-columns: 1.2fr 1fr; gap: 12px; }
  .box { border: 1px solid #d7dce1; border-radius: 6px; padding: 10px; }
  .box h3 { margin: 0 0 8px; font-size: 11px; letter-spacing: 1px; text-transform: uppercase; color: #0ea5a4; }
  table { width: 100%; border-collapse: collapse; }
  td, th { padding: 5px 6px; border-bottom: 1px solid #eef1f4; text-align: left; }
  td.v { text-align: right; font-weight: 700; }
  tr:last-child td { border-bottom: 0; }
  .measure { columns: 2; column-gap: 18px; }
  .mrow { display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px dotted #cbd5e1;
          break-inside: avoid; }
  .mrow b { font-size: 14px; }
  h2.sec { font-size: 12px; letter-spacing: 1px; text-transform: uppercase; margin: 14px 0 6px;
           color: #0f172a; border-left: 4px solid #0ea5a4; padding-left: 8px; }
  .notes { border: 1px dashed #94a3b8; padding: 8px; min-height: 44px; white-space: pre-wrap; border-radius: 6px; }
  .status { display: inline-block; background: #0f172a; color: #fff; padding: 3px 10px; border-radius: 20px;
            font-size: 12px; letter-spacing: 1px; }
  .due { font-size: 16px; font-weight: 800; color: #dc2626; }
  .foot { display: flex; justify-content: space-between; margin-top: 24px; font-size: 12px; }
  .sign { text-align: center; width: 170px; border-top: 1px solid #333; padding-top: 4px; }
  .screen-bar { background: #0f172a; color: #fff; padding: 8px 14px; display: flex; gap: 8px;
                justify-content: space-between; align-items: center; }
  .screen-bar button, .screen-bar a { background: #0ea5a4; color: #fff; border: 0; padding: 7px 14px;
                border-radius: 5px; font-size: 13px; cursor: pointer; text-decoration: none; }
  @media print { .screen-bar { display: none; } }
</style>
</head>
<body>
<div class="screen-bar">
  <span>Job card / delivery slip</span>
  <span>
    <button type="button" data-print><i class="fa-solid fa-print"></i> Print</button>
    <a href="<?= e(url('order', ['id' => $o['id']])) ?>"><i class="fa-solid fa-arrow-left"></i> Back</a>
  </span>
</div>

<div class="sheet">
  <div class="head">
    <div class="shop"><?= e($s['shop_name'] ?? 'Tailor Shop') ?>
      <small><?= e($s['shop_tagline'] ?? '') ?></small>
      <small><?= e($s['shop_address'] ?? '') ?> · <?= e($s['shop_phone'] ?? '') ?></small>
    </div>
    <div class="title">
      <div class="ono"><?= e($o['order_no']) ?></div>
      <span class="status"><?= e($o['status']) ?></span>
    </div>
  </div>

  <div class="grid2">
    <div class="box">
      <h3>Customer</h3>
      <table>
        <tr><td>Name</td><td class="v"><strong><?= e($o['customer_name']) ?></strong></td></tr>
        <tr><td>Phone</td><td class="v"><?= e($o['customer_phone'] ?: '—') ?></td></tr>
        <tr><td>Address</td><td class="v"><?= e($o['customer_address'] ?: '—') ?></td></tr>
        <tr><td>Type / Pieces</td><td class="v"><?= e($o['type']) ?> ×<?= (int) $o['pieces'] ?></td></tr>
        <tr><td>Fabric</td><td class="v"><?= e($o['fabric'] ?: '—') ?><?= $o['fabric_qty'] ? ' · ' . e($o['fabric_qty']) : '' ?></td></tr>
      </table>
    </div>

    <div class="box">
      <h3>Dates & Payment</h3>
      <table>
        <tr><td>Order date</td><td class="v"><?= e(fmt_date($o['order_date'])) ?></td></tr>
        <tr><td>Delivery date</td><td class="v"><strong><?= e(fmt_date($o['delivery_date'])) ?></strong></td></tr>
        <tr><td>Total</td><td class="v"><?= e(money((float) $o['total'])) ?></td></tr>
        <tr><td>Received</td><td class="v"><?= e(money((float) $o['paid'])) ?></td></tr>
        <tr><td>Balance</td><td class="v <?= $bal > 0 ? 'due' : '' ?>"><?= e(money($bal)) ?></td></tr>
      </table>
    </div>
  </div>

  <?php if ($o['measurement_data']): ?>
    <h2 class="sec">Measurements</h2>
    <div class="box">
      <div class="measure">
        <?php foreach ($groups as $g): foreach ($g['fields'] as $f):
            if (!$hasVal($f[0])) continue; ?>
          <div class="mrow">
            <span><?= e($f[1]) ?></span>
            <b><?= e($o['measurement_data'][$f[0]]) ?><?= $f[3] === 'in' ? (($o['measurement_unit'] ?? 'in') === 'cm' ? ' cm' : '″') : '' ?></b>
          </div>
        <?php endforeach; endforeach; ?>
      </div>
    </div>
  <?php else: ?>
    <p class="notes">No measurement attached — take the customer measurements and attach them to this order.</p>
  <?php endif; ?>

  <?php if ($o['notes']): ?>
    <h2 class="sec">Instructions</h2>
    <div class="notes"><?= e($o['notes']) ?></div>
  <?php endif; ?>
  <?php if ($o['payment_note']): ?>
    <h2 class="sec">Payment Note</h2>
    <div class="notes"><?= e($o['payment_note']) ?></div>
  <?php endif; ?>

  <div class="foot">
    <div class="sign">Customer Signature</div>
    <div class="sign">Tailor Signature</div>
    <div class="sign">Received by</div>
  </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
