<?php
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart — login pண்ணாm poganum, illana login pண்ணிட்டு idhe page-kum vandhu serum
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $productId = (int) $_POST['product_id'];
    $backTo = 'shop.php' . (isset($_GET['category']) ? '?category=' . (int) $_GET['category'] : '');

    if (!isset($_SESSION['customer_id'])) {
        $_SESSION['redirect_after_login'] = $backTo;
        redirect('login.php');
    }

    $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + 1;
    redirect($backTo);
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$selectedCategory = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$searchTerm = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];
if ($selectedCategory > 0) {
    $sql .= " AND category_id = ?";
    $params[] = $selectedCategory;
}
if ($searchTerm !== '') {
    $sql .= " AND name LIKE ?";
    $params[] = '%' . $searchTerm . '%';
}
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Wishlist product ids for the logged-in customer, to show filled hearts
$wishlistIds = [];
if (isset($_SESSION['customer_id'])) {
    $stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE customer_id = ?");
    $stmt->execute([$_SESSION['customer_id']]);
    $wishlistIds = array_column($stmt->fetchAll(), 'product_id');
}

$currentQuery = 'shop.php?' . http_build_query(array_filter(['category' => $selectedCategory ?: null, 'q' => $searchTerm ?: null]));

$reviewStats = [
    'Average rating' => get_setting($pdo, 'review_avg_rating', '4.9 ★'),
    'Happy customers' => get_setting($pdo, 'review_happy_customers', '500+'),
    'Orders delivered' => get_setting($pdo, 'review_orders_delivered', '1,200+'),
    'Handmade with love' => get_setting($pdo, 'review_handmade_percent', '100%'),
];
?>
<!DOCTYPE html>
<html lang="ta">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" href="../assets/images/logo.png" type="image/png">
<title>Shop - Mythili Magic Makes</title>
<link rel="stylesheet" href="../assets/css/style.css?v=<?= ASSET_VERSION ?>">
</head>
<body>
<?php include '../includes/customer_header.php'; ?>

<div class="container">
    <div class="review-bar">
        <div class="stat-grid">
            <?php foreach ($reviewStats as $label => $value): ?>
            <div class="stat-card">
                <div class="label"><?= strtoupper(clean($label)) ?></div>
                <div class="value"><?= clean($value) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <h1 style="margin-top:24px; color:var(--plum);">Shop the collection</h1>

    <form method="GET" class="search-bar" id="search">
        <?php if ($selectedCategory > 0): ?><input type="hidden" name="category" value="<?= $selectedCategory ?>"><?php endif; ?>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="q" value="<?= clean($searchTerm) ?>" placeholder="Search products...">
        <?php if ($searchTerm !== ''): ?><a href="?<?= $selectedCategory ? 'category=' . $selectedCategory : '' ?>" class="clear-search">✕</a><?php endif; ?>
    </form>

    <div class="category-tabs">
        <a href="shop.php<?= $searchTerm !== '' ? '?q=' . urlencode($searchTerm) : '' ?>" class="<?= $selectedCategory === 0 ? 'active' : '' ?>">All</a>
        <?php foreach ($categories as $c): ?>
        <a href="?category=<?= $c['id'] ?><?= $searchTerm !== '' ? '&q=' . urlencode($searchTerm) : '' ?>" class="<?= $selectedCategory === $c['id'] ? 'active' : '' ?>"><?= clean($c['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="product-grid">
        <?php foreach ($products as $p): ?>
        <div class="product-card">
            <a href="toggle_wishlist.php?product_id=<?= $p['id'] ?>&redirect=<?= urlencode($currentQuery) ?>" class="wishlist-btn <?= in_array($p['id'], $wishlistIds) ? 'active' : '' ?>" title="Wishlist">
                <svg viewBox="0 0 24 24" fill="<?= in_array($p['id'], $wishlistIds) ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.5"><path d="M12 21s-6.7-4.35-9.3-8.1C.8 9.9 1.6 6.2 4.7 4.9c2.1-.9 4.3-.1 5.6 1.7.4.5.7 1 .7 1 0 0 .3-.5.7-1 1.3-1.8 3.5-2.6 5.6-1.7 3.1 1.3 3.9 5 2 8-2.6 3.75-9.3 8.1-9.3 8.1z"/></svg>
            </a>
            <?php if ($p['insta_link']): ?>
            <a href="<?= clean($p['insta_link']) ?>" target="_blank" class="insta-badge" title="Watch on Instagram">▶</a>
            <?php endif; ?>
            <?php if (!empty($p['youtube_link'])): ?>
            <a href="<?= clean($p['youtube_link']) ?>" target="_blank" class="youtube-badge" title="Watch on YouTube">▶</a>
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
                    <?php if ($p['discount_percent'] > 0): ?>
                    <span class="mrp"><?= format_price($p['mrp']) ?></span>
                    <?php endif; ?>
                    <span class="sp"><?= format_price($p['selling_price']) ?></span>
                    <?php if ($p['discount_percent'] > 0): ?>
                    <span class="discount"><?= $p['discount_percent'] ?>% off</span>
                    <?php endif; ?>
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
    <p style="color:var(--muted); padding:40px 0;">No products in this category yet.</p>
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
