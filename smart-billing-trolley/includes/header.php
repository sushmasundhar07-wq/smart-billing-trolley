<?php
// includes/header.php - set $pageTitle (and $adminArea = true for admin pages) before including.
$pageTitle = $pageTitle ?? STORE_NAME;
$adminArea = $adminArea ?? false;
$cartCount = (!$adminArea && customer_logged_in()) ? cart_count($pdo, (int)$_SESSION['customer_id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= e(STORE_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $adminArea ? 'admin-area' : '' ?>">
<nav class="navbar navbar-expand-lg navbar-dark <?= $adminArea ? 'bg-dark' : 'bg-success' ?> sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?><?= $adminArea ? '/admin/dashboard.php' : '/index.php' ?>">
      <i class="bi bi-cart4"></i> <?= e(STORE_NAME) ?><?= $adminArea ? ' <small>Admin</small>' : '' ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto align-items-lg-center">
      <?php if ($adminArea): ?>
        <?php if (admin_logged_in()): ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/products.php">Products</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/categories.php">Categories</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/customers.php">Customers</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/orders.php">Orders</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/reports.php">Reports</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">View Store</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/logout.php">Logout</a></li>
        <?php endif; ?>
      <?php else: ?>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/products.php">Products</a></li>
        <?php if (customer_logged_in()): ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/orders.php">My Orders</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/profile.php">Profile</a></li>
          <li class="nav-item">
            <a class="nav-link position-relative" href="<?= BASE_URL ?>/customer/cart.php"><i class="bi bi-cart3 fs-5"></i>
              <?php if ($cartCount > 0): ?><span class="badge rounded-pill bg-warning text-dark"><?= $cartCount ?></span><?php endif; ?>
            </a>
          </li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/customer/login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-warning btn-sm ms-lg-2" href="<?= BASE_URL ?>/customer/register.php">Register</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/login.php"><small>Admin</small></a></li>
        <?php endif; ?>
      <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php foreach (flash() as [$type, $msg]): ?>
  <div class="alert alert-<?= e($type) ?> alert-dismissible fade show"><?= e($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endforeach; ?>
