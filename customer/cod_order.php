<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (
    !isset($_SESSION['customer_id']) ||
    empty($_SESSION['cart']) ||
    !isset($_SESSION['checkout_address']) ||
    ($_SESSION['checkout_payment_method'] ?? '') !== 'cod'
) {
    redirect('cart.php');
}

// Recalculate total server-side (never trust client amount)
$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($ids);
$productsById = [];
foreach ($stmt->fetchAll() as $p) {
    $productsById[$p['id']] = $p;
}
$total = 0;
foreach ($_SESSION['cart'] as $pid => $qty) {
    if (isset($productsById[$pid])) {
        $total += $productsById[$pid]['selling_price'] * $qty;
    }
}

if ($total <= 0) {
    redirect('cart.php');
}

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
    'pending',
    'cod',
    null,
    null,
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
unset($_SESSION['cart'], $_SESSION['checkout_address'], $_SESSION['checkout_name'], $_SESSION['checkout_phone'], $_SESSION['checkout_payment_method']);

redirect('invoice.php?order_id=' . $orderId);
