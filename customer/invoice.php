<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_customer_login();

$orderId = (int) ($_GET['order_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND customer_id = ?");
$stmt->execute([$orderId, $_SESSION['customer_id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('my_orders.php');
}

$stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();

$totalMrp = 0;
foreach ($items as $it) {
    $totalMrp += $it['mrp'] * $it['quantity'];
}
$totalDiscount = $totalMrp - $order['total_amount'];
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Invoice #<?= $order['id'] ?> - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<div class="no-print"><?php include '../includes/customer_header.php'; ?></div>

<div class="invoice-box">
    <div class="inv-head">
        <div>
            <div class="brand-font" style="font-size:22px; color:var(--plum); font-weight:700;">Mythili Magic Makes</div>
            <div style="font-size:12px; color:var(--muted); margin-top:4px;">Invoice</div>
        </div>
        <div style="text-align:right; font-size:13px;">
            <div><strong><?= generate_invoice_number($order['id']) ?></strong></div>
            <div style="color:var(--muted);"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
        </div>
    </div>

    <div class="ship-label">
        <div class="ship-from">
            <div class="ship-label-title">From</div>
            <strong>Mythili Magic Makes</strong><br>
            Chennai, Tamil Nadu<br>
            India
        </div>
        <div class="ship-to">
            <div class="ship-label-title">To</div>
            <strong><?= clean($order['customer_name']) ?></strong><br>
            <?= clean($order['customer_phone']) ?><br>
            <?= nl2br(clean(format_order_address($order))) ?>
        </div>
    </div>

    <div style="text-align:right; margin-bottom:20px; font-size:13px;">
        <div style="color:var(--muted); margin-bottom:4px;">Payment</div>
        <?php if ($order['payment_method'] === 'cod'): ?>
        <span class="badge badge-pending">CASH ON DELIVERY</span><br>
        <span style="font-size:11px; color:var(--muted);">Pay on delivery</span>
        <?php else: ?>
        <span class="badge badge-paid">PAID ONLINE</span><br>
        <span style="font-size:11px; color:var(--muted);">Payment ID: <?= clean($order['razorpay_payment_id']) ?></span>
        <?php endif; ?>
    </div>

    <table>
        <tr><th>Item</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr>
        <?php foreach ($items as $it): ?>
        <tr>
            <td><?= clean($it['product_name']) ?></td>
            <td><?= format_price($it['price']) ?></td>
            <td><?= $it['quantity'] ?></td>
            <td><?= format_price($it['price'] * $it['quantity']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="subtotal-row">
            <td colspan="3" style="text-align:right;">Total rate</td>
            <td><?= format_price($totalMrp) ?></td>
        </tr>
        <?php if ($totalDiscount > 0): ?>
        <tr class="subtotal-row discount">
            <td colspan="3" style="text-align:right;">Discount</td>
            <td>&minus; <?= format_price($totalDiscount) ?></td>
        </tr>
        <?php endif; ?>
        <tr class="total-row">
            <td colspan="3" style="text-align:right;">Grand total</td>
            <td><?= format_price($order['total_amount']) ?></td>
        </tr>
    </table>

    <p style="margin-top:24px; font-size:12px; color:var(--muted); text-align:center;">Thank you for shopping with Mythili Magic Makes!</p>

    <button onclick="window.print()" class="btn btn-gold btn-block no-print" style="margin-top:20px;">Download invoice</button>
</div>
</body>
</html>
