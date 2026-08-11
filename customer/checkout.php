<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['customer_id'])) {
    $_SESSION['redirect_after_login'] = 'checkout.php';
    redirect('login.php');
}

if (empty($_SESSION['cart'])) {
    redirect('cart.php');
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$_SESSION['customer_id']]);
$customer = $stmt->fetch();

// Calculate total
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['checkout_address'] = [
        'door_no' => clean($_POST['door_no']),
        'address_line1' => clean($_POST['address_line1']),
        'address_line2' => clean($_POST['address_line2']),
        'taluk' => clean($_POST['taluk']),
        'district' => clean($_POST['district']),
        'state' => clean($_POST['state']),
        'country' => clean($_POST['country']),
        'pincode' => clean($_POST['pincode']),
    ];
    $_SESSION['checkout_name'] = clean($_POST['name']);
    $_SESSION['checkout_phone'] = clean($_POST['phone']);
    $paymentMethod = ($_POST['payment_method'] ?? 'online') === 'cod' ? 'cod' : 'online';
    $_SESSION['checkout_payment_method'] = $paymentMethod;
    redirect($paymentMethod === 'cod' ? 'cod_order.php' : 'payment.php');
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Checkout - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/customer_header.php'; ?>

<div class="card">
    <h2>Delivery address</h2>
    <p class="sub">Order total: <strong><?= format_price($total) ?></strong></p>

    <form method="POST">
        <div class="form-group">
            <label>Full name</label>
            <input type="text" name="name" value="<?= clean($customer['name']) ?>" required>
        </div>
        <div class="form-group">
            <label>Phone number</label>
            <input type="tel" name="phone" value="<?= clean($customer['phone']) ?>" required>
        </div>
        <div class="form-group">
            <label>Door number</label>
            <input type="text" name="door_no" required placeholder="e.g. 12A">
        </div>
        <div class="form-group">
            <label>Address line 1</label>
            <input type="text" name="address_line1" required placeholder="House / building / apartment name">
        </div>
        <div class="form-group">
            <label>Address line 2 (optional)</label>
            <input type="text" name="address_line2" placeholder="Landmark, area">
        </div>
        <div class="form-group">
            <label>Taluk</label>
            <input type="text" name="taluk" required placeholder="e.g. Chengalpattu">
        </div>
        <div class="form-group">
            <label>District</label>
            <input type="text" name="district" required placeholder="e.g. Chennai">
        </div>
        <div class="form-group">
            <label>State</label>
            <input type="text" name="state" required placeholder="e.g. Tamil Nadu">
        </div>
        <div class="form-group">
            <label>Country</label>
            <input type="text" name="country" required value="India">
        </div>
        <div class="form-group">
            <label>Pincode</label>
            <input type="text" name="pincode" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6-digit pincode">
        </div>
        <div class="form-group">
            <label>Payment method</label>
            <div class="payment-options">
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="online" checked>
                    <span>Pay online (Razorpay — Card / UPI / Netbanking)</span>
                </label>
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="cod">
                    <span>Cash on Delivery</span>
                </label>
            </div>
        </div>
        <button type="submit" class="btn btn-gold btn-block">Place order</button>
    </form>
</div>
<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
