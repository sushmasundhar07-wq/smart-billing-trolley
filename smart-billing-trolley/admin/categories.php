<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['category_name'] ?? '');
    try {
        if ($action === 'add' || $action === 'rename') {
            if ($name === '' || strlen($name) > 80) { flash('danger', 'Enter a category name (max 80 characters).'); }
            elseif ($action === 'add') {
                $pdo->prepare("INSERT INTO categories (category_name) VALUES (?)")->execute([$name]);
                flash('success', 'Category added.');
            } else {
                $pdo->prepare("UPDATE categories SET category_name = ? WHERE category_id = ?")->execute([$name, (int)$_POST['category_id']]);
                flash('success', 'Category renamed.');
            }
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM categories WHERE category_id = ?")->execute([(int)$_POST['category_id']]);
            flash('success', 'Category deleted.');
        }
    } catch (PDOException $ex) {
        flash('danger', $ex->getCode() === '23000'
            ? 'Cannot save: name already exists, or the category still has products.' : 'Database error.');
    }
    redirect('/admin/categories.php');
}
$cats = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) AS n
                     FROM categories c ORDER BY c.category_name")->fetchAll();

$adminArea = true; $pageTitle = 'Categories';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Categories</h3>
<form method="post" class="row g-2 mb-4" style="max-width:520px"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="col"><input class="form-control" name="category_name" placeholder="New category name" required></div>
  <div class="col-auto"><button class="btn btn-success">Add</button></div>
</form>
<div class="table-responsive card shadow-sm"><table class="table align-middle mb-0">
  <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Products</th><th></th></tr></thead>
  <?php foreach ($cats as $c): ?>
  <tr><td><?= (int)$c['category_id'] ?></td>
    <td><form method="post" class="input-group input-group-sm" style="max-width:320px"><?= csrf_field() ?>
      <input type="hidden" name="action" value="rename"><input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
      <input class="form-control" name="category_name" value="<?= e($c['category_name']) ?>" required><button class="btn btn-outline-dark">Rename</button></form></td>
    <td><?= (int)$c['n'] ?></td>
    <td><form method="post" data-confirm="Delete this category?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
      <button class="btn btn-sm btn-outline-danger" <?= $c['n'] > 0 ? 'disabled title="Has products"' : '' ?>>Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
