<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
if (admin_logged_in()) { redirect('/admin/dashboard.php'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $st->execute([trim($_POST['username'] ?? '')]);
    $a = $st->fetch();
    if ($a && password_verify($_POST['password'] ?? '', $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$a['admin_id'];
        $_SESSION['admin_name'] = $a['username'];
        redirect('/admin/dashboard.php');
    }
    $error = 'Invalid admin username or password.';
}
$adminArea = true;
$pageTitle = 'Admin Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-4">
  <div class="card shadow-sm"><div class="card-body p-4">
    <h3 class="mb-3">Admin Login</h3>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" required></div>
      <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" required></div>
      <button class="btn btn-dark w-100">Login</button>
    </form>
    <p class="mt-3 mb-0 small text-muted">First time? Run <code>setup.php</code> once to create the admin account.</p>
  </div></div>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
