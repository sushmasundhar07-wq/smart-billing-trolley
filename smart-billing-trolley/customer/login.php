<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
if (customer_logged_in()) { redirect('/customer/dashboard.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $st = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
    $st->execute([$email]);
    $c = $st->fetch();
    if ($c && password_verify($_POST['password'] ?? '', $c['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int)$c['customer_id'];
        $_SESSION['customer_name'] = $c['name'];
        redirect('/customer/dashboard.php');
    }
    $error = 'Invalid email or password.';
}
$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-4">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h3 class="mb-3">Customer Login</h3>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
      <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" required></div>
      <button class="btn btn-success w-100">Login</button>
    </form>
    <p class="mt-3 mb-0 text-center">New here? <a href="register.php">Create an account</a></p>
  </div></div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
