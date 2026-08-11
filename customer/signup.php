<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (isset($_SESSION['customer_id'])) {
    redirect('shop.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean($_POST['name']);
    $email = clean($_POST['email']);
    $phone = clean($_POST['phone']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        $error = 'This email is already registered. Please login instead.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO customers (name, email, phone, password) VALUES (?,?,?,?)");
        $stmt->execute([$name, $email, $phone, $hash]);

        $_SESSION['customer_id'] = $pdo->lastInsertId();
        $_SESSION['customer_name'] = $name;
        redirect('shop.php');
    }
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Sign Up - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<div class="topbar"><div class="container"><a href="../index.php" class="logo"><img src="../assets/images/logo.png" alt="Mythili Magic Makes"><span class="logo-text"><strong>Mythili Magic Makes</strong><small>Handmade with love</small></span></a></div></div>

<div class="card">
    <h2>Create account</h2>
    <p class="sub">Shop the latest collection</p>

    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Full name</label>
            <input type="text" name="name" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Phone number</label>
            <input type="tel" name="phone" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required minlength="6">
        </div>
        <button type="submit" class="btn btn-gold btn-block">Sign up</button>
    </form>
    <div class="link-row">Already have an account? <a href="login.php">Login</a></div>
</div>
<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
