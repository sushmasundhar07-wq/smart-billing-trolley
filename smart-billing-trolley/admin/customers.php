<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$rows = $pdo->query("SELECT c.customer_id, c.name, c.email, c.phone, c.created_at,
                            COUNT(o.order_id) AS orders, COALESCE(SUM(CASE WHEN o.order_status='Placed' THEN o.final_amount END),0) AS spent
                     FROM customers c LEFT JOIN orders o ON o.customer_id = c.customer_id
                     GROUP BY c.customer_id ORDER BY c.created_at DESC")->fetchAll();

$adminArea = true; $pageTitle = 'Customers';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Customers (<?= count($rows) ?>)</h3>
<div class="table-responsive card shadow-sm"><table class="table mb-0">
  <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Registered</th><th>Orders</th><th>Total spent</th></tr></thead>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= (int)$r['customer_id'] ?></td><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['phone']) ?></td>
      <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td><td><?= (int)$r['orders'] ?></td><td><?= money($r['spent']) ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
