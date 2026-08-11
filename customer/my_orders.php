<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_customer_login();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['customer_id']]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>My Orders - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/customer_header.php'; ?>

<div class="container" style="max-width:720px;">
    <h1 style="margin-top:24px; color:var(--plum);">My orders</h1>

    <?php if (empty($orders)): ?>
    <p style="color:var(--muted); padding:30px 0;">You haven't placed any orders yet. <a href="shop.php" style="color:var(--plum); font-weight:600;">Go shopping</a></p>
    <?php else: ?>
    <?php
    $statusLabels = ['placed' => 'Placed', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered'];
    ?>
    <?php foreach ($orders as $o): ?>
    <div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:18px 20px; margin-bottom:14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <strong>Order #<?= $o['id'] ?></strong>
            <div style="font-size:13px; color:var(--muted); margin-top:4px;"><?= date('d M Y', strtotime($o['created_at'])) ?></div>
            <?php if (!empty($o['expected_delivery_date']) && $o['order_status'] !== 'delivered'): ?>
            <div style="font-size:13px; color:var(--plum); margin-top:2px;">Expected by <?= date('d M Y', strtotime($o['expected_delivery_date'])) ?></div>
            <?php endif; ?>
        </div>
        <span class="badge badge-<?= $o['order_status'] ?>"><?= $statusLabels[$o['order_status']] ?? ucfirst($o['order_status']) ?></span>
        <div style="font-weight:700; color:var(--plum);"><?= format_price($o['total_amount']) ?></div>
        <a href="invoice.php?order_id=<?= $o['id'] ?>" class="btn btn-outline btn-sm">View invoice</a>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
