<?php
// setup.php - run ONCE in the browser: http://localhost/smart-billing-trolley/setup.php
// Creates the admin account and loads the 51 sample products from database/products.csv.
// DELETE this file afterwards.
require_once __DIR__ . '/includes/functions.php';

$msgs = [];
// 1. Admin account (username: admin / password: Admin@123)
$count = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
if ($count === 0) {
    $st = $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
    $st->execute(['admin', password_hash('Admin@123', PASSWORD_DEFAULT)]);
    $msgs[] = 'Admin created. Username: admin | Password: Admin@123 (change it later).';
} else {
    $msgs[] = 'Admin already exists - skipped.';
}

// 2. Sample products
$count = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
if ($count === 0) {
    $cat = [];
    foreach ($pdo->query("SELECT category_id, category_name FROM categories") as $r) {
        $cat[$r['category_name']] = $r['category_id'];
    }
    $fh = fopen(__DIR__ . '/database/products.csv', 'r');
    fgetcsv($fh); // skip header
    $ins = $pdo->prepare("INSERT INTO products (product_id, category_id, product_name, description, price,
                           stock_quantity, gst_rate, discount_percent, image, is_featured)
                          VALUES (?,?,?,?,?,?,?,?,?,?)");
    $n = 0;
    while (($r = fgetcsv($fh)) !== false) {
        if (count($r) < 10 || !isset($cat[$r[2]])) { continue; }
        $ins->execute([$r[0], $cat[$r[2]], $r[1], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8], $r[9]]);
        $n++;
    }
    fclose($fh);
    $msgs[] = "$n sample products imported.";
} else {
    $msgs[] = 'Products already exist - skipped.';
}
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Setup</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="container py-5"><h2>Setup finished</h2>
<ul><?php foreach ($msgs as $m) echo '<li>' . e($m) . '</li>'; ?></ul>
<p class="text-danger fw-bold">Now delete setup.php from the project folder.</p>
<a class="btn btn-success" href="<?= BASE_URL ?>/index.php">Go to store</a>
<a class="btn btn-dark" href="<?= BASE_URL ?>/admin/login.php">Admin login</a>
</body></html>
