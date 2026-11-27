<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $pid = (int)($_POST['product_id'] ?? 0);

    // current product + current quantity in this customer's cart
    $st = $pdo->prepare("SELECT product_id, product_name, stock_quantity FROM products WHERE product_id = ?");
    $st->execute([$pid]);
    $prod = $st->fetch();
    $st = $pdo->prepare("SELECT quantity FROM cart_items WHERE customer_id = ? AND product_id = ?");
    $st->execute([$cid, $pid]);
    $inCart = (int)$st->fetchColumn();

    if ($action === 'clear') {
        $pdo->prepare("DELETE FROM cart_items WHERE customer_id = ?")->execute([$cid]);
        flash('info', 'Cart cleared.');
    } elseif (!$prod && $action !== 'remove') {
        flash('danger', 'Product not found.');
    } elseif ($action === 'add' || $action === 'inc') {
        $add = ($action === 'add') ? max(1, (int)($_POST['qty'] ?? 1)) : 1;
        if ($prod['stock_quantity'] <= 0) {
            flash('danger', $prod['product_name'] . ' is out of stock.');
        } elseif ($inCart + $add > $prod['stock_quantity']) {
            flash('warning', 'Only ' . $prod['stock_quantity'] . ' unit(s) of ' . $prod['product_name'] . ' available.');
        } else {
            $pdo->prepare("INSERT INTO cart_items (customer_id, product_id, quantity) VALUES (?,?,?)
                           ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)")
                ->execute([$cid, $pid, $add]);
            if ($action === 'add') flash('success', $prod['product_name'] . ' added to cart.');
        }
    } elseif ($action === 'dec') {
        if ($inCart <= 1) {
            $pdo->prepare("DELETE FROM cart_items WHERE customer_id = ? AND product_id = ?")->execute([$cid, $pid]);
        } else {
            $pdo->prepare("UPDATE cart_items SET quantity = quantity - 1 WHERE customer_id = ? AND product_id = ?")->execute([$cid, $pid]);
        }
    } elseif ($action === 'remove') {
        $pdo->prepare("DELETE FROM cart_items WHERE customer_id = ? AND product_id = ?")->execute([$cid, $pid]);
        flash('info', 'Item removed.');
    }
    redirect_back('/customer/cart.php');
}

$bill = calc_bill(get_cart($pdo, $cid));
$pageTitle = 'My Cart';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3"><i class="bi bi-cart3"></i> My Shopping Trolley</h3>
<?php if (!$bill['lines']): ?>
  <div class="alert alert-info">Your trolley is empty. <a href="products.php">Start shopping</a></div>
<?php else: ?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="table-responsive card shadow-sm"><table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>Product</th><th>Price</th><th class="text-center">Qty</th><th class="text-end">Total</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($bill['lines'] as $l): ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <div style="width:60px"><?= product_image(['image' => $l['image'], 'product_name' => $l['product_name'], 'category_name' => $l['category_name']]) ?></div>
              <div><strong><?= e($l['product_name']) ?></strong>
                <?php if ($l['quantity'] > $l['stock_quantity']): ?><br><small class="text-danger">Only <?= (int)$l['stock_quantity'] ?> in stock - reduce quantity</small><?php endif; ?>
              </div>
            </div>
          </td>
          <td><?= money($l['price']) ?><?php if ($l['discount_percent'] > 0): ?><br><small class="text-success"><?= rtrim(rtrim($l['discount_percent'], '0'), '.') ?>% off</small><?php endif; ?></td>
          <td class="text-center" style="min-width:130px">
            <div class="d-inline-flex align-items-center gap-1">
              <?php foreach (['dec' => '−', 'inc' => '+'] as $act => $sym): ?>
                <?php if ($act === 'dec'): ?>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="dec"><input type="hidden" name="product_id" value="<?= (int)$l['product_id'] ?>"><button class="btn btn-outline-secondary btn-sm"><?= $sym ?></button></form>
                <strong class="px-2"><?= (int)$l['quantity'] ?></strong>
                <?php else: ?>
                <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="inc"><input type="hidden" name="product_id" value="<?= (int)$l['product_id'] ?>"><button class="btn btn-outline-secondary btn-sm" <?= $l['quantity'] >= $l['stock_quantity'] ? 'disabled' : '' ?>><?= $sym ?></button></form>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </td>
          <td class="text-end"><?= money($l['gross'] - $l['discount']) ?></td>
          <td class="text-end">
            <form method="post" data-confirm="Remove this item?"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$l['product_id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <form method="post" class="mt-2" data-confirm="Empty the whole cart?"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-link text-danger">Clear cart</button></form>
  </div>
  <div class="col-lg-4">
    <div class="card shadow-sm"><div class="card-body">
      <h5>Bill Summary</h5>
      <table class="table table-sm mb-3">
        <tr><td>Total quantity</td><td class="text-end"><?= (int)$bill['qty'] ?></td></tr>
        <tr><td>Subtotal</td><td class="text-end"><?= money($bill['subtotal']) ?></td></tr>
        <tr><td>Discount</td><td class="text-end text-success">− <?= money($bill['discount']) ?></td></tr>
        <tr><td>GST</td><td class="text-end"><?= money($bill['gst']) ?></td></tr>
        <tr class="fw-bold fs-5"><td>Final Amount</td><td class="text-end"><?= money($bill['final']) ?></td></tr>
      </table>
      <a href="checkout.php" class="btn btn-success w-100">Proceed to Checkout</a>
    </div></div>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
