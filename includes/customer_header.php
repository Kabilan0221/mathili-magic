<?php
$cartCount = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += $qty;
    }
}
$wishlistCount = 0;
if (isset($_SESSION['customer_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE customer_id = ?");
    $stmt->execute([$_SESSION['customer_id']]);
    $wishlistCount = (int) $stmt->fetchColumn();
}
?>
<div class="topbar">
    <div class="container">
        <a href="shop.php" class="logo">
            <img src="../assets/images/logo.png" alt="Mythili Magic Makes">
            <span class="logo-text">
                <strong>Mythili Magic Makes</strong>
                <small>Handmade with love</small>
            </span>
        </a>
        <nav class="icon-nav">
            <a href="shop.php#search" class="icon-link" title="Search">
                <span class="icon-wrap"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></span>
                <span class="icon-label">Search</span>
            </a>
            <a href="wishlist.php" class="icon-link" title="Wishlist">
                <span class="icon-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-6.7-4.35-9.3-8.1C.8 9.9 1.6 6.2 4.7 4.9c2.1-.9 4.3-.1 5.6 1.7.4.5.7 1 .7 1 0 0 .3-.5.7-1 1.3-1.8 3.5-2.6 5.6-1.7 3.1 1.3 3.9 5 2 8-2.6 3.75-9.3 8.1-9.3 8.1z"/></svg>
                    <?php if ($wishlistCount > 0): ?><span class="icon-badge"><?= $wishlistCount ?></span><?php endif; ?>
                </span>
                <span class="icon-label">Wishlist</span>
            </a>
            <a href="cart.php" class="icon-link" title="Cart">
                <span class="icon-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
                    <?php if ($cartCount > 0): ?><span class="icon-badge"><?= $cartCount ?></span><?php endif; ?>
                </span>
                <span class="icon-label">Cart</span>
            </a>
            <button type="button" class="icon-link hamburger-btn" id="hamburgerBtn" title="Menu" aria-haspopup="true" aria-expanded="false">
                <span class="icon-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
                </span>
                <span class="icon-label">Menu</span>
            </button>
        </nav>
    </div>
</div>

<div class="side-drawer-overlay" id="sideDrawerOverlay"></div>
<div class="side-drawer" id="sideDrawer" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="side-drawer-head">
        <span>Menu</span>
        <button type="button" class="side-drawer-close" id="sideDrawerClose" aria-label="Close menu">&times;</button>
    </div>
    <div class="side-drawer-links">
        <a href="shop.php">Shop</a>
        <?php if (isset($_SESSION['customer_id'])): ?>
            <a href="my_orders.php">My Orders</a>
            <a href="profile.php">Profile</a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </div>
</div>
<script>
(function () {
    var btn = document.getElementById('hamburgerBtn');
    var drawer = document.getElementById('sideDrawer');
    var overlay = document.getElementById('sideDrawerOverlay');
    var closeBtn = document.getElementById('sideDrawerClose');
    if (!btn || !drawer || !overlay) return;

    function openDrawer() {
        drawer.classList.add('open');
        overlay.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
    }
    function closeDrawer() {
        drawer.classList.remove('open');
        overlay.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
    }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        openDrawer();
    });
    closeBtn.addEventListener('click', closeDrawer);
    overlay.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDrawer();
    });
})();
</script>
