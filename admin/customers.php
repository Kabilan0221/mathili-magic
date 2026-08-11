<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'customers';

$searchTerm = trim($_GET['q'] ?? '');
$viewId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

function getOrderItems($pdo, $orderId) {
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

// ===== SINGLE CUSTOMER VIEW (orders history) =====
$customer = null;
$customerOrders = [];
if ($viewId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$viewId]);
    $customer = $stmt->fetch();

    if ($customer) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC");
        $stmt->execute([$viewId]);
        $customerOrders = $stmt->fetchAll();
    }
}

// ===== CUSTOMER LIST (with search) =====
$customers = [];
if (!$customer) {
    $sql = "SELECT c.*,
                   COUNT(o.id) AS order_count,
                   COALESCE(SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END), 0) AS total_spent,
                   MAX(o.created_at) AS last_order_at
            FROM customers c
            LEFT JOIN orders o ON o.customer_id = c.id";
    $params = [];

    if ($searchTerm !== '') {
        $sql .= " WHERE c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?";
        $like = '%' . $searchTerm . '%';
        $params = [$like, $like, $like];
    }

    $sql .= " GROUP BY c.id ORDER BY c.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customers = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Customers - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<?php if ($customer): ?>
<!-- ===== CUSTOMER DETAIL VIEW ===== -->
<div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:20px;">
    <h1 style="margin-bottom:0;">Customer details</h1>
    <a href="customers.php<?= $searchTerm !== '' ? '?q=' . urlencode($searchTerm) : '' ?>" class="btn btn-outline btn-sm">&larr; Back to customers</a>
</div>

<div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px 24px; margin-bottom:24px;">
    <div style="font-size:18px; font-weight:700; color:var(--plum);"><?= clean($customer['name']) ?></div>
    <div style="font-size:13px; color:var(--muted); margin-top:6px; display:flex; gap:20px; flex-wrap:wrap;">
        <span>📧 <?= clean($customer['email']) ?></span>
        <span>📞 <?= clean($customer['phone']) ?></span>
        <span>🗓️ Joined: <?= date('d M Y', strtotime($customer['created_at'])) ?></span>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><div class="label">Total orders</div><div class="value"><?= count($customerOrders) ?></div></div>
    <div class="stat-card"><div class="label">Total spent (paid)</div><div class="value"><?= format_price(array_sum(array_map(fn($o) => $o['payment_status'] === 'paid' ? $o['total_amount'] : 0, $customerOrders))) ?></div></div>
</div>

<h2 style="font-size:16px; color:var(--plum); margin-bottom:12px;">Order history</h2>

<?php foreach ($customerOrders as $o): $items = getOrderItems($pdo, $o['id']); ?>
<div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:20px; margin-bottom:16px;">
    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <div>
            <strong>Order #<?= $o['id'] ?></strong> — <?= date('d M Y, h:i A', strtotime($o['created_at'])) ?>
            <div style="font-size:13px; color:var(--muted); margin-top:2px; white-space:pre-line;">
                Address: <?= nl2br(clean(format_order_address($o))) ?>
            </div>
        </div>
        <div style="text-align:right;">
            <span class="badge badge-<?= $o['payment_status'] === 'paid' ? 'paid' : 'pending' ?>"><?= $o['payment_status'] ?></span>
            <span class="badge badge-<?= $o['order_status'] ?>"><?= $o['order_status'] ?></span>
            <div style="font-size:18px; font-weight:700; color:var(--plum); margin-top:6px;"><?= format_price($o['total_amount']) ?></div>
            <a href="invoice.php?order_id=<?= $o['id'] ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-top:8px; display:inline-block;">Print invoice</a>
        </div>
    </div>
    <table>
        <tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr>
        <?php foreach ($items as $it): ?>
        <tr>
            <td><?= clean($it['product_name']) ?></td>
            <td><?= format_price($it['price']) ?></td>
            <td><?= $it['quantity'] ?></td>
            <td><?= format_price($it['price'] * $it['quantity']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endforeach; ?>

<?php if (empty($customerOrders)): ?>
<p style="color:var(--muted);">Indha customer innum order pannala.</p>
<?php endif; ?>

<?php else: ?>
<!-- ===== CUSTOMER LIST VIEW ===== -->
<h1>Customers</h1>

<form method="GET" class="search-bar" id="search" style="margin-bottom:22px;">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input type="text" name="q" value="<?= clean($searchTerm) ?>" placeholder="Search by name, email or phone number...">
    <?php if ($searchTerm !== ''): ?><a href="customers.php" class="clear-search">✕</a><?php endif; ?>
</form>

<table>
    <tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total spent</th><th>Joined</th><th></th></tr>
    <?php foreach ($customers as $c): ?>
    <tr>
        <td><a href="customers.php?id=<?= $c['id'] ?>" style="color:var(--plum); font-weight:600;"><?= clean($c['name']) ?></a></td>
        <td><?= clean($c['email']) ?></td>
        <td><a href="customers.php?id=<?= $c['id'] ?>" style="color:var(--ink);"><?= clean($c['phone']) ?></a></td>
        <td><?= $c['order_count'] ?></td>
        <td><?= format_price($c['total_spent']) ?></td>
        <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
        <td><a href="customers.php?id=<?= $c['id'] ?>" class="btn btn-outline btn-sm">View orders</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($customers)): ?>
    <tr><td colspan="7" style="text-align:center; color:var(--muted);">Customers illa kidaikala.</td></tr>
    <?php endif; ?>
</table>
<?php endif; ?>

<?php include '../includes/admin_footer.php'; ?>
