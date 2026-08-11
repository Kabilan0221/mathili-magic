<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_customer_login();

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$_SESSION['customer_id']]);
$customer = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean($_POST['name']);
    $phone = clean($_POST['phone']);

    if ($name === '' || $phone === '') {
        $error = 'Name and phone are required.';
    } else {
        $stmt = $pdo->prepare("UPDATE customers SET name = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $_SESSION['customer_id']]);
        $_SESSION['customer_name'] = $name;
        $customer['name'] = $name;
        $customer['phone'] = $phone;
        $success = 'Profile updated.';
    }
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>My Profile - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/customer_header.php'; ?>

<div class="container" style="max-width:520px;">
    <h1 style="margin-top:24px; color:var(--plum);">My profile</h1>

    <div class="card" style="margin-top:16px;">
        <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Full name</label>
                <input type="text" name="name" value="<?= clean($customer['name']) ?>" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" value="<?= clean($customer['email']) ?>" disabled>
            </div>
            <div class="form-group">
                <label>Phone number</label>
                <input type="tel" name="phone" value="<?= clean($customer['phone']) ?>" required>
            </div>
            <button type="submit" class="btn btn-gold btn-block">Save changes</button>
        </form>
        <div class="link-row">Want to change your password? <a href="forgot_password.php">Click here</a></div>
    </div>
</div>
<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
