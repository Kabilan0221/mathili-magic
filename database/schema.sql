-- Mythili Magic Makes E-Commerce Database Schema
-- Import this file via phpMyAdmin (SQL tab) after creating your database

CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin login: username = admin , password = admin123
-- (password below is bcrypt hash of "admin123")
INSERT INTO admin (username, password, email) VALUES
('admin', '$2y$10$92IX3ir3d/wqZbHZKQxYAOa1e2XoNz2qerV2oDPGCFCn.jaP5g0Rq', 'admin@mathilimagic.com');

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category_id INT,
    mrp DECIMAL(10,2) NOT NULL,
    discount_percent DECIMAL(5,2) DEFAULT 0,
    selling_price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    insta_link VARCHAR(255),
    youtube_link VARCHAR(255),
    description TEXT,
    stock INT DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    reset_token VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(15) NOT NULL,
    door_no VARCHAR(50) NOT NULL,
    address_line1 VARCHAR(150) NOT NULL,
    address_line2 VARCHAR(150) DEFAULT NULL,
    taluk VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'India',
    pincode VARCHAR(10) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_status VARCHAR(20) DEFAULT 'pending',
    payment_method VARCHAR(20) DEFAULT 'online',
    razorpay_order_id VARCHAR(100),
    razorpay_payment_id VARCHAR(100),
    order_status VARCHAR(30) DEFAULT 'placed',
    expected_delivery_date DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    mrp DECIMAL(10,2) NOT NULL DEFAULT 0,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist_item (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS otp_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    purpose VARCHAR(30) NOT NULL DEFAULT 'password_reset',
    expires_at DATETIME NOT NULL,
    is_used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value VARCHAR(100) NOT NULL
);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('review_avg_rating', '4.9 ★'),
('review_happy_customers', '500+'),
('review_orders_delivered', '1,200+'),
('review_handmade_percent', '100%');

INSERT INTO categories (name) VALUES ('Sarees'), ('Kurtis'), ('Dresses'), ('Accessories');

-- ============================================================
-- MIGRATION: if you already have a database from before, run
-- this instead of recreating tables (CREATE TABLE IF NOT EXISTS
-- above won't add the new site_settings table to an existing DB
-- unless you run it fresh):
--
-- CREATE TABLE IF NOT EXISTS site_settings (
--     setting_key VARCHAR(50) PRIMARY KEY,
--     setting_value VARCHAR(100) NOT NULL
-- );
-- INSERT INTO site_settings (setting_key, setting_value) VALUES
-- ('review_avg_rating', '4.9 ★'),
-- ('review_happy_customers', '500+'),
-- ('review_orders_delivered', '1,200+'),
-- ('review_handmade_percent', '100%');
-- ============================================================

-- ============================================================
-- MIGRATION: if you already have an `orders` table with the old
-- single `address TEXT` column, run this instead of recreating
-- the table (CREATE TABLE IF NOT EXISTS above won't alter it):
--
-- ALTER TABLE orders
--     ADD COLUMN door_no VARCHAR(50) NOT NULL DEFAULT '' AFTER customer_phone,
--     ADD COLUMN address_line1 VARCHAR(150) NOT NULL DEFAULT '' AFTER door_no,
--     ADD COLUMN address_line2 VARCHAR(150) DEFAULT NULL AFTER address_line1,
--     ADD COLUMN taluk VARCHAR(100) NOT NULL DEFAULT '' AFTER address_line2,
--     ADD COLUMN district VARCHAR(100) NOT NULL DEFAULT '' AFTER taluk,
--     ADD COLUMN state VARCHAR(100) NOT NULL DEFAULT '' AFTER district,
--     ADD COLUMN country VARCHAR(100) NOT NULL DEFAULT 'India' AFTER state,
--     ADD COLUMN pincode VARCHAR(10) NOT NULL DEFAULT '' AFTER country,
--     DROP COLUMN address;
-- ============================================================

-- ============================================================
-- MIGRATION: if you already have a `products` table (created
-- before youtube_link was added), run this to add the column
-- (CREATE TABLE IF NOT EXISTS above won't alter an existing table):
--
-- ALTER TABLE products
--     ADD COLUMN youtube_link VARCHAR(255) AFTER insta_link;
-- ============================================================

-- ============================================================
-- MIGRATION: if you already have an `order_items` table (created
-- before mrp was added), run this to add the column so invoices
-- can show Total (MRP) and Discount alongside Grand total:
--
-- ALTER TABLE order_items
--     ADD COLUMN mrp DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER product_name;
-- ============================================================
