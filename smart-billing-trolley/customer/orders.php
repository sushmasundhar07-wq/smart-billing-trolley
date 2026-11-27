<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_customer();

$st = $pdo->prepare("SELECT o.*, p.payment_method, p.payment_status,
                            (SELECT GROUP_CONCAT(CONCAT(oi.product_name,' x',oi.quantity) SEPARATOR ', ')
                             FROM order_items oi WHERE oi.order_id = o.order_id) AS items
                     FROM orders o LEFT JOIN payments p ON p.order_id = o.order_id
                     WHERE o.customer_id = ? ORDER BY o.created_at DESC, o.order_id DESC");
$st->execute([(int)$_SESSION['customer_id']]);
$orders = $st->fetchAll();

$pageTitle = 'My Orders';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">My Orders</h3>
<?php if (!$orders): ?><div class="alert alert-info">No orders yet. <a href="products.php">Shop now</a></div>
<?php else: ?>
<div class="table-responsive card shadow-sm"><table class="table align-middle mb-0">
  <thead class="table-light"><tr><th>Order ID</th><th>Date</th><th>Products</th><th>Amount</th><th>Payment</th><th>Status</th><th></th></tr></thead>
  <?php foreach ($orders as $o): ?>
  <tr>
    <td><?= e($o['order_number']) ?></td>
    <td><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></td>
    <td class="small"><?= e($o['items']) ?></td>
    <td><?= money($o['final_amount']) ?></td>
    <td><?= e($o['payment_method']) ?><br>
      <span class="badge bg-<?= $o['payment_status'] === 'Success' ? 'success' : ($o['payment_status'] === 'Failed' ? 'danger' : 'warning text-dark') ?>"><?= e($o['payment_status']) ?></span></td>
    <td><span class="badge bg-<?= $o['order_status'] === 'Placed' ? 'primary' : 'secondary' ?>"><?= e($o['order_status']) ?></span></td>
    <td class="text-nowrap"><a class="btn btn-sm btn-outline-success" href="order_view.php?id=<?= (int)$o['order_id'] ?>">Details</a>
      <a class="btn btn-sm btn-outline-dark" href="invoice.php?id=<?= (int)$o['order_id'] ?>">Invoice</a></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
