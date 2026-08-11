<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';
require_customer_login();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $productId = (int) $_POST['product_id'];
    $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + 1;
    redirect('wishlist.php');
}

$stmt = $pdo->prepare("
    SELECT p.* FROM wishlist w
    JOIN products p ON p.id = w.product_id
    WHERE w.customer_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$_SESSION['customer_id']]);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Wishlist - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/customer_header.php'; ?>

<div class="container">
    <h1 style="margin-top:24px; color:var(--plum);">Your wishlist</h1>

    <div class="product-grid">
        <?php foreach ($products as $p): ?>
        <div class="product-card">
            <a href="toggle_wishlist.php?product_id=<?= $p['id'] ?>&redirect=wishlist.php" class="wishlist-btn active" title="Remove from wishlist">
                <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5"><path d="M12 21s-6.7-4.35-9.3-8.1C.8 9.9 1.6 6.2 4.7 4.9c2.1-.9 4.3-.1 5.6 1.7.4.5.7 1 .7 1 0 0 .3-.5.7-1 1.3-1.8 3.5-2.6 5.6-1.7 3.1 1.3 3.9 5 2 8-2.6 3.75-9.3 8.1-9.3 8.1z"/></svg>
            </a>
            <?php if ($p['insta_link']): ?>
            <a href="<?= clean($p['insta_link']) ?>" target="_blank" class="insta-badge" title="Watch on Instagram" style="top:auto; bottom:52px; right:10px;">▶</a>
            <?php endif; ?>
            <?php if (!empty($p['youtube_link'])): ?>
            <a href="<?= clean($p['youtube_link']) ?>" target="_blank" class="youtube-badge" title="Watch on YouTube" style="top:auto; bottom:10px; right:10px;">▶</a>
            <?php endif; ?>
            <div class="img-wrap">
                <?php if ($p['image']): ?>
                <img src="../<?= clean($p['image']) ?>" alt="<?= clean($p['name']) ?>">
                <?php else: ?>
                <span class="no-img">No image</span>
                <?php endif; ?>
            </div>
            <div class="body">
                <div class="name"><?= clean($p['name']) ?></div>
                <?php if (!empty($p['description'])): ?>
                <div class="desc-wrap">
                    <div class="desc-text" id="desc-<?= $p['id'] ?>"><?= nl2br(clean($p['description'])) ?></div>
                    <span class="see-more" onclick="toggleDesc(<?= $p['id'] ?>, this)">See more</span>
                </div>
                <?php endif; ?>
                <div class="price-row">
                    <span class="sp"><?= format_price($p['selling_price']) ?></span>
                </div>
                <form method="POST">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <button type="submit" name="add_to_cart" class="btn btn-block btn-sm">Add to cart</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($products)): ?>
    <p style="color:var(--muted); padding:40px 0;">Your wishlist is empty. <a href="shop.php" style="color:var(--plum); font-weight:600;">Browse the shop and tap the heart icon</a></p>
    <?php endif; ?>
</div>

<script>
function toggleDesc(id, link) {
    const desc = document.getElementById('desc-' + id);
    const expanded = desc.classList.toggle('expanded');
    link.textContent = expanded ? 'See less' : 'See more';
}
</script>

<?php include '../includes/customer_footer.php'; ?>
</body>
</html>
