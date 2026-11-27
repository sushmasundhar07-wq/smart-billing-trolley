<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$q = trim($_GET['q'] ?? '');
$catId = (int)($_GET['category'] ?? 0);

$sql = PRODUCT_SELECT . " WHERE 1=1";
$params = [];
if ($q !== '') { $sql .= " AND p.product_name LIKE ?"; $params[] = '%' . $q . '%'; }
if ($catId > 0) { $sql .= " AND p.category_id = ?"; $params[] = $catId; }
$sql .= " ORDER BY p.product_name";
$st = $pdo->prepare($sql);
$st->execute($params);
$products = $st->fetchAll();
$cats = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

$pageTitle = 'Products';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Products</h3>
<form class="row g-2 mb-4" method="get">
  <div class="col-md-6"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search by product name"></div>
  <div class="col-md-4">
    <select class="form-select" name="category">
      <option value="0">All categories</option>
      <?php foreach ($cats as $c): ?>
        <option value="<?= (int)$c['category_id'] ?>" <?= $catId === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-2"><button class="btn btn-success w-100">Search</button></div>
</form>
<p class="text-muted"><?= count($products) ?> product(s) found</p>
<div class="row g-3">
  <?php foreach ($products as $p) { include __DIR__ . '/../includes/product_card.php'; } ?>
</div>
<?php if (!$products): ?><div class="alert alert-info">No products match your search.</div><?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
