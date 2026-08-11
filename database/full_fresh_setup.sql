-- ============================================================
-- Mythili Magic Makes — FULL FRESH SETUP
-- Drops all old tables and recreates everything from scratch,
-- including youtube_link on products and 10 ready-made test
-- products (Test 1 .. Test 10).
--
-- Run this once against your database, e.g.:
--   mysql -u youruser -p yourdbname < full_fresh_setup.sql
-- or paste into phpMyAdmin's SQL tab and run.
--
-- WARNING: this DELETES all existing data (products, orders,
-- customers, wishlist, etc). Only run this if you really want
-- to start clean.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS otp_verifications;
DROP TABLE IF EXISTS wishlist;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS admin;
DROP TABLE IF EXISTS site_settings;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- TABLES
-- ============================================================

CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE products (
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

CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    reset_token VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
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

CREATE TABLE order_items (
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

CREATE TABLE wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist_item (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE otp_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    purpose VARCHAR(30) NOT NULL DEFAULT 'password_reset',
    expires_at DATETIME NOT NULL,
    is_used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

CREATE TABLE site_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value VARCHAR(100) NOT NULL
);

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default admin login: username = admin , password = admin123
INSERT INTO admin (username, password, email) VALUES
('admin', '$2y$10$92IX3ir3d/wqZbHZKQxYAOa1e2XoNz2qerV2oDPGCFCn.jaP5g0Rq', 'admin@mathilimagic.com');

INSERT INTO categories (name) VALUES ('Sarees'), ('Kurtis'), ('Dresses'), ('Accessories');

INSERT INTO site_settings (setting_key, setting_value) VALUES
('review_avg_rating', '4.9 ★'),
('review_happy_customers', '500+'),
('review_orders_delivered', '1,200+'),
('review_handmade_percent', '100%');

-- 10 test products (Test 1 .. Test 10) — mix of insta/youtube
-- links and descriptions to try out badges + See more toggle.
INSERT INTO products
    (name, category_id, mrp, discount_percent, selling_price, image, insta_link, youtube_link, description, stock)
VALUES
('Test 1',  (SELECT id FROM categories WHERE name='Sarees'),      999.00,  10, 899.10,  NULL, 'https://www.instagram.com/reel/test1/',  'https://www.youtube.com/watch?v=test1',  'This is a short test description for Test 1. It is intentionally long enough to wrap past two lines so you can check that the See more / See less toggle works correctly on the shop and wishlist pages.', 50),
('Test 2',  (SELECT id FROM categories WHERE name='Kurtis'),      1499.00, 15, 1274.15, NULL, 'https://www.instagram.com/reel/test2/',  'https://www.youtube.com/watch?v=test2',  'Test description for Test 2 — checking the Instagram badge and YouTube badge appear together on the card without overlapping each other.', 40),
('Test 3',  (SELECT id FROM categories WHERE name='Dresses'),     799.00,  0,  799.00,  NULL, NULL, 'https://www.youtube.com/watch?v=test3',  'Test 3 has only a YouTube link and no Instagram link, to confirm the Instagram badge is correctly hidden when empty.', 30),
('Test 4',  (SELECT id FROM categories WHERE name='Accessories'), 2499.00, 20, 1999.20, NULL, 'https://www.instagram.com/reel/test4/',  NULL, 'Test 4 has only an Instagram link and no YouTube link, to confirm the YouTube badge is correctly hidden when empty.', 25),
('Test 5',  (SELECT id FROM categories WHERE name='Sarees'),      599.00,  5,  569.05,  NULL, NULL, NULL, NULL, 60),
('Test 6',  (SELECT id FROM categories WHERE name='Kurtis'),      1999.00, 25, 1499.25, NULL, 'https://www.instagram.com/reel/test6/',  'https://www.youtube.com/watch?v=test6',  'Short desc for Test 6.', 15),
('Test 7',  (SELECT id FROM categories WHERE name='Dresses'),     3499.00, 30, 2449.30, NULL, 'https://www.instagram.com/reel/test7/',  'https://www.youtube.com/watch?v=test7',  'Test 7 description — a slightly longer piece of text to make sure the See more link shows up and expands cleanly without breaking the card layout on mobile screens.', 10),
('Test 8',  (SELECT id FROM categories WHERE name='Accessories'), 1299.00, 0,  1299.00, NULL, NULL, NULL, 'Test 8 has a description but no links at all, to confirm the card still looks fine with just text and no badges.', 45),
('Test 9',  (SELECT id FROM categories WHERE name='Sarees'),      4999.00, 40, 2999.40, NULL, 'https://www.instagram.com/reel/test9/',  'https://www.youtube.com/watch?v=test9',  'Test 9 description for checking discount percentage and strikethrough MRP display alongside the badges and See more toggle.', 5),
('Test 10', (SELECT id FROM categories WHERE name='Kurtis'),      1899.00, 12, 1671.12, NULL, 'https://www.instagram.com/reel/test10/', 'https://www.youtube.com/watch?v=test10', 'Test 10 — last one in the batch, used to confirm everything renders correctly across a full grid of ten test products.', 20);
