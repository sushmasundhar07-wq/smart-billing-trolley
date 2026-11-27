<?php
// includes/auth.php - login checks (role-based access). Include AFTER functions.php.
function customer_logged_in() { return !empty($_SESSION['customer_id']); }
function admin_logged_in()    { return !empty($_SESSION['admin_id']); }

function require_customer() {
    if (!customer_logged_in()) {
        flash('warning', 'Please login to continue.');
        redirect('/customer/login.php');
    }
}
function require_admin() {
    if (!admin_logged_in()) {
        flash('warning', 'Administrator login required.');
        redirect('/admin/login.php');
    }
}
