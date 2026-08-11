<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

if (!isset($_SESSION['customer_id']) || empty($_SESSION['cart']) || !isset($_SESSION['checkout_address'])) {
    echo json_encode(['error' => 'Session expired. Please try again.']);
    exit;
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
    echo json_encode(['error' => 'Cart is empty.']);
    exit;
}

$amountPaise = (int) round($total * 100); // Razorpay expects amount in paise
$receiptId = 'MM-' . time();

$curl = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => $receiptId,
    ]),
]);
$response = curl_exec($curl);
$curlError = curl_error($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

$data = json_decode($response, true);

if ($curlError) {
    // Network level issue — server has no internet access, or a firewall is blocking it
    echo json_encode(['error' => 'Could not connect to Razorpay from the server: ' . $curlError]);
    exit;
}

if ($httpCode !== 200 || !isset($data['id'])) {
    // Show Razorpay's actual error message (e.g. if the keys are still placeholders,
    // this will clearly say "Authentication failed")
    $reason = $data['error']['description'] ?? "HTTP $httpCode";
    echo json_encode(['error' => "Could not create Razorpay order: $reason. Please check RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET in config/db_connect.php."]);
    exit;
}

$_SESSION['razorpay_order_id'] = $data['id'];
$_SESSION['checkout_total'] = $total;

echo json_encode([
    'order_id' => $data['id'],
    'amount' => $amountPaise,
    'key' => RAZORPAY_KEY_ID,
    'customer_name' => $_SESSION['checkout_name'],
    'customer_phone' => $_SESSION['checkout_phone'],
]);
