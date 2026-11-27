<?php
// Printable invoice. Customers see only their own; a logged-in admin can see any.
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if (admin_logged_in()) {
    $st = $pdo->prepare("SELECT o.*, p.payment_method, p.payment_status, c.name, c.email, c.phone
                         FROM orders o JOIN customers c ON c.customer_id = o.customer_id
                         LEFT JOIN payments p ON p.order_id = o.order_id WHERE o.order_id = ?");
    $st->execute([$id]);
} else {
    require_customer();
    $st = $pdo->prepare("SELECT o.*, p.payment_method, p.payment_status, c.name, c.email, c.phone
                         FROM orders o JOIN customers c ON c.customer_id = o.customer_id
                         LEFT JOIN payments p ON p.order_id = o.order_id
                         WHERE o.order_id = ? AND o.customer_id = ?");
    $st->execute([$id, (int)$_SESSION['customer_id']]);
}
$o = $st->fetch();
if (!$o) { http_response_code(404); die('Invoice not found.'); }
$st = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$st->execute([$id]);
$items = $st->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Invoice <?= e($o['invoice_number']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet"></head>
<body class="py-4">
<div class="invoice-box">
  <div class="no-print mb-3 d-flex gap-2">
    <button class="btn btn-dark js-print">Print Invoice</button>
    <button class="btn btn-success js-print">Download as PDF</button>
    <a class="btn btn-outline-secondary" href="<?= admin_logged_in() ? BASE_URL . '/admin/orders.php?id=' . $id : 'order_view.php?id=' . $id ?>">Back</a>
    <small class="text-muted align-self-center">PDF: choose "Save as PDF" as the printer in the print window.</small>
  </div>
  <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
    <div><h3 class="mb-0"><?= e(STORE_NAME) ?></h3><div><?= e(STORE_ADDRESS) ?></div><small class="text-muted"><?= e(STORE_GSTIN) ?></small></div>
    <div class="text-end"><h4>TAX INVOICE</h4><div>Invoice No: <strong><?= e($o['invoice_number']) ?></strong></div>
      <div>Order ID: <?= e($o['order_number']) ?></div><div>Date: <?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></div></div>
  </div>
  <div class="mb-3"><strong>Billed to:</strong><br><?= e($o['name']) ?><br><?= e($o['email']) ?><br><?= e($o['phone']) ?></div>
  <table class="table table-bordered table-sm">
    <thead class="table-light"><tr><th>#</th><th>Product</th><th>Qty</th><th>Unit Price</th><th>Discount</th><th>GST</th><th class="text-end">Total</th></tr></thead>
    <?php $n = 0; foreach ($items as $i):
        $gross = $i['unit_price'] * $i['quantity'];
        $d = round($gross * $i['discount_percent'] / 100, 2);
        $g = round(($gross - $d) * $i['gst_rate'] / 100, 2); ?>
      <tr><td><?= ++$n ?></td><td><?= e($i['product_name']) ?></td><td><?= (int)$i['quantity'] ?></td>
        <td><?= money($i['unit_price']) ?></td><td><?= money($d) ?> (<?= e($i['discount_percent']) ?>%)</td>
        <td><?= money($g) ?> (<?= e($i['gst_rate']) ?>%)</td><td class="text-end"><?= money($i['line_total']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <div class="ms-auto" style="max-width:300px"><table class="table table-sm">
    <tr><td>Subtotal</td><td class="text-end"><?= money($o['subtotal']) ?></td></tr>
    <tr><td>Discount</td><td class="text-end">− <?= money($o['discount_total']) ?></td></tr>
    <tr><td>GST</td><td class="text-end"><?= money($o['gst_total']) ?></td></tr>
    <tr class="fw-bold fs-5"><td>Total Amount</td><td class="text-end"><?= money($o['final_amount']) ?></td></tr>
  </table></div>
  <p>Payment Method: <strong><?= e($o['payment_method']) ?></strong> &middot; Payment Status: <strong><?= e($o['payment_status']) ?></strong>
    &middot; Order Status: <strong><?= e($o['order_status']) ?></strong></p>
  <p class="small text-muted border-top pt-2 mb-0">Computer-generated invoice for a college project. GST rates are sample values and must be verified. No real payment was processed.</p>
</div>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body></html>
