<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

$productId = (int) ($_GET['product_id'] ?? 0);
$redirectTo = $_GET['redirect'] ?? 'shop.php';

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['redirect_after_login'] = $redirectTo;
    redirect('login.php');
}

$stmt = $pdo->prepare("SELECT id FROM wishlist WHERE customer_id = ? AND product_id = ?");
$stmt->execute([$_SESSION['customer_id'], $productId]);
$existing = $stmt->fetch();

if ($existing) {
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE id = ?");
    $stmt->execute([$existing['id']]);
} else {
    $stmt = $pdo->prepare("INSERT IGNORE INTO wishlist (customer_id, product_id) VALUES (?, ?)");
    $stmt->execute([$_SESSION['customer_id'], $productId]);
}

redirect($redirectTo);
