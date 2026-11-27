<?php
// includes/functions.php - shared helpers. Include this FIRST on every page.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Settings (change if your folder name is different) ----
define('BASE_URL', '/smart-billing-trolley');
define('STORE_NAME', 'Smart Billing Supermart');
define('STORE_ADDRESS', '12 MG Road, Bengaluru, Karnataka 560001');
define('STORE_GSTIN', 'GSTIN: SAMPLE-ONLY (college project)');
define('LOW_STOCK_LIMIT', 10);

require_once __DIR__ . '/../config/database.php';   // creates $pdo

const PRODUCT_SELECT = "SELECT p.*, c.category_name
                        FROM products p
                        JOIN categories c ON c.category_id = p.category_id";

// ---- Output / navigation ----
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return '₹' . number_format((float)$n, 2); }
function redirect($path) { header('Location: ' . BASE_URL . $path); exit; }

function redirect_back($fallback = '/customer/cart.php') {
    $b = $_POST['back'] ?? '';
    if (strpos($b, BASE_URL . '/') === 0 && !preg_match('/[\r\n]/', $b) && strpos($b, '//') === false) {
        header('Location: ' . $b);
        exit;
    }
    redirect($fallback);
}

// ---- Flash messages ----
function flash($type = null, $msg = null) {
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return; }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---- CSRF protection ----
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Invalid request (CSRF check failed). Please go back and try again.');
    }
}

// ---- Products ----
function product_emoji($category) {
    $map = ['Grocery' => '🌾', 'Fruits' => '🍎', 'Vegetables' => '🥦', 'Dairy' => '🥛',
            'Snacks' => '🍿', 'Bakery' => '🍞', 'Personal Care' => '🧴', 'Household Products' => '🧽'];
    return $map[$category] ?? '🛒';
}
function product_image($p, $big = false) {
    $file = basename($p['image'] ?? 'default.png');
    $path = __DIR__ . '/../assets/images/products/' . $file;
    $cls = $big ? 'product-img product-img-lg' : 'product-img';
    if ($file !== 'default.png' && is_file($path)) {
        return '<img class="' . $cls . '" src="' . BASE_URL . '/assets/images/products/' . e($file) . '" alt="' . e($p['product_name']) . '">';
    }
    return '<div class="' . $cls . ' product-emoji">' . product_emoji($p['category_name'] ?? '') . '</div>';
}
function discounted_price($p) {
    return round($p['price'] * (1 - $p['discount_percent'] / 100), 2);
}

// ---- Cart & billing ----
function get_cart(PDO $pdo, $customerId) {
    $st = $pdo->prepare("SELECT c.cart_item_id, c.quantity, p.product_id, p.product_name, p.price,
                                p.gst_rate, p.discount_percent, p.stock_quantity, p.image, cat.category_name
                         FROM cart_items c
                         JOIN products p ON p.product_id = c.product_id
                         JOIN categories cat ON cat.category_id = p.category_id
                         WHERE c.customer_id = ? ORDER BY c.added_at");
    $st->execute([$customerId]);
    return $st->fetchAll();
}
function cart_count(PDO $pdo, $customerId) {
    $st = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE customer_id = ?");
    $st->execute([$customerId]);
    return (int)$st->fetchColumn();
}
/*
 * Billing rules (prices always come from the database rows passed in):
 *   gross    = price x quantity
 *   discount = gross x discount% / 100
 *   gst      = (gross - discount) x gst% / 100
 *   line     = gross - discount + gst
 *   FINAL    = subtotal - discount + gst
 */
function calc_bill(array $rows) {
    $lines = []; $sub = 0; $disc = 0; $gst = 0; $qty = 0;
    foreach ($rows as $r) {
        $gross = round($r['price'] * $r['quantity'], 2);
        $d = round($gross * $r['discount_percent'] / 100, 2);
        $g = round(($gross - $d) * $r['gst_rate'] / 100, 2);
        $r['gross'] = $gross;
        $r['discount'] = $d;
        $r['gst'] = $g;
        $r['line_total'] = round($gross - $d + $g, 2);
        $lines[] = $r;
        $sub += $gross; $disc += $d; $gst += $g; $qty += $r['quantity'];
    }
    return [
        'lines' => $lines, 'qty' => $qty,
        'subtotal' => round($sub, 2), 'discount' => round($disc, 2),
        'gst' => round($gst, 2), 'final' => round($sub - $disc + $gst, 2),
    ];
}
