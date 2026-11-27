<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalSales = (float)$pdo->query("SELECT COALESCE(SUM(final_amount),0) FROM orders WHERE order_status = 'Placed'")->fetchColumn();
$st = $pdo->prepare(PRODUCT_SELECT . " WHERE p.stock_quantity <= ? ORDER BY p.stock_quantity, p.product_name");
$st->execute([LOW_STOCK_LIMIT]);
$low = $st->fetchAll();

$adminArea = true; $pageTitle = 'Admin Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Welcome, <?= e($_SESSION['admin_name']) ?></h3>
<div class="row g-3 mb-4">
  <?php foreach ([['Total Products', $totalProducts, 'bi-box'], ['Total Customers', $totalCustomers, 'bi-people'],
                  ['Total Orders', $totalOrders, 'bi-receipt'], ['Total Sales', money($totalSales), 'bi-currency-rupee']] as [$label, $val, $icon]): ?>
    <div class="col-6 col-lg-3"><div class="card stat-card shadow-sm"><div class="card-body">
      <i class="bi <?= $icon ?>"></i> <?= $label ?><h3 class="mb-0"><?= is_int($val) ? $val : e($val) ?></h3></div></div></div>
  <?php endforeach; ?>
</div>
<h5>Low stock products (<?= LOW_STOCK_LIMIT ?> or fewer)</h5>
<?php if (!$low): ?><div class="alert alert-success">All products are well stocked.</div>
<?php else: ?>
<div class="table-responsive card shadow-sm"><table class="table mb-0">
  <thead class="table-light"><tr><th>Product</th><th>Category</th><th>Stock</th><th></th></tr></thead>
  <?php foreach ($low as $p): ?>
    <tr><td><?= e($p['product_name']) ?></td><td><?= e($p['category_name']) ?></td>
      <td><span class="badge bg-<?= $p['stock_quantity'] == 0 ? 'danger' : 'warning text-dark' ?>"><?= (int)$p['stock_quantity'] ?></span></td>
      <td><a class="btn btn-sm btn-outline-dark" href="products.php?edit=<?= (int)$p['product_id'] ?>">Manage</a></td></tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
