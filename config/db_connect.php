<?php
// ===== DATABASE CONNECTION SETTINGS =====
// Get these 4 values from cPanel -> MySQL Databases
// LOCAL XAMPP: use 127.0.0.1 + your custom port (eg: 3307) if MySQL isn't on default 3306
// LIVE HOSTING (cPanel): usually 'localhost' + port 3306 works fine — change back if needed
define('DB_HOST', '127.0.0.1');                 // use 127.0.0.1 (not "localhost") when a custom port is set, especially for local XAMPP
define('DB_PORT', '3307');                      // set to your XAMPP MySQL port — change if it's different, or 3306 for live cPanel hosting
define('DB_NAME', 'mythilimagicmakes_db');      // create this database name in phpMyAdmin first
define('DB_USER', 'root');                       // XAMPP default is 'root' — change for live hosting
define('DB_PASS', '');                           // XAMPP default is empty — change for live hosting

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Please try again later.");
}

// ===== RAZORPAY KEYS =====
// Get these from https://dashboard.razorpay.com -> Settings -> API Keys
define('RAZORPAY_KEY_ID', 'rzp_test_xxxxxxxxxxxx');
define('RAZORPAY_KEY_SECRET', 'your_razorpay_key_secret');

// ===== SMTP SETTINGS (for OTP emails) =====
// Gmail example: host=smtp.gmail.com, port=587, username=your gmail address,
// password= a 16-char "App Password" (Google Account -> Security -> App Passwords),
// NOT your normal Gmail login password.
// Other providers (Hostinger/cPanel email, Brevo, etc.) work the same way — just
// change host/port/username/password to what your email provider gives you.
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);                          // 587 = STARTTLS (most common)
define('SMTP_USERNAME', 'youremail@gmail.com');    // the email that sends the OTP
define('SMTP_PASSWORD', 'your_app_password_here');
define('SMTP_FROM_EMAIL', 'youremail@gmail.com');
define('SMTP_FROM_NAME', 'Mythili Magic Makes');

// Start session on every page that includes this file
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
