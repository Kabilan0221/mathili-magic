<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (isset($_SESSION['customer_id'])) {
    redirect('shop.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    $customer = $stmt->fetch();

    if ($customer && password_verify($password, $customer['password'])) {
        $_SESSION['customer_id'] = $customer['id'];
        $_SESSION['customer_name'] = $customer['name'];
        $redirectTo = $_SESSION['redirect_after_login'] ?? 'shop.php';
        unset($_SESSION['redirect_after_login']);
        redirect($redirectTo);
    } else {
        $error = 'Incorrect email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Login - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<div class="topbar"><div class="container"><a href="../index.php" class="logo"><img src="../assets/images/logo.png" alt="Mythili Magic Makes"><span class="logo-text"><strong>Mythili Magic Makes</strong><small>Handmade with love</small></span></a></div></div>

<div class="card">
    <h2>Login</h2>
    <p class="sub">Welcome back</p>

    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required autofocus>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-gold btn-block">Login</button>
    </form>
    <div class="link-row"><a href="forgot_password.php">Forgot password?</a></div>
    <div class="link-row">New here? <a href="signup.php">Create account</a></div>
    <div class="link-row"><a href="../admin/login.php" style="color:var(--muted); font-size:13px;">Admin login</a></div>
</div>
<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
