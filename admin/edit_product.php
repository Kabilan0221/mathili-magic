<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'products';
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('products.php');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean($_POST['name']);
    $categoryId = (int) $_POST['category_id'];
    $mrp = (float) $_POST['mrp'];
    $discount = (float) $_POST['discount'];
    $instaLink = clean($_POST['insta_link']);
    $youtubeLink = clean($_POST['youtube_link']);
    $description = clean($_POST['description']);
    $stock = (int) $_POST['stock'];
    $sellingPrice = calculate_selling_price($mrp, $discount);

    $imagePath = $product['image'];
    $newImage = upload_product_image($_FILES['image'] ?? null);
    if ($newImage) {
        $imagePath = $newImage;
    }

    $stmt = $pdo->prepare("UPDATE products SET name=?, category_id=?, mrp=?, discount_percent=?, selling_price=?, image=?, insta_link=?, youtube_link=?, description=?, stock=? WHERE id=?");
    $stmt->execute([$name, $categoryId, $mrp, $discount, $sellingPrice, $imagePath, $instaLink, $youtubeLink, $description, $stock, $id]);

    $message = 'Product updated!';
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Edit Product - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<h1>Edit product</h1>
<?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

<div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:26px; max-width:600px;">
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Product name</label>
            <input type="text" name="name" value="<?= clean($product['name']) ?>" required>
        </div>
        <div class="form-group">
            <label>Category</label>
            <select name="category_id" required>
                <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id'] == $product['category_id'] ? 'selected' : '' ?>><?= clean($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="display:flex; gap:10px;">
            <div style="flex:1;">
                <label>MRP (₹)</label>
                <input type="number" step="0.01" name="mrp" value="<?= $product['mrp'] ?>" required>
            </div>
            <div style="flex:1;">
                <label>Discount (%)</label>
                <input type="number" step="0.01" name="discount" value="<?= $product['discount_percent'] ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Stock quantity</label>
            <input type="number" name="stock" value="<?= $product['stock'] ?>">
        </div>
        <?php if ($product['image']): ?>
        <div class="form-group">
            <label>Current image</label>
            <img src="../<?= clean($product['image']) ?>" style="width:80px; height:80px; object-fit:cover; border-radius:8px;">
        </div>
        <?php endif; ?>
        <div class="form-group">
            <label>Replace image (optional)</label>
            <input type="file" name="image" accept="image/*">
        </div>
        <div class="form-group">
            <label>Instagram video/reel link</label>
            <input type="url" name="insta_link" value="<?= clean($product['insta_link'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>YouTube video link</label>
            <input type="url" name="youtube_link" value="<?= clean($product['youtube_link'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3"><?= clean($product['description'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-gold btn-block">Update product</button>
    </form>
</div>

<?php include '../includes/admin_footer.php'; ?>
