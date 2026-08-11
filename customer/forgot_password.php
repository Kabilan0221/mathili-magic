<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_once '../includes/mailer.php';

$error = '';
$message = '';

// Decide which step we're on based on session state
$step = 'request';
if (!empty($_SESSION['pwd_reset_customer_id'])) {
    $step = !empty($_SESSION['pwd_reset_otp_verified']) ? 'reset' : 'otp';
}

// ===== STEP 1: Enter email, send OTP =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'request') {
    $email = clean($_POST['email']);

    $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    $customer = $stmt->fetch();

    if ($customer) {
        $sent = create_and_send_otp($pdo, $customer['id'], $customer['email'], $customer['name']);
        if ($sent) {
            $_SESSION['pwd_reset_customer_id'] = $customer['id'];
            $_SESSION['pwd_reset_otp_verified'] = false;
            $message = 'OTP sent to your email. Please check your inbox (and spam folder).';
            $step = 'otp';
        } else {
            $error = 'Could not send the OTP email. Please try again in a little while.';
            $step = 'request';
        }
    } else {
        $error = 'This email is not registered.';
        $step = 'request';
    }
}

// ===== STEP 2: Verify OTP =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'verify_otp') {
    $custId = $_SESSION['pwd_reset_customer_id'] ?? null;
    $otpInput = clean($_POST['otp']);

    if (!$custId) {
        $error = 'Your session has expired. Please enter your email again.';
        $step = 'request';
    } elseif (verify_otp($pdo, $custId, $otpInput)) {
        $_SESSION['pwd_reset_otp_verified'] = true;
        $step = 'reset';
    } else {
        $error = 'Incorrect or expired OTP. Please try again.';
        $step = 'otp';
    }
}

// ===== Resend OTP =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'resend') {
    $custId = $_SESSION['pwd_reset_customer_id'] ?? null;

    if ($custId) {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$custId]);
        $customer = $stmt->fetch();

        if ($customer) {
            create_and_send_otp($pdo, $customer['id'], $customer['email'], $customer['name']);
            $message = 'OTP resent.';
        }
        $step = 'otp';
    } else {
        $error = 'Your session has expired. Please enter your email again.';
        $step = 'request';
    }
}

// ===== STEP 3: Set new password =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'reset') {
    $custId = $_SESSION['pwd_reset_customer_id'] ?? null;
    $verified = $_SESSION['pwd_reset_otp_verified'] ?? false;
    $newPass = $_POST['new_password'];

    if (!$custId || !$verified) {
        $error = 'Your session has expired. Please enter your email again.';
        $step = 'request';
    } elseif (strlen($newPass) < 6) {
        $error = 'Password must be at least 6 characters.';
        $step = 'reset';
    } else {
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE customers SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $custId]);

        unset($_SESSION['pwd_reset_customer_id'], $_SESSION['pwd_reset_otp_verified']);
        $message = 'Password reset successful! Please login now.';
        $step = 'done';
    }
}

// "Start over" link — for when the user wants to restart from email entry
if (($_GET['restart'] ?? '') === '1') {
    unset($_SESSION['pwd_reset_customer_id'], $_SESSION['pwd_reset_otp_verified']);
    $step = 'request';
    $error = '';
    $message = '';
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Forgot Password - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<div class="topbar"><div class="container"><a href="../index.php" class="logo"><img src="../assets/images/logo.png" alt="Mythili Magic Makes"><span class="logo-text"><strong>Mythili Magic Makes</strong><small>Handmade with love</small></span></a></div></div>

<div class="card">
    <h2>Forgot password</h2>

    <?php if ($step === 'request'): ?>
        <p class="sub">Enter your registered email, we'll send an OTP</p>
    <?php elseif ($step === 'otp'): ?>
        <p class="sub">Enter the 6-digit OTP sent to your email</p>
    <?php elseif ($step === 'reset'): ?>
        <p class="sub">OTP verified — set your new password</p>
    <?php endif; ?>

    <?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

    <?php if ($step === 'request'): ?>
    <form method="POST">
        <input type="hidden" name="step" value="request">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required autofocus>
        </div>
        <button type="submit" class="btn btn-block">Send OTP</button>
    </form>

    <?php elseif ($step === 'otp'): ?>
    <form method="POST">
        <input type="hidden" name="step" value="verify_otp">
        <div class="form-group">
            <label>OTP</label>
            <input type="text" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="6-digit OTP">
        </div>
        <button type="submit" class="btn btn-block">Verify OTP</button>
    </form>
    <form method="POST" style="margin-top:10px;">
        <input type="hidden" name="step" value="resend">
        <button type="submit" class="btn btn-block" style="background:transparent;color:var(--plum);border:1px solid var(--plum);">Resend OTP</button>
    </form>

    <?php elseif ($step === 'reset'): ?>
    <form method="POST">
        <input type="hidden" name="step" value="reset">
        <div class="form-group">
            <label>New password</label>
            <input type="password" name="new_password" required minlength="6" autofocus>
        </div>
        <button type="submit" class="btn btn-block">Reset password</button>
    </form>
    <?php endif; ?>

    <?php if (in_array($step, ['otp', 'reset'], true)): ?>
    <div class="link-row"><a href="forgot_password.php?restart=1">Want to use a different email? Click here</a></div>
    <?php endif; ?>

    <div class="link-row"><a href="login.php">Back to login</a></div>
</div>
<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
