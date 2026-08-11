<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'products';

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    redirect('products.php');
}

$selectedCategory = isset($_GET['category']) ? (int) $_GET['category'] : 0;

$sql = "
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
";
$params = [];
if ($selectedCategory > 0) {
    $sql .= " WHERE p.category_id = ?";
    $params[] = $selectedCategory;
}
$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>All Products - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<h1>All products</h1>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
    <form method="GET" style="display:flex; gap:10px; align-items:center;">
        <label style="font-size:13px; color:var(--muted);">Category:</label>
        <select name="category" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid var(--border); border-radius:6px;">
            <option value="0">All categories</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $selectedCategory === (int) $c['id'] ? 'selected' : '' ?>><?= clean($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a href="categories.php" class="btn btn-outline btn-sm">Manage categories</a>
</div>

<table>
    <tr><th>Image</th><th>Name</th><th>Category</th><th>MRP</th><th>Discount</th><th>Selling price</th><th>Stock</th><th>Actions</th></tr>
    <?php foreach ($products as $p): ?>
    <tr>
        <td><?php if ($p['image']): ?><img src="../<?= clean($p['image']) ?>" style="width:44px; height:44px; object-fit:cover; border-radius:6px;"><?php else: ?>-<?php endif; ?></td>
        <td><?= clean($p['name']) ?></td>
        <td><?= clean($p['category_name'] ?? '-') ?></td>
        <td><?= format_price($p['mrp']) ?></td>
        <td><?= $p['discount_percent'] ?>%</td>
        <td><strong><?= format_price($p['selling_price']) ?></strong></td>
        <td><?= $p['stock'] ?></td>
        <td>
            <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
            <a href="products.php?delete=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this product?')">Delete</a>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($products)): ?>
    <tr><td colspan="8" style="text-align:center; color:var(--muted);">Innum products add pannala</td></tr>
    <?php endif; ?>
</table>

<?php include '../includes/admin_footer.php'; ?>
