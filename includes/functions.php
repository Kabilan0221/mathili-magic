<?php
// Cache-busting version for style.css — changes automatically whenever the
// file is edited, so browsers always fetch the latest CSS instead of an
// old cached copy after you upload an update.
define('ASSET_VERSION', @filemtime(__DIR__ . '/../assets/css/style.css') ?: time());

function clean($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function require_admin_login() {
    if (!isset($_SESSION['admin_id'])) {
        redirect('login.php');
    }
}

function require_customer_login() {
    if (!isset($_SESSION['customer_id'])) {
        redirect('login.php');
    }
}

function calculate_selling_price($mrp, $discount_percent) {
    $price = $mrp - ($mrp * $discount_percent / 100);
    return round($price, 2);
}

function upload_product_image($file) {
    if (!isset($file) || $file['error'] !== 0) {
        return null;
    }
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return null;
    }
    $newName = 'prod_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $destFolder = __DIR__ . '/../assets/uploads/';
    $destPath = $destFolder . $newName;
    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        return 'assets/uploads/' . $newName;
    }
    return null;
}

function format_price($amount) {
    return '₹' . number_format($amount, 2);
}

function generate_invoice_number($order_id) {
    return 'MM-INV-' . str_pad($order_id, 5, '0', STR_PAD_LEFT);
}

/**
 * Builds a clean, printable multi-line address from an order row's
 * structured address columns (door_no, address_line1, address_line2,
 * taluk, district, state, country, pincode).
 */
function format_order_address($order) {
    $lines = array_filter([
        'Door No ' . $order['door_no'] . ', ' . $order['address_line1'],
        $order['address_line2'] ?? '',
        'Taluk: ' . $order['taluk'],
        $order['district'] . ', ' . $order['state'],
        $order['country'] . ' - ' . $order['pincode'],
    ], fn($line) => trim($line, " ,-") !== '');

    return implode("\n", $lines);
}

/**
 * Reads a value from site_settings, with a fallback if the key
 * doesn't exist yet (e.g. before the migration has been run).
 */
function get_setting($pdo, $key, $default = '') {
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value !== false ? $value : $default;
}

/**
 * Inserts or updates a site_settings row.
 */
function set_setting($pdo, $key, $value) {
    $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([$key, $value]);
}

// ===== OTP HELPERS (email-based) =====

function generate_otp() {
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/**
 * Munnadi irundha unused OTP-a invalidate pannitu, pudhusa OTP generate panni,
 * DB-la save panni, email-ku anupidum.
 * @return bool - email anupinadhu success-ah nu
 */
function create_and_send_otp($pdo, $customer_id, $email, $name, $purpose = 'password_reset') {
    $stmt = $pdo->prepare("UPDATE otp_verifications SET is_used = 1 WHERE customer_id = ? AND purpose = ? AND is_used = 0");
    $stmt->execute([$customer_id, $purpose]);

    $otp = generate_otp();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    $stmt = $pdo->prepare("INSERT INTO otp_verifications (customer_id, otp_code, purpose, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$customer_id, $otp, $purpose, $expiresAt]);

    return send_otp_email($email, $name, $otp);
}

/**
 * User type pannitha OTP correct-ah, expire aagalaya nu check pannum.
 * Match aana andha OTP-a used-ah mark pannidum (reuse pannaama irukka).
 */
function verify_otp($pdo, $customer_id, $input_otp, $purpose = 'password_reset') {
    $stmt = $pdo->prepare("SELECT * FROM otp_verifications WHERE customer_id = ? AND purpose = ? AND is_used = 0 AND expires_at >= NOW() ORDER BY id DESC LIMIT 1");
    $stmt->execute([$customer_id, $purpose]);
    $row = $stmt->fetch();

    if ($row && hash_equals($row['otp_code'], $input_otp)) {
        $upd = $pdo->prepare("UPDATE otp_verifications SET is_used = 1 WHERE id = ?");
        $upd->execute([$row['id']]);
        return true;
    }
    return false;
}
