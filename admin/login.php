<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (isset($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['username'];
        redirect('dashboard.php');
    } else {
        $error = 'Incorrect username or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Admin Login - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<div class="topbar"><div class="container"><a href="../index.php" class="logo"><img src="../assets/images/logo.png" alt="Mythili Magic Makes"><span class="logo-text"><strong>Mythili Magic Makes</strong><small>Handmade with love</small></span></a></div></div>

<div class="card">
    <h2>Admin login</h2>
    <p class="sub">Manage products, orders and sales</p>

    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required autofocus>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-block">Login</button>
    </form>
    <div class="link-row"><a href="forgot_password.php">Forgot password?</a></div>
</div>
</body>
</html>
