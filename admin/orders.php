<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'orders';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId = (int) $_POST['order_id'];
    $newStatus = clean($_POST['order_status']);
    $expectedDate = !empty($_POST['expected_delivery_date']) ? $_POST['expected_delivery_date'] : null;
    $stmt = $pdo->prepare("UPDATE orders SET order_status = ?, expected_delivery_date = ? WHERE id = ?");
    $stmt->execute([$newStatus, $expectedDate, $orderId]);
    redirect('orders.php');
}

$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();

function getOrderItems($pdo, $orderId) {
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Orders - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<h1>Orders</h1>

<?php foreach ($orders as $o): $items = getOrderItems($pdo, $o['id']); ?>
<div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:20px; margin-bottom:16px;">
    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <div>
            <strong>Order #<?= $o['id'] ?></strong> — <?= date('d M Y, h:i A', strtotime($o['created_at'])) ?>
            <div style="font-size:13px; color:var(--muted); margin-top:4px;">
                <?= clean($o['customer_name']) ?> · <?= clean($o['customer_phone']) ?>
            </div>
            <div style="font-size:13px; color:var(--muted); margin-top:2px; white-space:pre-line;">
                Address: <?= nl2br(clean(format_order_address($o))) ?>
            </div>
        </div>
        <div style="text-align:right;">
            <span class="badge badge-<?= $o['payment_status'] === 'paid' ? 'paid' : 'pending' ?>"><?= $o['payment_status'] === 'paid' ? 'Paid online' : ($o['payment_method'] === 'cod' ? 'Cash on delivery' : $o['payment_status']) ?></span>
            <div style="font-size:18px; font-weight:700; color:var(--plum); margin-top:6px;"><?= format_price($o['total_amount']) ?></div>
            <a href="invoice.php?order_id=<?= $o['id'] ?>" target="_blank" class="btn btn-outline btn-sm" style="margin-top:8px; display:inline-block;">Print invoice</a>
        </div>
    </div>

    <table style="margin-bottom:12px;">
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

    <form method="POST" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
        <label style="font-size:13px;">Order status:</label>
        <select name="order_status">
            <?php foreach (['placed' => 'Placed', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered'] as $val => $label): ?>
            <option value="<?= $val ?>" <?= $o['order_status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <label style="font-size:13px;">Expected delivery:</label>
        <input type="date" name="expected_delivery_date" value="<?= $o['expected_delivery_date'] ?? '' ?>">
        <button type="submit" name="update_status" class="btn btn-outline btn-sm">Update</button>
    </form>
</div>
<?php endforeach; ?>

<?php if (empty($orders)): ?>
<p style="color:var(--muted);">No orders yet.</p>
<?php endif; ?>

<?php include '../includes/admin_footer.php'; ?>
