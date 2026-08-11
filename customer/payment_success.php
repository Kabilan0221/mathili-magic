<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['customer_id']) || empty($_SESSION['cart'])) {
    redirect('cart.php');
}

$razorpayOrderId = $_POST['razorpay_order_id'] ?? '';
$razorpayPaymentId = $_POST['razorpay_payment_id'] ?? '';
$razorpaySignature = $_POST['razorpay_signature'] ?? '';

if (!$razorpayOrderId || !$razorpayPaymentId || !$razorpaySignature) {
    die('Payment details missing.');
}

// Verify signature: expected = HMAC_SHA256(order_id + "|" + payment_id, key_secret)
$expectedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, RAZORPAY_KEY_SECRET);

if (!hash_equals($expectedSignature, $razorpaySignature)) {
    die('Payment verification failed. Contact support if amount was deducted.');
}

if ($razorpayOrderId !== ($_SESSION['razorpay_order_id'] ?? '')) {
    die('Order mismatch. Please try again.');
}

// Get products and total
$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$productsById = [];
foreach ($stmt->fetchAll() as $p) {
    $productsById[$p['id']] = $p;
}

$total = $_SESSION['checkout_total'];

$pdo->beginTransaction();

$addr = $_SESSION['checkout_address'];

$stmt = $pdo->prepare("INSERT INTO orders (customer_id, customer_name, customer_phone, door_no, address_line1, address_line2, taluk, district, state, country, pincode, total_amount, payment_status, payment_method, razorpay_order_id, razorpay_payment_id, order_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
$stmt->execute([
    $_SESSION['customer_id'],
    $_SESSION['checkout_name'],
    $_SESSION['checkout_phone'],
    $addr['door_no'],
    $addr['address_line1'],
    $addr['address_line2'],
    $addr['taluk'],
    $addr['district'],
    $addr['state'],
    $addr['country'],
    $addr['pincode'],
    $total,
    'paid',
    'online',
    $razorpayOrderId,
    $razorpayPaymentId,
    'placed'
]);
$orderId = $pdo->lastInsertId();

foreach ($_SESSION['cart'] as $pid => $qty) {
    if (isset($productsById[$pid])) {
        $p = $productsById[$pid];
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, mrp, price, quantity) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$orderId, $p['id'], $p['name'], $p['mrp'], $p['selling_price'], $qty]);
    }
}

$pdo->commit();

// Clear cart and checkout session data
unset($_SESSION['cart'], $_SESSION['checkout_address'], $_SESSION['checkout_name'], $_SESSION['checkout_phone'], $_SESSION['razorpay_order_id'], $_SESSION['checkout_total'], $_SESSION['checkout_payment_method']);

redirect('invoice.php?order_id=' . $orderId);
