<?php // Expects $p (product row with category_name). Used inside a Bootstrap .row ?>
<div class="col-6 col-md-4 col-lg-3">
  <div class="card product-card h-100 shadow-sm">
    <a href="<?= BASE_URL ?>/customer/product.php?id=<?= (int)$p['product_id'] ?>"><?= product_image($p) ?></a>
    <?php if ($p['discount_percent'] > 0): ?><span class="badge bg-danger discount-badge"><?= rtrim(rtrim($p['discount_percent'], '0'), '.') ?>% OFF</span><?php endif; ?>
    <div class="card-body d-flex flex-column">
      <small class="text-muted"><?= e($p['category_name']) ?></small>
      <h6 class="card-title">
        <a class="text-dark text-decoration-none" href="<?= BASE_URL ?>/customer/product.php?id=<?= (int)$p['product_id'] ?>"><?= e($p['product_name']) ?></a>
      </h6>
      <div class="mb-2">
        <span class="fw-bold text-success"><?= money(discounted_price($p)) ?></span>
        <?php if ($p['discount_percent'] > 0): ?><small class="text-muted text-decoration-line-through ms-1"><?= money($p['price']) ?></small><?php endif; ?>
      </div>
      <?php if ($p['stock_quantity'] > 0): ?>
        <form method="post" action="<?= BASE_URL ?>/customer/cart.php" class="mt-auto">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
          <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
          <button class="btn btn-success btn-sm w-100"><i class="bi bi-cart-plus"></i> Add to Cart</button>
        </form>
      <?php else: ?>
        <button class="btn btn-secondary btn-sm w-100 mt-auto" disabled>Out of Stock</button>
      <?php endif; ?>
    </div>
  </div>
</div>
