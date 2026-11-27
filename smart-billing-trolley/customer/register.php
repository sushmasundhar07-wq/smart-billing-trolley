<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
if (customer_logged_in()) { redirect('/customer/dashboard.php'); }

$errors = []; $old = ['name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';
    $conf = $_POST['confirm_password'] ?? '';
    $old = ['name' => $name, 'email' => $email, 'phone' => $phone];

    if (strlen($name) < 2 || strlen($name) > 100) $errors[] = 'Enter your full name (2-100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) $errors[] = 'Enter a valid 10-digit Indian mobile number.';
    if (strlen($pass) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pass !== $conf) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $st = $pdo->prepare("SELECT 1 FROM customers WHERE email = ?");
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = 'This email is already registered. Please login.';
        } else {
            $st = $pdo->prepare("INSERT INTO customers (name, email, phone, password_hash) VALUES (?,?,?,?)");
            $st->execute([$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Registration successful! Please login.');
            redirect('/customer/login.php');
        }
    }
}
$pageTitle = 'Register';
include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h3 class="mb-3">Create account</h3>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Full name</label><input class="form-control" name="name" value="<?= e($old['name']) ?>" required></div>
      <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= e($old['email']) ?>" required></div>
      <div class="mb-3"><label class="form-label">Phone number</label><input class="form-control" name="phone" maxlength="10" value="<?= e($old['phone']) ?>" required></div>
      <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" required></div>
      <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" class="form-control" name="confirm_password" required></div>
      <button class="btn btn-success w-100">Register</button>
    </form>
    <p class="mt-3 mb-0 text-center">Already registered? <a href="login.php">Login</a></p>
  </div></div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
