<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// Only orders with status 'Placed' count as sales (failed-payment orders are 'Cancelled').
$sum = $pdo->query("SELECT COUNT(*) n, COALESCE(SUM(final_amount),0) total, COALESCE(SUM(discount_total),0) disc,
                           COALESCE(SUM(gst_total),0) gst FROM orders WHERE order_status = 'Placed'")->fetch();
$daily = $pdo->query("SELECT DATE(created_at) d, COUNT(*) n, SUM(final_amount) total FROM orders
                      WHERE order_status = 'Placed' AND created_at >= (NOW() - INTERVAL 30 DAY)
                      GROUP BY DATE(created_at) ORDER BY d DESC")->fetchAll();
$top = $pdo->query("SELECT oi.product_name, SUM(oi.quantity) qty, SUM(oi.line_total) revenue
                    FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
                    WHERE o.order_status = 'Placed' GROUP BY oi.product_name ORDER BY qty DESC LIMIT 10")->fetchAll();
$methods = $pdo->query("SELECT p.payment_method, p.payment_status, COUNT(*) n, SUM(p.amount) total
                        FROM payments p GROUP BY p.payment_method, p.payment_status")->fetchAll();

$adminArea = true; $pageTitle = 'Sales Reports';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Sales Reports</h3>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="card stat-card shadow-sm"><div class="card-body">Orders placed<h4><?= (int)$sum['n'] ?></h4></div></div></div>
  <div class="col-6 col-lg-3"><div class="card stat-card shadow-sm"><div class="card-body">Total sales<h4><?= money($sum['total']) ?></h4></div></div></div>
  <div class="col-6 col-lg-3"><div class="card stat-card shadow-sm"><div class="card-body">Discounts given<h4><?= money($sum['disc']) ?></h4></div></div></div>
  <div class="col-6 col-lg-3"><div class="card stat-card shadow-sm"><div class="card-body">GST collected<h4><?= money($sum['gst']) ?></h4></div></div></div>
</div>
<div class="row g-4">
  <div class="col-lg-6"><h5>Daily sales (last 30 days)</h5>
    <div class="table-responsive card shadow-sm"><table class="table mb-0"><thead class="table-light"><tr><th>Date</th><th>Orders</th><th>Sales</th></tr></thead>
      <?php foreach ($daily as $r): ?><tr><td><?= e(date('d M Y', strtotime($r['d']))) ?></td><td><?= (int)$r['n'] ?></td><td><?= money($r['total']) ?></td></tr><?php endforeach; ?>
      <?php if (!$daily): ?><tr><td colspan="3" class="text-muted">No sales yet.</td></tr><?php endif; ?></table></div></div>
  <div class="col-lg-6"><h5>Top selling products</h5>
    <div class="table-responsive card shadow-sm"><table class="table mb-0"><thead class="table-light"><tr><th>Product</th><th>Qty sold</th><th>Revenue</th></tr></thead>
      <?php foreach ($top as $r): ?><tr><td><?= e($r['product_name']) ?></td><td><?= (int)$r['qty'] ?></td><td><?= money($r['revenue']) ?></td></tr><?php endforeach; ?>
      <?php if (!$top): ?><tr><td colspan="3" class="text-muted">No sales yet.</td></tr><?php endif; ?></table></div></div>
  <div class="col-12"><h5>Payments by method</h5>
    <div class="table-responsive card shadow-sm"><table class="table mb-0"><thead class="table-light"><tr><th>Method</th><th>Status</th><th>Count</th><th>Amount</th></tr></thead>
      <?php foreach ($methods as $r): ?><tr><td><?= e($r['payment_method']) ?></td><td><?= e($r['payment_status']) ?></td><td><?= (int)$r['n'] ?></td><td><?= money($r['total']) ?></td></tr><?php endforeach; ?>
      <?php if (!$methods): ?><tr><td colspan="4" class="text-muted">No payments yet.</td></tr><?php endif; ?></table></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
