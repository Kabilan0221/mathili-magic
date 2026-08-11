<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'sales_report';
$view = $_GET['view'] ?? 'daily';

if ($view === 'monthly') {
    $sql = "SELECT DATE_FORMAT(created_at, '%b %Y') AS period, COUNT(*) AS orders_count, SUM(total_amount) AS total
            FROM orders WHERE payment_status = 'paid'
            GROUP BY DATE_FORMAT(created_at, '%Y-%m')
            ORDER BY MIN(created_at) DESC LIMIT 12";
} elseif ($view === 'yearly') {
    $sql = "SELECT YEAR(created_at) AS period, COUNT(*) AS orders_count, SUM(total_amount) AS total
            FROM orders WHERE payment_status = 'paid'
            GROUP BY YEAR(created_at)
            ORDER BY period DESC";
} else {
    $sql = "SELECT DATE_FORMAT(created_at, '%d %b %Y') AS period, COUNT(*) AS orders_count, SUM(total_amount) AS total
            FROM orders WHERE payment_status = 'paid'
            GROUP BY DATE(created_at)
            ORDER BY DATE(created_at) DESC LIMIT 30";
}

$rows = $pdo->query($sql)->fetchAll();
$grandTotal = array_sum(array_column($rows, 'total'));
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Sales Report - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<h1>Sales report</h1>

<div class="category-tabs">
    <a href="?view=daily" class="<?= $view === 'daily' ? 'active' : '' ?>">Daily</a>
    <a href="?view=monthly" class="<?= $view === 'monthly' ? 'active' : '' ?>">Monthly</a>
    <a href="?view=yearly" class="<?= $view === 'yearly' ? 'active' : '' ?>">Yearly</a>
</div>

<div class="stat-card" style="max-width:260px; margin-bottom:20px;">
    <div class="label">Total (shown period)</div>
    <div class="value"><?= format_price($grandTotal) ?></div>
</div>

<table>
    <tr><th><?= ucfirst($view) === 'Yearly' ? 'Year' : 'Period' ?></th><th>Orders</th><th>Sales amount</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td><?= $r['period'] ?></td>
        <td><?= $r['orders_count'] ?></td>
        <td><?= format_price($r['total']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($rows)): ?>
    <tr><td colspan="3" style="text-align:center; color:var(--muted);">Innum paid orders illa</td></tr>
    <?php endif; ?>
</table>

<?php include '../includes/admin_footer.php'; ?>
