<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'dashboard';

$totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$totalSales = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'placed'")->fetchColumn();

$recentOrders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Dashboard - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<h1>Dashboard</h1>

<div class="stat-grid">
    <div class="stat-card"><div class="label">Total products</div><div class="value"><?= $totalProducts ?></div></div>
    <div class="stat-card"><div class="label">Paid orders</div><div class="value"><?= $totalOrders ?></div></div>
    <div class="stat-card"><div class="label">Total sales</div><div class="value"><?= format_price($totalSales) ?></div></div>
    <div class="stat-card"><div class="label">Pending orders</div><div class="value"><?= $pendingOrders ?></div></div>
</div>

<h2 style="font-size:16px; color:var(--plum); margin-bottom:12px;">Recent orders</h2>
<table>
    <tr><th>Order ID</th><th>Customer</th><th>Phone</th><th>Amount</th><th>Payment</th><th>Status</th><th>Date</th></tr>
    <?php foreach ($recentOrders as $o): ?>
    <tr>
        <td>#<?= $o['id'] ?></td>
        <td><?= clean($o['customer_name']) ?></td>
        <td><?= clean($o['customer_phone']) ?></td>
        <td><?= format_price($o['total_amount']) ?></td>
        <td><span class="badge badge-<?= $o['payment_status'] === 'paid' ? 'paid' : 'pending' ?>"><?= $o['payment_status'] ?></span></td>
        <td><span class="badge badge-<?= $o['order_status'] ?>"><?= $o['order_status'] ?></span></td>
        <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($recentOrders)): ?>
    <tr><td colspan="7" style="text-align:center; color:var(--muted);">Innum orders illa</td></tr>
    <?php endif; ?>
</table>

<?php include '../includes/admin_footer.php'; ?>
