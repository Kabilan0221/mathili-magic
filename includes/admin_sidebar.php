<div class="topbar">
    <div class="container">
        <a href="dashboard.php" class="logo"><img src="../assets/images/logo.png" alt="Mythili Magic Makes"><span>Mythili Magic Makes · Admin</span></a>
        <nav>
            <a href="../index.php" target="_blank">View site</a>
            <a href="logout.php">Logout</a>
        </nav>
    </div>
</div>
<div class="admin-wrap">
    <div class="sidebar">
        <a href="dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="add_product.php" class="<?= $active === 'add_product' ? 'active' : '' ?>">Add product</a>
        <a href="products.php" class="<?= $active === 'products' ? 'active' : '' ?>">All products</a>
        <a href="categories.php" class="<?= $active === 'categories' ? 'active' : '' ?>">Categories</a>
        <a href="orders.php" class="<?= $active === 'orders' ? 'active' : '' ?>">Orders</a>
        <a href="customers.php" class="<?= $active === 'customers' ? 'active' : '' ?>">Customers</a>
        <a href="sales_report.php" class="<?= $active === 'sales_report' ? 'active' : '' ?>">Sales report</a>
        <a href="review_bar.php" class="<?= $active === 'review_bar' ? 'active' : '' ?>">Review bar</a>
    </div>
    <div class="content">
