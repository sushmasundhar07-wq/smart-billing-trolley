<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$st = $pdo->prepare(PRODUCT_SELECT . " WHERE p.product_id = ?");
$st->execute([(int)($_GET['id'] ?? 0)]);
$p = $st->fetch();
if (!$p) { flash('danger', 'Product not found.'); redirect('/customer/products.php'); }

$pageTitle = $p['product_name'];
include __DIR__ . '/../includes/header.php';
?>
<a href="products.php" class="btn btn-link mb-2">&larr; Back to products</a>
<div class="row g-4">
  <div class="col-md-5"><?= product_image($p, true) ?></div>
  <div class="col-md-7">
    <span class="badge bg-success"><?= e($p['category_name']) ?></span>
    <h2 class="mt-2"><?= e($p['product_name']) ?></h2>
    <p class="text-muted"><?= e($p['description']) ?></p>
    <h3 class="text-success"><?= money(discounted_price($p)) ?>
      <?php if ($p['discount_percent'] > 0): ?>
        <small class="text-muted text-decoration-line-through fs-6"><?= money($p['price']) ?></small>
        <span class="badge bg-danger fs-6"><?= rtrim(rtrim($p['discount_percent'], '0'), '.') ?>% OFF</span>
      <?php endif; ?>
    </h3>
    <p class="small text-muted">GST <?= rtrim(rtrim($p['gst_rate'], '0'), '.') ?>% extra, added at billing (sample rate).</p>
    <p>Availability:
      <?php if ($p['stock_quantity'] > 0): ?><strong class="text-success"><?= (int)$p['stock_quantity'] ?> in stock</strong>
      <?php else: ?><strong class="text-danger">Out of stock</strong><?php endif; ?></p>
    <?php if ($p['stock_quantity'] > 0): ?>
    <form method="post" action="cart.php" class="row g-2" style="max-width:320px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
      <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
      <div class="col-4"><input type="number" class="form-control" name="qty" value="1" min="1" max="<?= (int)$p['stock_quantity'] ?>"></div>
      <div class="col-8"><button class="btn btn-success w-100"><i class="bi bi-cart-plus"></i> Add to Cart</button></div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
