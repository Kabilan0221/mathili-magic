<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'add_product';
$message = '';
$error = '';

// Add new category inline
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_category'])) {
    $newCat = clean($_POST['new_category']);
    if ($newCat !== '') {
        $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name) VALUES (?)");
        $stmt->execute([$newCat]);
        $message = "Category '$newCat' added.";
    }
}

// Add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = clean($_POST['name']);
    $categoryId = (int) $_POST['category_id'];
    $mrp = (float) $_POST['mrp'];
    $discount = (float) $_POST['discount'];
    $instaLink = clean($_POST['insta_link']);
    $youtubeLink = clean($_POST['youtube_link']);
    $description = clean($_POST['description']);
    $stock = (int) $_POST['stock'];

    $sellingPrice = calculate_selling_price($mrp, $discount);
    $imagePath = upload_product_image($_FILES['image'] ?? null);

    if ($name === '' || $mrp <= 0) {
        $error = 'Please provide a product name and a valid MRP.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO products (name, category_id, mrp, discount_percent, selling_price, image, insta_link, youtube_link, description, stock) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$name, $categoryId, $mrp, $discount, $sellingPrice, $imagePath, $instaLink, $youtubeLink, $description, $stock]);
        $message = "'$name' product added! Selling price: " . format_price($sellingPrice);
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Add Product - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<h1>Add product</h1>

<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
<?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

<div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:26px; max-width:600px;">
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Product name</label>
            <input type="text" name="name" required>
        </div>

        <div class="form-group">
            <label>Category</label>
            <select name="category_id" required>
                <option value="">-- Select category --</option>
                <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>"><?= clean($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="display:flex; gap:10px; align-items:flex-end;">
            <div style="flex:1;">
                <label>MRP (₹)</label>
                <input type="number" step="0.01" name="mrp" id="mrp" required>
            </div>
            <div style="flex:1;">
                <label>Discount (%)</label>
                <input type="number" step="0.01" name="discount" id="discount" value="0">
            </div>
        </div>
        <div class="form-group">
            <label>Selling price (auto calculated)</label>
            <input type="text" id="selling_price_display" readonly style="background:var(--blush); font-weight:600;">
        </div>

        <div class="form-group">
            <label>Stock quantity</label>
            <input type="number" name="stock" value="100">
        </div>

        <div class="form-group">
            <label>Product image</label>
            <input type="file" name="image" accept="image/*">
        </div>

        <div class="form-group">
            <label>Instagram video/reel link (optional)</label>
            <input type="url" name="insta_link" placeholder="https://www.instagram.com/reel/...">
        </div>

        <div class="form-group">
            <label>YouTube video link (optional)</label>
            <input type="url" name="youtube_link" placeholder="https://www.youtube.com/watch?v=...">
        </div>

        <div class="form-group">
            <label>Description (optional)</label>
            <textarea name="description" rows="3"></textarea>
        </div>

        <button type="submit" name="add_product" class="btn btn-gold btn-block">Add product</button>
    </form>
</div>

<div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:22px; max-width:600px; margin-top:20px;">
    <h3 style="font-size:14px; margin-bottom:10px; color:var(--plum);">Add new category</h3>
    <form method="POST" style="display:flex; gap:10px;">
        <input type="text" name="new_category" placeholder="eg: Lehengas" required style="flex:1; padding:10px 12px; border:1px solid var(--border); border-radius:6px;">
        <button type="submit" class="btn btn-outline">Add category</button>
    </form>
    <div class="link-row" style="margin-top:12px;"><a href="categories.php">Manage all categories (rename / delete) &rarr;</a></div>
</div>

<script>
const mrpInput = document.getElementById('mrp');
const discountInput = document.getElementById('discount');
const display = document.getElementById('selling_price_display');
function updatePrice() {
    const mrp = parseFloat(mrpInput.value) || 0;
    const discount = parseFloat(discountInput.value) || 0;
    const price = mrp - (mrp * discount / 100);
    display.value = '₹' + price.toFixed(2);
}
mrpInput.addEventListener('input', updatePrice);
discountInput.addEventListener('input', updatePrice);
</script>

<?php include '../includes/admin_footer.php'; ?>
