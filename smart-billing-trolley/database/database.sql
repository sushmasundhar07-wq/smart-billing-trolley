-- Smart Billing Trolley Management System - Stage 1 schema
-- Import via phpMyAdmin (Import tab)

CREATE DATABASE IF NOT EXISTS smart_billing_trolley
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_billing_trolley;

-- 1. customers
CREATE TABLE customers (
  customer_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  phone         VARCHAR(15)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_customers_email (email)
) ENGINE=InnoDB;

-- 2. admins (separate table = separate login)
CREATE TABLE admins (
  admin_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB;

-- 3. categories
CREATE TABLE categories (
  category_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(80) NOT NULL,
  UNIQUE KEY uq_category_name (category_name)
) ENGINE=InnoDB;

-- 4. products
CREATE TABLE products (
  product_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id      INT UNSIGNED NOT NULL,
  product_name     VARCHAR(150) NOT NULL,
  description      TEXT,
  price            DECIMAL(10,2) NOT NULL,
  stock_quantity   INT UNSIGNED NOT NULL DEFAULT 0,
  gst_rate         DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  image            VARCHAR(255) DEFAULT 'default.png',
  is_featured      TINYINT(1) NOT NULL DEFAULT 0,
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_products_category (category_id),
  KEY idx_products_name (product_name),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories(category_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. cart_items
CREATE TABLE cart_items (
  cart_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id  INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED NOT NULL,
  quantity     INT UNSIGNED NOT NULL DEFAULT 1,
  added_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_customer_product (customer_id, product_id),
  CONSTRAINT fk_cart_customer FOREIGN KEY (customer_id)
    REFERENCES customers(customer_id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id)
    REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. orders
CREATE TABLE orders (
  order_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number   VARCHAR(30) NOT NULL,
  invoice_number VARCHAR(30) NOT NULL,
  customer_id    INT UNSIGNED NOT NULL,
  subtotal       DECIMAL(10,2) NOT NULL,
  discount_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  gst_total      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  final_amount   DECIMAL(10,2) NOT NULL,
  order_status   ENUM('Placed','Cancelled') NOT NULL DEFAULT 'Placed',
  checkout_token VARCHAR(64) NOT NULL,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_order_number (order_number),
  UNIQUE KEY uq_invoice_number (invoice_number),
  UNIQUE KEY uq_checkout_token (checkout_token),
  KEY idx_orders_customer (customer_id),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id)
    REFERENCES customers(customer_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. order_items (name/price copied at purchase time)
CREATE TABLE order_items (
  order_item_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id         INT UNSIGNED NOT NULL,
  product_id       INT UNSIGNED NULL,
  product_name     VARCHAR(150) NOT NULL,
  unit_price       DECIMAL(10,2) NOT NULL,
  quantity         INT UNSIGNED NOT NULL,
  discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  gst_rate         DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  line_total       DECIMAL(10,2) NOT NULL,
  KEY idx_items_order (order_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id)
    REFERENCES orders(order_id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id)
    REFERENCES products(product_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. payments (one per order)
CREATE TABLE payments (
  payment_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id        INT UNSIGNED NOT NULL,
  payment_method  ENUM('Cash on Delivery','UPI','Card') NOT NULL,
  payment_status  ENUM('Pending','Success','Failed') NOT NULL,
  amount          DECIMAL(10,2) NOT NULL,
  transaction_ref VARCHAR(40) NULL,
  paid_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payment_order (order_id),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id)
    REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed: the 8 required categories
INSERT INTO categories (category_name) VALUES
('Grocery'),('Fruits'),('Vegetables'),('Dairy'),
('Snacks'),('Bakery'),('Personal Care'),('Household Products');
