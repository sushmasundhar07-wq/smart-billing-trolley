<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_customer();

// customers can only open THEIR OWN orders
$st = $pdo->prepare("SELECT o.*, p.payment_method, p.payment_status, p.transaction_ref
                     FROM orders o LEFT JOIN payments p ON p.order_id = o.order_id
                     WHERE o.order_id = ? AND o.customer_id = ?");
$st->execute([(int)($_GET['id'] ?? 0), (int)$_SESSION['customer_id']]);
$o = $st->fetch();
if (!$o) { flash('danger', 'Order not found.'); redirect('/customer/orders.php'); }
$st = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$st->execute([$o['order_id']]);
$items = $st->fetchAll();

$pageTitle = 'Order ' . $o['order_number'];
include __DIR__ . '/../includes/header.php';
?>
<a href="orders.php" class="btn btn-link mb-2">&larr; All orders</a>
<div class="card shadow-sm"><div class="card-body">
  <div class="d-flex justify-content-between flex-wrap">
    <div><h4><?= e($o['order_number']) ?></h4><div class="text-muted"><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></div></div>
    <div class="text-end">
      <span class="badge fs-6 bg-<?= $o['order_status'] === 'Placed' ? 'primary' : 'secondary' ?>"><?= e($o['order_status']) ?></span><br>
      <span class="badge fs-6 mt-1 bg-<?= $o['payment_status'] === 'Success' ? 'success' : ($o['payment_status'] === 'Failed' ? 'danger' : 'warning text-dark') ?>">Payment <?= e($o['payment_status']) ?></span>
    </div>
  </div>
  <p class="mt-3 mb-2">Payment method: <strong><?= e($o['payment_method']) ?></strong>
    <?php if ($o['transaction_ref']): ?> &middot; Ref: <?= e($o['transaction_ref']) ?><?php endif; ?></p>
  <div class="table-responsive"><table class="table">
    <thead class="table-light"><tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Disc %</th><th>GST %</th><th class="text-end">Total</th></tr></thead>
    <?php foreach ($items as $i): ?>
      <tr><td><?= e($i['product_name']) ?></td><td><?= money($i['unit_price']) ?></td><td><?= (int)$i['quantity'] ?></td>
        <td><?= e($i['discount_percent']) ?></td><td><?= e($i['gst_rate']) ?></td><td class="text-end"><?= money($i['line_total']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <div class="ms-auto" style="max-width:320px"><table class="table table-sm">
    <tr><td>Subtotal</td><td class="text-end"><?= money($o['subtotal']) ?></td></tr>
    <tr><td>Discount</td><td class="text-end">− <?= money($o['discount_total']) ?></td></tr>
    <tr><td>GST</td><td class="text-end"><?= money($o['gst_total']) ?></td></tr>
    <tr class="fw-bold"><td>Final Amount</td><td class="text-end"><?= money($o['final_amount']) ?></td></tr>
  </table></div>
  <a class="btn btn-dark" href="invoice.php?id=<?= (int)$o['order_id'] ?>"><i class="bi bi-file-earmark-text"></i> View Invoice</a>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
