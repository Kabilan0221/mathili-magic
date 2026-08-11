<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_admin_login();

$active = 'categories';
$message = '';
$error = '';

// ===== ADD category =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = clean($_POST['name']);
    if ($name === '') {
        $error = 'Please provide a category name.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->fetch()) {
            $error = "'$name' category already exists.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$name]);
            $message = "'$name' category added.";
        }
    }
}

// ===== RENAME category =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'])) {
    $id = (int) $_POST['category_id'];
    $name = clean($_POST['name']);
    if ($name === '') {
        $error = 'Please provide a category name.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
        $stmt->execute([$name, $id]);
        if ($stmt->fetch()) {
            $error = "'$name' category already exists.";
        } else {
            $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);
            $message = 'Category updated.';
        }
    }
}

// ===== DELETE category =====
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    redirect('categories.php?deleted=1');
}

if (($_GET['deleted'] ?? '') === '1') {
    $message = 'Category deleted. Products in that category are now marked "Uncategorized".';
}

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Categories - Admin</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/admin_sidebar.php'; ?>

<h1>Categories</h1>

<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
<?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

<div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:22px; max-width:500px; margin-bottom:24px;">
    <h3 style="font-size:14px; margin-bottom:12px; color:var(--plum);">Add new category</h3>
    <form method="POST" style="display:flex; gap:10px;">
        <input type="text" name="name" placeholder="eg: Lehengas" required style="flex:1; padding:10px 12px; border:1px solid var(--border); border-radius:6px;">
        <button type="submit" name="add_category" class="btn btn-gold">Add</button>
    </form>
</div>

<table>
    <tr><th>Category</th><th>Products</th><th>Actions</th></tr>
    <?php foreach ($categories as $c): ?>
    <tr>
        <td>
            <form method="POST" style="display:flex; gap:8px; align-items:center;" id="edit-form-<?= $c['id'] ?>">
                <input type="hidden" name="category_id" value="<?= $c['id'] ?>">
                <input type="text" name="name" value="<?= clean($c['name']) ?>" style="padding:6px 10px; border:1px solid var(--border); border-radius:6px; max-width:220px;" disabled id="edit-input-<?= $c['id'] ?>">
            </form>
        </td>
        <td><?= $c['product_count'] ?></td>
        <td style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-outline btn-sm" onclick="toggleEdit(<?= $c['id'] ?>)" id="edit-btn-<?= $c['id'] ?>">Rename</button>
            <button type="submit" form="edit-form-<?= $c['id'] ?>" name="edit_category" class="btn btn-sm" style="display:none;" id="save-btn-<?= $c['id'] ?>">Save</button>
            <a href="categories.php?delete=<?= $c['id'] ?>"
               class="btn btn-danger btn-sm"
               onclick="return confirm('<?= $c['product_count'] > 0 ? "This category has {$c['product_count']} products — deleting it will mark them as Uncategorized. Continue?" : 'Delete this category?' ?>')">Delete</a>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($categories)): ?>
    <tr><td colspan="3" style="text-align:center; color:var(--muted);">Innum categories illa</td></tr>
    <?php endif; ?>
</table>

<script>
function toggleEdit(id) {
    const input = document.getElementById('edit-input-' + id);
    const editBtn = document.getElementById('edit-btn-' + id);
    const saveBtn = document.getElementById('save-btn-' + id);
    input.disabled = false;
    input.focus();
    editBtn.style.display = 'none';
    saveBtn.style.display = 'inline-block';
}
</script>

<?php include '../includes/admin_footer.php'; ?>
