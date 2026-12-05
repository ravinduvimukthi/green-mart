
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
            <link rel="stylesheet" href="../assets/css/admin.css">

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

        <div class="category-grid">

            <article class="category-card">
                <h2>Products</h2>
                <p>Manage your grocery products.</p>
                <a href="products/index.php" class="btn">
                    Manage Products
                </a>
            </article>

            <article class="category-card">
                <h2>Categories</h2>
                <p>Manage product categories.</p>
                <button class="btn" type="button" disabled>
                    Coming Soon
                </button>
            </article>

            <article class="category-card">
                <h2>Orders</h2>
                <p>View customer orders.</p>
                <button class="btn" type="button" disabled>
                    Coming Soon
                </button>
            </article>

        </div>

    </main>

</body>
</html>
