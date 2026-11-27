<?php
// index.php - public homepage
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$cats = $pdo->query("SELECT * FROM categories ORDER BY category_id")->fetchAll();
$featured = $pdo->query(PRODUCT_SELECT . " WHERE p.is_featured = 1 AND p.stock_quantity > 0 ORDER BY p.product_id LIMIT 8")->fetchAll();

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>
<div class="hero mb-4">
  <h1 class="display-5 fw-bold">Smart Billing Trolley</h1>
  <p class="lead mb-3">Fill your virtual trolley, see your bill with discounts and GST automatically, and check out in seconds.</p>
  <form class="row g-2" action="<?= BASE_URL ?>/customer/products.php" method="get">
    <div class="col-md-8"><input class="form-control form-control-lg" name="q" placeholder="Search for atta, milk, soap..."></div>
    <div class="col-md-4"><button class="btn btn-warning btn-lg w-100"><i class="bi bi-search"></i> Search</button></div>
  </form>
  <?php if (!customer_logged_in()): ?>
    <div class="mt-3">
      <a class="btn btn-light me-2" href="<?= BASE_URL ?>/customer/register.php">Create account</a>
      <a class="btn btn-outline-light" href="<?= BASE_URL ?>/customer/login.php">Login</a>
    </div>
  <?php endif; ?>
</div>

<h4 class="mb-3">Shop by Category</h4>
<div class="row g-3 mb-4">
  <?php foreach ($cats as $c): ?>
    <div class="col-6 col-md-3 col-lg-3">
      <a class="category-tile" href="<?= BASE_URL ?>/customer/products.php?category=<?= (int)$c['category_id'] ?>">
        <span class="emoji"><?= product_emoji($c['category_name']) ?></span><?= e($c['category_name']) ?>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<h4 class="mb-3">Featured Products</h4>
<div class="row g-3">
  <?php foreach ($featured as $p) { include __DIR__ . '/includes/product_card.php'; } ?>
  <?php if (!$featured): ?><p class="text-muted">No products yet. Run <code>setup.php</code> once to load the sample products.</p><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
