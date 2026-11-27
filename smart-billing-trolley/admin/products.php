<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM products WHERE product_id = ?")->execute([(int)$_POST['product_id']]);
        flash('success', 'Product deleted (past orders keep their saved details).');
        redirect('/admin/products.php');
    }
    if ($action === 'stock') {
        $qty = filter_var($_POST['stock_quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
        if ($qty === false) { flash('danger', 'Stock must be a whole number, 0 or more.'); }
        else {
            $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE product_id = ?")->execute([$qty, (int)$_POST['product_id']]);
            flash('success', 'Stock updated.');
        }
        redirect('/admin/products.php');
    }
    if ($action === 'save') {
        $id = (int)($_POST['product_id'] ?? 0);
        $name = trim($_POST['product_name'] ?? '');
        $cat = (int)($_POST['category_id'] ?? 0);
        $desc = trim($_POST['description'] ?? '');
        $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
        $stock = filter_var($_POST['stock_quantity'] ?? '', FILTER_VALIDATE_INT);
        $gst = filter_var($_POST['gst_rate'] ?? '', FILTER_VALIDATE_FLOAT);
        $disc = filter_var($_POST['discount_percent'] ?? '', FILTER_VALIDATE_FLOAT);
        $feat = isset($_POST['is_featured']) ? 1 : 0;
        $image = trim($_POST['current_image'] ?? 'default.png') ?: 'default.png';
        $err = '';

        if ($name === '' || strlen($name) > 150) $err = 'Product name is required (max 150 characters).';
        elseif ($cat < 1) $err = 'Choose a category.';
        elseif ($price === false || $price < 0) $err = 'Enter a valid price.';
        elseif ($stock === false || $stock < 0) $err = 'Stock must be 0 or more.';
        elseif ($gst === false || $gst < 0 || $gst > 100) $err = 'GST must be between 0 and 100.';
        elseif ($disc === false || $disc < 0 || $disc > 100) $err = 'Discount must be between 0 and 100.';

        // optional image upload (jpg/png/webp, max 2 MB, must really be an image)
        if (!$err && !empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || $_FILES['image']['size'] > 2097152 || !@getimagesize($_FILES['image']['tmp_name'])) {
                $err = 'Image must be a real JPG, PNG or WEBP file under 2 MB.';
            } else {
                $image = bin2hex(random_bytes(8)) . '.' . $ext;
                move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../assets/images/products/' . $image);
            }
        }
        if ($err) {
            flash('danger', $err);
            redirect('/admin/products.php' . ($id ? '?edit=' . $id : ''));
        }
        if ($id) {
            $pdo->prepare("UPDATE products SET category_id=?, product_name=?, description=?, price=?, stock_quantity=?,
                           gst_rate=?, discount_percent=?, image=?, is_featured=? WHERE product_id=?")
                ->execute([$cat, $name, $desc, $price, $stock, $gst, $disc, $image, $feat, $id]);
            flash('success', 'Product updated.');
        } else {
            $pdo->prepare("INSERT INTO products (category_id, product_name, description, price, stock_quantity,
                           gst_rate, discount_percent, image, is_featured) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$cat, $name, $desc, $price, $stock, $gst, $disc, $image, $feat]);
            flash('success', 'Product added.');
        }
        redirect('/admin/products.php');
    }
}

$cats = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$f = $edit ?: ['product_id' => 0, 'product_name' => '', 'category_id' => 0, 'description' => '', 'price' => '',
               'stock_quantity' => 0, 'gst_rate' => 5, 'discount_percent' => 0, 'image' => 'default.png', 'is_featured' => 0];
$products = $pdo->query(PRODUCT_SELECT . " ORDER BY p.product_id")->fetchAll();

$adminArea = true; $pageTitle = 'Manage Products';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Products</h3>
<div class="card shadow-sm mb-4"><div class="card-body">
  <h5><?= $edit ? 'Edit product #' . (int)$f['product_id'] : 'Add new product' ?></h5>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="product_id" value="<?= (int)$f['product_id'] ?>">
    <input type="hidden" name="current_image" value="<?= e($f['image']) ?>">
    <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="product_name" value="<?= e($f['product_name']) ?>" required></div>
    <div class="col-md-3"><label class="form-label">Category</label>
      <select class="form-select" name="category_id" required><option value="">Choose...</option>
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= (int)$f['category_id'] === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-md-3"><label class="form-label">Image (optional)</label><input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp"></div>
    <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"><?= e($f['description']) ?></textarea></div>
    <div class="col-6 col-md-3"><label class="form-label">Price (₹)</label><input type="number" step="0.01" min="0" class="form-control" name="price" value="<?= e($f['price']) ?>" required></div>
    <div class="col-6 col-md-3"><label class="form-label">Stock</label><input type="number" min="0" class="form-control" name="stock_quantity" value="<?= (int)$f['stock_quantity'] ?>" required></div>
    <div class="col-6 col-md-3"><label class="form-label">GST % (sample)</label><input type="number" step="0.01" min="0" max="100" class="form-control" name="gst_rate" value="<?= e($f['gst_rate']) ?>" required></div>
    <div class="col-6 col-md-3"><label class="form-label">Discount %</label><input type="number" step="0.01" min="0" max="100" class="form-control" name="discount_percent" value="<?= e($f['discount_percent']) ?>" required></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" id="feat" <?= $f['is_featured'] ? 'checked' : '' ?>><label class="form-check-label" for="feat">Featured product</label></div></div>
    <div class="col-12"><button class="btn btn-success"><?= $edit ? 'Update product' : 'Add product' ?></button>
      <?php if ($edit): ?><a href="products.php" class="btn btn-outline-secondary">Cancel</a><?php endif; ?></div>
  </form>
</div></div>

<div class="table-responsive card shadow-sm"><table class="table align-middle mb-0">
  <thead class="table-light"><tr><th>ID</th><th>Product</th><th>Category</th><th>Price</th><th>GST%</th><th>Disc%</th><th style="min-width:170px">Stock</th><th></th></tr></thead>
  <?php foreach ($products as $p): ?>
  <tr>
    <td><?= (int)$p['product_id'] ?></td><td><?= e($p['product_name']) ?></td><td><?= e($p['category_name']) ?></td>
    <td><?= money($p['price']) ?></td><td><?= e($p['gst_rate']) ?></td><td><?= e($p['discount_percent']) ?></td>
    <td>
      <form method="post" class="input-group input-group-sm"><?= csrf_field() ?>
        <input type="hidden" name="action" value="stock"><input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
        <input type="number" min="0" class="form-control <?= $p['stock_quantity'] <= LOW_STOCK_LIMIT ? 'border-danger' : '' ?>" name="stock_quantity" value="<?= (int)$p['stock_quantity'] ?>">
        <button class="btn btn-outline-dark">Set</button>
      </form>
    </td>
    <td class="text-nowrap">
      <a class="btn btn-sm btn-outline-primary" href="products.php?edit=<?= (int)$p['product_id'] ?>">Edit</a>
      <form method="post" class="d-inline" data-confirm="Delete this product?"><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
        <button class="btn btn-sm btn-outline-danger">Delete</button></form>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
