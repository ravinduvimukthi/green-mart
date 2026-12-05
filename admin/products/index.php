
<?php

session_start();

require_once __DIR__ . "/../../includes/database.php";

// Protect this page from unauthorized access.
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Generate CSRF token for product deletion.
if (empty($_SESSION["admin_delete_token"])) {
    $_SESSION["admin_delete_token"] = bin2hex(random_bytes(32));
}

$search = trim($_GET["search"] ?? "");

try {
    $sql = "
        SELECT
            products.id,
            products.name,
            products.slug,
            products.price,
            products.stock_quantity,
            products.image,
            products.is_active,
            categories.name AS category_name
        FROM products
        INNER JOIN categories
            ON products.category_id = categories.id
        WHERE products.name LIKE :search
        ORDER BY products.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":search" => "%" . $search . "%"
    ]);

    $products = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log($e->getMessage());
    $products = [];
    $error = "Unable to load products. Please try again.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Products | Green Mart</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
</head>

<body>

<header class="site-header">
    <nav class="navbar container">

        <a href="../dashboard.php" class="logo">
            Green Mart<span>.</span>
        </a>

        <div class="nav-actions">
            <a href="../dashboard.php" class="btn">
                Admin Dashboard
            </a>
        </div>

    </nav>
</header>

<main class="content-section container">

    <div class="section-heading">
        <p class="eyebrow">ADMINISTRATION</p>
        <h1>Manage Products</h1>
        <p>View and manage your Green Mart products.</p>
    </div>

    <div class="admin-toolbar">

        <form method="GET" action="" class="admin-search">
            <input
                type="search"
                name="search"
                placeholder="Search products..."
                value="<?php echo htmlspecialchars(
                    $search,
                    ENT_QUOTES,
                    "UTF-8"
                ); ?>"
            >

            <button type="submit" class="btn">
                Search
            </button>
        </form>

        <a href="create.php" class="btn">
            + Add New Product
        </a>

    </div>

    <?php if (isset($error)): ?>
        <p class="auth-message">
            <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
        </p>
    <?php endif; ?>

    <div class="admin-table-wrapper">

        <table class="admin-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($products)): ?>

                    <?php foreach ($products as $product): ?>

                        <tr>

                            <td>
                                <?php echo (int) $product["id"]; ?>
                            </td>

                            <td>
                                <div class="admin-product">

                                    <?php if (!empty($product["image"])): ?>
                                        <img
                                            src="../../<?php echo htmlspecialchars(
                                                $product["image"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ); ?>"
                                            alt="<?php echo htmlspecialchars(
                                                $product["name"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ); ?>"
                                        >
                                    <?php endif; ?>

                                    <span>
                                        <?php echo htmlspecialchars(
                                            $product["name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ); ?>
                                    </span>

                                </div>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(
                                    $product["category_name"],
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
                                <?php if ((int) $product["is_active"] === 1): ?>
                                    <span class="status-active">Active</span>
                                <?php else: ?>
                                    <span class="status-inactive">Inactive</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="admin-actions">

                                    <a
                                        href="edit.php?id=<?php echo (int) $product["id"]; ?>"
                                        class="action-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
    action="delete.php"
    method="POST"
    onsubmit="return confirm('Are you sure you want to delete this product?');"
>
    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars(
            $_SESSION["admin_delete_token"],
            ENT_QUOTES,
            "UTF-8"
        ); ?>"
    >

    <input
        type="hidden"
        name="id"
        value="<?php echo (int) $product["id"]; ?>"
    >

    <button type="submit" class="action-delete">
        Delete
    </button>
</form>
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo (int) $product["id"]; ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="action-delete"
                                        >
                                            Delete
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">
                            No products found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</main>

</body>
</html>
