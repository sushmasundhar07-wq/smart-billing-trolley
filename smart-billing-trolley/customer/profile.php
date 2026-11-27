<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_customer();
$cid = (int)$_SESSION['customer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (strlen($name) < 2 || strlen($name) > 100) { flash('danger', 'Enter a valid name.'); }
        elseif (!preg_match('/^[6-9][0-9]{9}$/', $phone)) { flash('danger', 'Enter a valid 10-digit mobile number.'); }
        else {
            $pdo->prepare("UPDATE customers SET name = ?, phone = ? WHERE customer_id = ?")->execute([$name, $phone, $cid]);
            $_SESSION['customer_name'] = $name;
            flash('success', 'Profile updated.');
        }
    } elseif (($_POST['action'] ?? '') === 'password') {
        $st = $pdo->prepare("SELECT password_hash FROM customers WHERE customer_id = ?");
        $st->execute([$cid]);
        $hash = $st->fetchColumn();
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $hash)) { flash('danger', 'Current password is wrong.'); }
        elseif (strlen($new) < 6) { flash('danger', 'New password must be at least 6 characters.'); }
        elseif ($new !== ($_POST['confirm_password'] ?? '')) { flash('danger', 'New passwords do not match.'); }
        else {
            $pdo->prepare("UPDATE customers SET password_hash = ? WHERE customer_id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $cid]);
            flash('success', 'Password changed.');
        }
    }
    redirect('/customer/profile.php');
}
$st = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ?");
$st->execute([$cid]);
$c = $st->fetch();

$pageTitle = 'My Profile';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">My Profile</h3>
<div class="row g-4">
  <div class="col-md-6"><div class="card shadow-sm"><div class="card-body">
    <h5>Details</h5>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="mb-3"><label class="form-label">Email (cannot be changed)</label><input class="form-control" value="<?= e($c['email']) ?>" disabled></div>
      <div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($c['name']) ?>" required></div>
      <div class="mb-3"><label class="form-label">Phone</label><input class="form-control" name="phone" maxlength="10" value="<?= e($c['phone']) ?>" required></div>
      <button class="btn btn-success">Save</button>
    </form></div></div></div>
  <div class="col-md-6"><div class="card shadow-sm"><div class="card-body">
    <h5>Change password</h5>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="mb-3"><label class="form-label">Current password</label><input type="password" class="form-control" name="current_password" required></div>
      <div class="mb-3"><label class="form-label">New password</label><input type="password" class="form-control" name="new_password" required></div>
      <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" class="form-control" name="confirm_password" required></div>
      <button class="btn btn-dark">Change password</button>
    </form></div></div></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
