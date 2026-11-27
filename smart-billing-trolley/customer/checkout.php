<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];

$st = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ?");
$st->execute([$cid]);
$customer = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // 1. Duplicate-submission guard: token is single use
    $token = $_POST['checkout_token'] ?? '';
    if ($token === '' || !hash_equals($_SESSION['checkout_token'] ?? '', $token)) {
        flash('warning', 'This checkout was already submitted or has expired.');
        redirect('/customer/orders.php');
    }
    unset($_SESSION['checkout_token']);

    // 2. Validate payment details
    $method = $_POST['payment_method'] ?? '';
    $err = '';
    $success = true;
    $methodDb = '';
    $ref = null;
    if ($method === 'cod') {
        $methodDb = 'Cash on Delivery';
    } elseif ($method === 'upi') {
        $methodDb = 'UPI';
        $upi = trim($_POST['upi_id'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9._-]{2,}@[a-zA-Z]{2,}$/', $upi)) { $err = 'Enter a valid UPI ID like name@bank.'; }
        elseif (stripos($upi, 'fail') === 0) { $success = false; }      // simulation: UPI ID starting with "fail" fails
    } elseif ($method === 'card') {
        $methodDb = 'Card';
        $num = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
        if (trim($_POST['card_name'] ?? '') === '') { $err = 'Enter the name on the card.'; }
        elseif (!preg_match('/^[0-9]{16}$/', $num)) { $err = 'Card number must be 16 digits.'; }
        elseif (!preg_match('/^(0[1-9]|1[0-2])\/[0-9]{2}$/', trim($_POST['card_expiry'] ?? ''))) { $err = 'Expiry must be MM/YY.'; }
        elseif (!preg_match('/^[0-9]{3}$/', $_POST['card_cvv'] ?? '')) { $err = 'CVV must be 3 digits.'; }
        elseif (substr($num, -4) === '0000') { $success = false; }       // simulation: card ending 0000 fails
    } else {
        $err = 'Please select a payment method.';
    }
    if ($err) { flash('danger', $err); redirect('/customer/checkout.php'); }

    $payStatus = ($method === 'cod') ? 'Pending' : ($success ? 'Success' : 'Failed');
    if ($method !== 'cod') { $ref = 'SIM' . strtoupper(bin2hex(random_bytes(5))); }
    $orderStatus = $success ? 'Placed' : 'Cancelled';

    // 3. Place the order inside ONE database transaction
    try {
        $pdo->beginTransaction();

        // Lock the products in this cart so nobody else can buy the same stock meanwhile
        $st = $pdo->prepare("SELECT c.quantity, p.product_id, p.product_name, p.price, p.gst_rate,
                                    p.discount_percent, p.stock_quantity
                             FROM cart_items c JOIN products p ON p.product_id = c.product_id
                             WHERE c.customer_id = ? FOR UPDATE");
        $st->execute([$cid]);
        $rows = $st->fetchAll();
        if (!$rows) { throw new RuntimeException('Your cart is empty.'); }
        foreach ($rows as $r) {
            if ($r['quantity'] > $r['stock_quantity']) {
                throw new RuntimeException('Not enough stock for ' . $r['product_name'] . ' (available: ' . $r['stock_quantity'] . ').');
            }
        }
        $bill = calc_bill($rows);   // prices come from the database, never from the browser

        $orderNo = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $invNo   = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $pdo->prepare("INSERT INTO orders (order_number, invoice_number, customer_id, subtotal, discount_total,
                                           gst_total, final_amount, order_status, checkout_token)
                       VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$orderNo, $invNo, $cid, $bill['subtotal'], $bill['discount'], $bill['gst'],
                       $bill['final'], $orderStatus, $token]);
        $orderId = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity,
                                                           discount_percent, gst_rate, line_total) VALUES (?,?,?,?,?,?,?,?)");
        foreach ($bill['lines'] as $l) {
            $insItem->execute([$orderId, $l['product_id'], $l['product_name'], $l['price'], $l['quantity'],
                               $l['discount_percent'], $l['gst_rate'], $l['line_total']]);
        }

        $pdo->prepare("INSERT INTO payments (order_id, payment_method, payment_status, amount, transaction_ref)
                       VALUES (?,?,?,?,?)")
            ->execute([$orderId, $methodDb, $payStatus, $bill['final'], $ref]);

        if ($success) {
            $upd = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ?
                                  WHERE product_id = ? AND stock_quantity >= ?");
            foreach ($bill['lines'] as $l) {
                $upd->execute([$l['quantity'], $l['product_id'], $l['quantity']]);
                if ($upd->rowCount() !== 1) { throw new RuntimeException('Stock changed for ' . $l['product_name'] . '. Please review your cart.'); }
            }
            $pdo->prepare("DELETE FROM cart_items WHERE customer_id = ?")->execute([$cid]);
        }
        $pdo->commit();

        if ($success) {
            flash('success', $method === 'cod' ? 'Order placed! Pay cash on delivery.' : 'Payment Successful! Your order is placed.');
        } else {
            flash('danger', 'Payment Failed. Your order was not placed and your cart is unchanged. Try again.');
        }
        redirect('/customer/order_view.php?id=' . $orderId);

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }   // undo everything
        if ($ex instanceof PDOException && $ex->getCode() === '23000') {
            flash('warning', 'This order was already submitted.');
            redirect('/customer/orders.php');
        }
        $msg = ($ex instanceof RuntimeException) ? $ex->getMessage() : 'Something went wrong. No money was charged and nothing was saved.';
        flash('danger', $msg);
        redirect('/customer/cart.php');
    }
}

// ---------- GET: show checkout page ----------
$bill = calc_bill(get_cart($pdo, $cid));
if (!$bill['lines']) { flash('info', 'Your cart is empty.'); redirect('/customer/cart.php'); }
foreach ($bill['lines'] as $l) {
    if ($l['quantity'] > $l['stock_quantity']) {
        flash('warning', 'Please reduce the quantity of ' . $l['product_name'] . ' (only ' . $l['stock_quantity'] . ' left).');
        redirect('/customer/cart.php');
    }
}
$_SESSION['checkout_token'] = bin2hex(random_bytes(16));

$pageTitle = 'Checkout';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Checkout</h3>
<form method="post" id="orderForm" class="row g-4">
  <?= csrf_field() ?>
  <input type="hidden" name="checkout_token" value="<?= e($_SESSION['checkout_token']) ?>">
  <div class="col-lg-7">
    <div class="card shadow-sm mb-3"><div class="card-body">
      <h5>Customer Details</h5>
      <p class="mb-0"><strong><?= e($customer['name']) ?></strong><br><?= e($customer['email']) ?><br><?= e($customer['phone']) ?></p>
    </div></div>
    <div class="card shadow-sm mb-3"><div class="card-body">
      <h5>Order Details</h5>
      <div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th class="text-end">Total</th></tr></thead>
        <?php foreach ($bill['lines'] as $l): ?>
          <tr><td><?= e($l['product_name']) ?></td><td><?= money($l['price']) ?></td><td><?= (int)$l['quantity'] ?></td><td class="text-end"><?= money($l['gross']) ?></td></tr>
        <?php endforeach; ?>
      </table></div>
    </div></div>
    <div class="card shadow-sm"><div class="card-body">
      <h5>Payment Method <small class="text-muted">(simulation only)</small></h5>
      <div class="form-check"><input class="form-check-input" type="radio" name="payment_method" id="pcod" value="cod" required><label class="form-check-label" for="pcod">Cash on Delivery</label></div>
      <div class="form-check"><input class="form-check-input" type="radio" name="payment_method" id="pupi" value="upi"><label class="form-check-label" for="pupi">UPI Payment</label></div>
      <div class="pay-fields d-none ms-4 mb-2" data-method="upi">
        <input class="form-control" name="upi_id" placeholder="yourname@bank">
        <small class="text-muted">Demo: a UPI ID starting with "fail" simulates a failed payment.</small>
      </div>
      <div class="form-check"><input class="form-check-input" type="radio" name="payment_method" id="pcard" value="card"><label class="form-check-label" for="pcard">Debit / Credit Card</label></div>
      <div class="pay-fields d-none ms-4" data-method="card">
        <input class="form-control mb-2" name="card_name" placeholder="Name on card">
        <input class="form-control mb-2" name="card_number" placeholder="16-digit card number" maxlength="19">
        <div class="row g-2"><div class="col"><input class="form-control" name="card_expiry" placeholder="MM/YY" maxlength="5"></div>
        <div class="col"><input class="form-control" type="password" name="card_cvv" placeholder="CVV" maxlength="3"></div></div>
        <small class="text-muted">Demo: a card number ending in 0000 simulates a failed payment. Use any other 16 digits to succeed. Never enter a real card.</small>
      </div>
    </div></div>
  </div>
  <div class="col-lg-5">
    <div class="card shadow-sm"><div class="card-body">
      <h5>Bill</h5>
      <table class="table table-sm mb-3">
        <tr><td>Subtotal</td><td class="text-end"><?= money($bill['subtotal']) ?></td></tr>
        <tr><td>Discount</td><td class="text-end text-success">− <?= money($bill['discount']) ?></td></tr>
        <tr><td>GST</td><td class="text-end"><?= money($bill['gst']) ?></td></tr>
        <tr class="fw-bold fs-5"><td>Final Total</td><td class="text-end"><?= money($bill['final']) ?></td></tr>
      </table>
      <button type="submit" class="btn btn-success btn-lg w-100">PLACE ORDER</button>
      <a href="cart.php" class="btn btn-link w-100 mt-1">Back to cart</a>
    </div></div>
  </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
