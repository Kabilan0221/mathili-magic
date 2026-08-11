<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['redirect_after_login'] = 'cart.php';
    redirect('login.php');
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_qty'])) {
        foreach ($_POST['qty'] as $productId => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) {
                unset($_SESSION['cart'][$productId]);
            } else {
                $_SESSION['cart'][$productId] = $qty;
            }
        }
    }
    if (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int) $_POST['remove']]);
    }
    redirect('cart.php');
}

$cartItems = [];
$total = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $productsById = [];
    foreach ($stmt->fetchAll() as $p) {
        $productsById[$p['id']] = $p;
    }
    foreach ($_SESSION['cart'] as $pid => $qty) {
        if (isset($productsById[$pid])) {
            $p = $productsById[$pid];
            $subtotal = $p['selling_price'] * $qty;
            $total += $subtotal;
            $cartItems[] = ['product' => $p, 'qty' => $qty, 'subtotal' => $subtotal];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Cart - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/customer_header.php'; ?>

<div class="container" style="max-width:720px;">
    <h1 style="margin-top:24px; color:var(--plum);">Your cart</h1>

    <?php if (empty($cartItems)): ?>
    <p style="color:var(--muted); padding:30px 0;">Your cart is empty. <a href="shop.php" style="color:var(--plum); font-weight:600;">Go shopping</a></p>
    <?php else: ?>
    <form method="POST">
        <?php foreach ($cartItems as $item): $p = $item['product']; ?>
        <div class="cart-row">
            <?php if ($p['image']): ?>
            <img src="../<?= clean($p['image']) ?>">
            <?php else: ?>
            <div style="width:64px; height:64px; background:var(--blush); border-radius:8px;"></div>
            <?php endif; ?>
            <div class="info">
                <div style="font-weight:600;"><?= clean($p['name']) ?></div>
                <div style="font-size:13px; color:var(--muted);"><?= format_price($p['selling_price']) ?> each</div>
            </div>
            <input type="number" name="qty[<?= $p['id'] ?>]" value="<?= $item['qty'] ?>" min="0" style="width:60px; padding:6px; border:1px solid var(--border); border-radius:6px;">
            <div style="width:90px; text-align:right; font-weight:600;"><?= format_price($item['subtotal']) ?></div>
            <button type="submit" name="remove" value="<?= $p['id'] ?>" class="btn btn-outline btn-sm">Remove</button>
        </div>
        <?php endforeach; ?>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px;">
            <button type="submit" name="update_qty" class="btn btn-outline">Update cart</button>
            <div style="font-size:18px; font-weight:700; color:var(--plum);">Total: <?= format_price($total) ?></div>
        </div>
    </form>

    <a href="checkout.php" class="btn btn-gold btn-block" style="margin-top:20px; text-align:center;">Proceed to checkout</a>
    <?php endif; ?>
</div>
<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
