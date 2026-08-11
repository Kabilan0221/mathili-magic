# Mythili Magic Makes — E-Commerce Site (PHP + MySQL)

## Setup steps (cPanel/Hostinger)

1. **Files upload pannunga**
   - Intha zip la irukura ella files um `public_html` (or ungal domain folder) la upload pannunga.

2. **Database create pannunga**
   - cPanel → MySQL Databases → puthu DB create pannunga (eg: `mathilimagic_db`)
   - DB user create pannitu, database ku assign pannunga (ALL PRIVILEGES)
   - phpMyAdmin open pannitu, `database/schema.sql` file import pannunga (SQL tab → file choose → Go)

3. **Connection settings update pannunga**
   - `config/db_connect.php` file open pannunga
   - `DB_NAME`, `DB_USER`, `DB_PASS` — cPanel la irundhu kedaicha values podunga (`DB_HOST` mostly `localhost` ah irukum)

4. **Razorpay keys add pannunga**
   - https://dashboard.razorpay.com → Settings → API Keys
   - `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET` — same file la podunga
   - Testing ku "Test Mode" keys use pannunga, live ku "Live Mode" keys

5. **Folder permission**
   - `assets/uploads/` folder ku 755 (or 775) permission kudunga — image upload work aaganum na

## Default admin login

- URL: `yourdomain.com/admin/login.php`
- Username: `admin`
- Password: `admin123`

**⚠️ Login aana odane password ah "Forgot password" mூலம் maathikonga (security ku).**

## Customer site

- URL: `yourdomain.com/` (or `yourdomain.com/customer/shop.php`)
- Puthu customers "Sign up" pannikonga

## Folder structure

```
mathili-magic/
├── admin/              → Admin panel (login, add product, orders, sales report)
├── customer/            → Customer panel (shop, cart, checkout, payment, invoice)
├── config/db_connect.php → Database + Razorpay settings (EDIT THIS FIRST)
├── includes/            → Shared code (functions, headers)
├── assets/css/          → Styling
├── assets/uploads/       → Product images get saved here
└── database/schema.sql  → Import this into phpMyAdmin
```

## If you already imported the database before

A `wishlist` table was added for the heart/wishlist feature. Run this once in phpMyAdmin → SQL tab:

```sql
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist_item (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);
```

(If this is a fresh install, skip this — `database/schema.sql` already includes it.)

## Order tracking update (shipped / out for delivery / expected date)

If you already imported the database before, run this once in phpMyAdmin → SQL tab:

```sql
ALTER TABLE orders ADD COLUMN expected_delivery_date DATE DEFAULT NULL;
```

(If this is a fresh install, skip this — `database/schema.sql` already includes it.)

## Cash on Delivery (COD) payment option

If you already imported the database before, run this once in phpMyAdmin → SQL tab:

```sql
ALTER TABLE orders ADD COLUMN payment_method VARCHAR(20) DEFAULT 'online';
```

(If this is a fresh install, skip this — `database/schema.sql` already includes it.)

## Features included

**Admin panel:** login + forgot password, add product (name, category, MRP, discount → auto selling price, image, Instagram reel link), view/edit/delete products, view all orders with customer name/phone/address, update order status, sales report (daily/monthly/yearly).

**Customer panel:** signup/login + forgot password, category-wise product browsing, product images + Instagram video link, add to cart, checkout with address, Razorpay payment, auto invoice generation, past order history.

## Note on Razorpay

Payment order creation happens server-side (`customer/create_order.php`) using your secret key — this is required for real payments to work securely. Never share your `RAZORPAY_KEY_SECRET` publicly.
