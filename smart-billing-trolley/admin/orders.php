<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$adminArea = true;
$id = (int)($_GET['id'] ?? 0);

if ($id) {   // ---- single order with items and payment ----
    $st = $pdo->prepare("SELECT o.*, c.name, c.email, c.phone, p.payment_method, p.payment_status, p.transaction_ref, p.paid_at
                         FROM orders o JOIN customers c ON c.customer_id = o.customer_id
                         LEFT JOIN payments p ON p.order_id = o.order_id WHERE o.order_id = ?");
    $st->execute([$id]);
    $o = $st->fetch();
    if (!$o) { flash('danger', 'Order not found.'); redirect('/admin/orders.php'); }
    $st = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $st->execute([$id]);
    $items = $st->fetchAll();
    $pageTitle = 'Order ' . $o['order_number'];
    include __DIR__ . '/../includes/header.php';
?>
<a href="orders.php" class="btn btn-link mb-2">&larr; All orders</a>
<div class="card shadow-sm"><div class="card-body">
  <div class="row">
    <div class="col-md-6"><h4><?= e($o['order_number']) ?></h4>
      <div>Invoice: <?= e($o['invoice_number']) ?></div>
      <div>Date: <?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></div>
      <div>Status: <span class="badge bg-<?= $o['order_status'] === 'Placed' ? 'primary' : 'secondary' ?>"><?= e($o['order_status']) ?></span></div></div>
    <div class="col-md-6"><h6>Customer</h6><?= e($o['name']) ?><br><?= e($o['email']) ?><br><?= e($o['phone']) ?>
      <h6 class="mt-3">Payment</h6><?= e($o['payment_method']) ?> &middot;
      <span class="badge bg-<?= $o['payment_status'] === 'Success' ? 'success' : ($o['payment_status'] === 'Failed' ? 'danger' : 'warning text-dark') ?>"><?= e($o['payment_status']) ?></span>
      <?php if ($o['transaction_ref']): ?><br>Ref: <?= e($o['transaction_ref']) ?><?php endif; ?></div>
  </div>
  <div class="table-responsive mt-3"><table class="table">
    <thead class="table-light"><tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Disc %</th><th>GST %</th><th class="text-end">Total</th></tr></thead>
    <?php foreach ($items as $i): ?>
      <tr><td><?= e($i['product_name']) ?></td><td><?= money($i['unit_price']) ?></td><td><?= (int)$i['quantity'] ?></td><td><?= e($i['discount_percent']) ?></td><td><?= e($i['gst_rate']) ?></td><td class="text-end"><?= money($i['line_total']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <table class="table table-sm ms-auto" style="max-width:300px">
    <tr><td>Subtotal</td><td class="text-end"><?= money($o['subtotal']) ?></td></tr>
    <tr><td>Discount</td><td class="text-end">− <?= money($o['discount_total']) ?></td></tr>
    <tr><td>GST</td><td class="text-end"><?= money($o['gst_total']) ?></td></tr>
    <tr class="fw-bold"><td>Final</td><td class="text-end"><?= money($o['final_amount']) ?></td></tr>
  </table>
  <a class="btn btn-dark" href="<?= BASE_URL ?>/customer/invoice.php?id=<?= (int)$o['order_id'] ?>">View Invoice</a>
</div></div>
<?php
} else {   // ---- list of all orders ----
    $rows = $pdo->query("SELECT o.order_id, o.order_number, o.final_amount, o.order_status, o.created_at, c.name,
                                p.payment_method, p.payment_status
                         FROM orders o JOIN customers c ON c.customer_id = o.customer_id
                         LEFT JOIN payments p ON p.order_id = o.order_id ORDER BY o.created_at DESC, o.order_id DESC")->fetchAll();
    $pageTitle = 'Orders';
    include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Orders (<?= count($rows) ?>)</h3>
<div class="table-responsive card shadow-sm"><table class="table align-middle mb-0">
  <thead class="table-light"><tr><th>Order</th><th>Customer</th><th>Date</th><th>Amount</th><th>Payment</th><th>Status</th><th></th></tr></thead>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['order_number']) ?></td><td><?= e($r['name']) ?></td><td><?= e(date('d M Y, h:i A', strtotime($r['created_at']))) ?></td>
      <td><?= money($r['final_amount']) ?></td><td><?= e($r['payment_method']) ?> / <?= e($r['payment_status']) ?></td>
      <td><?= e($r['order_status']) ?></td><td><a class="btn btn-sm btn-outline-dark" href="orders.php?id=<?= (int)$r['order_id'] ?>">View</a></td></tr>
  <?php endforeach; ?>
</table></div>
<?php } include __DIR__ . '/../includes/footer.php'; ?>
