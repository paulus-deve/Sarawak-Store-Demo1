-- TMT3693 / TMN3223 Web Application Development
-- Sarawak Crafts Online Store - Database Schema (MySQL / MariaDB)

CREATE DATABASE IF NOT EXISTS sarawak_crafts_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sarawak_crafts_db;

-- 1. Users (Members & Administrators)
CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    delivery_address VARCHAR(200) NOT NULL,
    postcode CHAR(5) NOT NULL,
    city VARCHAR(80) NOT NULL,
    state VARCHAR(60) NOT NULL,
    role ENUM('member', 'admin') NOT NULL DEFAULT 'member',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_user_email_lowercase CHECK (email = LOWER(email))
) ENGINE=InnoDB;

-- 2. Product Categories (1:N with products)
CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(1000) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Sarawak Craft Products
CREATE TABLE products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description VARCHAR(1000) NOT NULL,
    price DECIMAL(7,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    image_path VARCHAR(255) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_product_price_range
        CHECK (price > 0.00 AND price <= 99999.99),
    CONSTRAINT chk_product_stock_range
        CHECK (stock <= 9999),
    INDEX idx_products_category (category_id),
    INDEX idx_products_price (price),
    INDEX idx_products_availability (is_available, stock)
) ENGINE=InnoDB;

-- 4. Craft Tags (for Many-to-Many relationship with products)
CREATE TABLE product_tags (
    tag_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    slug VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 5. Product-Tag Junction Table (M:N between products and product_tags)
CREATE TABLE product_tag_map (
    product_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, tag_id),
    CONSTRAINT fk_ptm_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ptm_tag
        FOREIGN KEY (tag_id) REFERENCES product_tags(tag_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Shopping Cart Items (1:N with users and products)
CREATE TABLE cart_items (
    cart_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    session_token VARCHAR(128) NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cart_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_cart_quantity
        CHECK (quantity >= 1 AND quantity <= 9999),
    UNIQUE KEY uq_cart_session_product (session_token, product_id)
) ENGINE=InnoDB;

-- 7. Orders (1:N with users)
CREATE TABLE orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    status ENUM(
        'Cart',
        'Pending Payment',
        'Confirmed',
        'Processing',
        'Completed',
        'Cancelled',
        'Failed'
    ) NOT NULL DEFAULT 'Pending Payment',
    subtotal_amount DECIMAL(8,2) NOT NULL,
    shipping_fee DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(8,2) NOT NULL,
    shipping_address VARCHAR(200) NOT NULL,
    shipping_postcode CHAR(5) NOT NULL,
    shipping_city VARCHAR(80) NOT NULL,
    shipping_state VARCHAR(60) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_order_amounts
        CHECK (subtotal_amount >= 0.00 AND shipping_fee >= 0.00 AND total_amount >= 0.00),
    INDEX idx_orders_user_status (user_id, status),
    INDEX idx_orders_created_at (created_at)
) ENGINE=InnoDB;

-- 8. Order Items (1:N with orders and products)
CREATE TABLE order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name_snapshot VARCHAR(100) NOT NULL,
    unit_price DECIMAL(7,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total DECIMAL(8,2) NOT NULL,
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_order_item_qty
        CHECK (quantity >= 1 AND quantity <= 9999),
    CONSTRAINT chk_order_item_prices
        CHECK (unit_price > 0.00 AND line_total > 0.00)
) ENGINE=InnoDB;

-- 9. Dummy Payments & Receipt Tracking (1:N with orders)
CREATE TABLE payments (
    payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    transaction_ref VARCHAR(64) NOT NULL UNIQUE,
    amount_paid DECIMAL(8,2) NOT NULL,
    payment_status ENUM('Pending', 'Paid', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
    receipt_emailed TINYINT(1) NOT NULL DEFAULT 0,
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_payment_amount
        CHECK (amount_paid >= 0.00)
) ENGINE=InnoDB;

-- 10. Admin Audit Logs (Tracks price, stock, order-status, and admin updates)
CREATE TABLE admin_audit_logs (
    audit_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_user_id INT UNSIGNED NOT NULL,
    action_type ENUM(
        'PRICE_CHANGE',
        'STOCK_CHANGE',
        'ORDER_STATUS_CHANGE',
        'PRODUCT_CREATE',
        'PRODUCT_UPDATE',
        'CATEGORY_MANAGE',
        'MEMBER_STATUS_CHANGE'
    ) NOT NULL,
    target_table VARCHAR(50) NOT NULL,
    target_id VARCHAR(50) NOT NULL,
    old_value VARCHAR(255) NULL,
    new_value VARCHAR(255) NULL,
    details VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_admin_user
        FOREIGN KEY (admin_user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_audit_action_time (action_type, created_at)
) ENGINE=InnoDB;