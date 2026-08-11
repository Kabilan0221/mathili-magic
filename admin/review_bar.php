<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'review_bar';

$fields = [
    'review_avg_rating' => 'Average rating',
    'review_happy_customers' => 'Happy customers',
    'review_orders_delivered' => 'Orders delivered',
    'review_handmade_percent' => 'Handmade with love',
];

$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $key => $label) {
        $value = clean($_POST[$key] ?? '');
        if ($value !== '') {
            set_setting($pdo, $key, $value);
        }
    }
    $success = true;
}

$values = [];
foreach ($fields as $key => $label) {
    $values[$key] = get_setting($pdo, $key, '');
}
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Review bar - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<h1>Review bar</h1>
<p style="color:var(--muted); margin-top:-14px; margin-bottom:22px; font-size:14px;">
    These 4 numbers show as stat cards on the shop page, above the products.
</p>

<?php if ($success): ?>
<div class="alert alert-success">Review bar updated.</div>
<?php endif; ?>

<div class="card" style="max-width:520px;">
    <form method="POST">
        <?php foreach ($fields as $key => $label): ?>
        <div class="form-group">
            <label><?= $label ?></label>
            <input type="text" name="<?= $key ?>" value="<?= clean($values[$key]) ?>" required maxlength="100">
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-gold btn-block">Save</button>
    </form>
</div>

<div class="card" style="max-width:520px; margin-top:20px;">
    <h2 style="font-size:15px;">Preview</h2>
    <div class="stat-grid">
        <?php foreach ($fields as $key => $label): ?>
        <div class="stat-card">
            <div class="label"><?= strtoupper($label) ?></div>
            <div class="value"><?= clean($values[$key]) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include '../includes/admin_footer.php'; ?>
