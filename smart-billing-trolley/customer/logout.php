<?php
require_once __DIR__ . '/../includes/functions.php';
unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['checkout_token']);
session_regenerate_id(true);
flash('info', 'You have been logged out.');
redirect('/customer/login.php');
