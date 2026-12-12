
<?php

session_start();

// Only authenticated administrators can access this page.
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: login.php");
    exit;
}
// Generate CSRF token for logout.
if (empty($_SESSION["admin_logout_token"])) {
    $_SESSION["admin_logout_token"] = bin2hex(random_bytes(32));
}

$adminName = $_SESSION["user_name"] ?? "Administrator";

// Connect to the existing database.
require_once "../includes/database.php";

// Default dashboard values.
$totalProducts = 0;
$totalCategories = 0;
$activeProducts = 0;
$lowStockProducts = 0;
$recentProducts = [];
$lowStockList = [];

try {

    // 1. Count all products.
    $totalProducts = (int) $pdo
        ->query("SELECT COUNT(*) FROM products")
        ->fetchColumn();

    // 2. Count all categories.
    $totalCategories = (int) $pdo
        ->query("SELECT COUNT(*) FROM categories")
        ->fetchColumn();

    // 3. Count active products.
    $activeProducts = (int) $pdo
        ->query("SELECT COUNT(*) FROM products WHERE is_active = 1")
        ->fetchColumn();

    // 4. Count active products with 10 or fewer items.
    $lowStockProducts = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM products
            WHERE is_active = 1
            AND stock_quantity <= 10
        ")
        ->fetchColumn();

    // 5. Get the five most recently added products.
    $recentQuery = $pdo->query("
        SELECT id, name, price, stock_quantity, created_at
        FROM products
        ORDER BY created_at DESC
        LIMIT 5
    ");

    $recentProducts = $recentQuery->fetchAll();

    // 6. Get products with low stock.
    $lowStockQuery = $pdo->query("
        SELECT id, name, stock_quantity
        FROM products
        WHERE is_active = 1
        AND stock_quantity <= 10
        ORDER BY stock_quantity ASC
        LIMIT 5
    ");

    $lowStockList = $lowStockQuery->fetchAll();

} catch (PDOException $e) {

    error_log("Admin dashboard error: " . $e->getMessage());

    exit("Unable to load dashboard information. Please try again later.");
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Green Mart</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    
</head>

<body>
    <header class="site-header">
        <nav class="navbar container">
            <a href="../index.php" class="logo">
                Green Mart<span>.</span>
            </a>

            <div class="nav-actions">
                <span>
                    Welcome, <?php echo htmlspecialchars($adminName, ENT_QUOTES, "UTF-8"); ?>
                </span>

                
            </div>
            <form action="logout.php" method="POST">

    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars(
            $_SESSION["admin_logout_token"],
            ENT_QUOTES,
            "UTF-8"
        ); ?>"
    >

    <button type="submit" class="btn">
        Logout
    </button>

</form>

        </nav>
    </header>

    <main class="content-section container">

        <div class="section-heading">
            <p class="eyebrow">ADMINISTRATION</p>
            <h1>Admin Dashboard</h1>
            <p>Manage your Green Mart store.</p>
        </div>

<div class="dashboard-stats">

    <article class="stat-card">
        <div class="stat-icon">📦</div>
        <div>
            <p>Total Products</p>
            <h2><?php echo $totalProducts; ?></h2>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon">🗂️</div>
        <div>
            <p>Total Categories</p>
            <h2><?php echo $totalCategories; ?></h2>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon">✅</div>
        <div>
            <p>Active Products</p>
            <h2><?php echo $activeProducts; ?></h2>
        </div>
    </article>

    <article class="stat-card">
        <div class="stat-icon">⚠️</div>
        <div>
            <p>Low Stock Products</p>
            <h2><?php echo $lowStockProducts; ?></h2>
        </div>
    </article>

</div>




<!-- Dashboard Product Sections -->
<div class="dashboard-content">

    <!-- Recent Products -->
    <section class="dashboard-panel">

        <div class="panel-heading">
            <h2>Recent Products</h2>

            <a href="products/index.php">
                View All
            </a>
        </div>

        <div class="table-wrapper">
            <table class="dashboard-table">

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Date Added</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($recentProducts)): ?>

                        <?php foreach ($recentProducts as $product): ?>

                            <tr>
                                <td>
                                    <?php echo htmlspecialchars(
                                        $product["name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ); ?>
                                </td>

                                <td>
                                    Rs. <?php echo number_format(
                                        (float) $product["price"],
                                        2
                                    ); ?>
                                </td>

                                <td>
                                    <?php echo (int) $product["stock_quantity"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars(
                                        date("d M Y", strtotime($product["created_at"])),
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">No products found.</td>
                        </tr>

                    <?php endif; ?>
                </tbody>

            </table>
        </div>

    </section>


    <!-- Low Stock Products -->
    <section class="dashboard-panel">

        <div class="panel-heading">
            <h2>Low Stock Products</h2>
            <span class="stock-label">10 or fewer items</span>
        </div>

        <?php if (!empty($lowStockList)): ?>

            <div class="low-stock-list">

                <?php foreach ($lowStockList as $product): ?>

                    <div class="low-stock-item">

                        <div>
                            <h3>
                                <?php echo htmlspecialchars(
                                    $product["name"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </h3>
                            <p>Remaining stock</p>
                        </div>

                        <span class="stock-count">
                            <?php echo (int) $product["stock_quantity"]; ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="no-low-stock">
                ✓ All products have sufficient stock.
            </p>

        <?php endif; ?>

    </section>

</div>

<section class="quick-actions">

    <h2>Quick Actions</h2>

    <div class="quick-actions-grid">

        <a href="products/index.php" class="quick-action-card">
            <span>📦</span>
            <div>
                <h3>Manage Products</h3>
                <p>Add, edit and manage grocery products.</p>
            </div>
        </a>

        <a href="../index.php" class="quick-action-card">
            <span>🏪</span>
            <div>
                <h3>Visit Store</h3>
                <p>View the Green Mart customer website.</p>
            </div>
        </a>

    </div>

</section>



    </main>

</body>
</html>
