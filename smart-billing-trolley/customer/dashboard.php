<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];

$cats = $pdo->query("SELECT * FROM categories ORDER BY category_id")->fetchAll();
$featured = $pdo->query(PRODUCT_SELECT . " WHERE p.is_featured = 1 AND p.stock_quantity > 0 ORDER BY p.product_id LIMIT 8")->fetchAll();
$cartQty = cart_count($pdo, $cid);
$st = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ?");
$st->execute([$cid]);
$orderCount = (int)$st->fetchColumn();

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<h2 class="mb-3">Welcome, <?= e($_SESSION['customer_name']) ?> 👋</h2>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><a class="text-decoration-none" href="cart.php"><div class="card stat-card shadow-sm"><div class="card-body"><i class="bi bi-cart3"></i> Shopping Cart<h4><?= $cartQty ?> items</h4></div></div></a></div>
  <div class="col-6 col-md-3"><a class="text-decoration-none" href="orders.php"><div class="card stat-card shadow-sm"><div class="card-body"><i class="bi bi-receipt"></i> My Orders<h4><?= $orderCount ?></h4></div></div></a></div>
  <div class="col-6 col-md-3"><a class="text-decoration-none" href="profile.php"><div class="card stat-card shadow-sm"><div class="card-body"><i class="bi bi-person"></i> My Profile<h4>View</h4></div></div></a></div>
  <div class="col-6 col-md-3"><a class="text-decoration-none" href="logout.php"><div class="card stat-card shadow-sm"><div class="card-body"><i class="bi bi-box-arrow-right"></i> Logout<h4>Sign out</h4></div></div></a></div>
</div>
<h4 class="mb-3">Categories</h4>
<div class="row g-3 mb-4">
  <?php foreach ($cats as $c): ?>
    <div class="col-6 col-md-3"><a class="category-tile" href="products.php?category=<?= (int)$c['category_id'] ?>"><span class="emoji"><?= product_emoji($c['category_name']) ?></span><?= e($c['category_name']) ?></a></div>
  <?php endforeach; ?>
</div>
<h4 class="mb-3">Featured Products</h4>
<div class="row g-3">
  <?php foreach ($featured as $p) { include __DIR__ . '/../includes/product_card.php'; } ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
