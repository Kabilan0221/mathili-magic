<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

$message = '';
$error = '';
$showResetForm = false;
$verifiedAdminId = null;

// Step 1: verify username + email match, then allow setting new password directly
// (Since this is a small business site without an email-sending server configured,
// verification is done by matching username + registered email.)

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'verify') {
    $username = clean($_POST['username']);
    $email = clean($_POST['email']);

    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? AND email = ?");
    $stmt->execute([$username, $email]);
    $admin = $stmt->fetch();

    if ($admin) {
        $showResetForm = true;
        $verifiedAdminId = $admin['id'];
    } else {
        $error = 'Username and email do not match.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'reset') {
    $adminId = (int) $_POST['admin_id'];
    $newPass = $_POST['new_password'];

    if (strlen($newPass) < 6) {
        $error = 'Password must be at least 6 characters.';
        $showResetForm = true;
        $verifiedAdminId = $adminId;
    } else {
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $adminId]);
        $message = 'Password reset successful! Please login now.';
    }
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Forgot Password - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<div class="topbar"><div class="container"><a href="../index.php" class="logo"><img src="../assets/images/logo.png" alt="Mythili Magic Makes"><span class="logo-text"><strong>Mythili Magic Makes</strong><small>Handmade with love</small></span></a></div></div>

<div class="card">
    <h2>Forgot password</h2>
    <p class="sub">Confirm your admin username and registered email</p>

    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

    <?php if (!$showResetForm && !$message): ?>
    <form method="POST">
        <input type="hidden" name="step" value="verify">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required>
        </div>
        <div class="form-group">
            <label>Registered email</label>
            <input type="email" name="email" required>
        </div>
        <button type="submit" class="btn btn-block">Verify</button>
    </form>
    <?php elseif ($showResetForm): ?>
    <form method="POST">
        <input type="hidden" name="step" value="reset">
        <input type="hidden" name="admin_id" value="<?= $verifiedAdminId ?>">
        <div class="form-group">
            <label>New password</label>
            <input type="password" name="new_password" required minlength="6">
        </div>
        <button type="submit" class="btn btn-block">Reset password</button>
    </form>
    <?php endif; ?>

    <div class="link-row"><a href="login.php">Back to login</a></div>
</div>
</body>
</html>
