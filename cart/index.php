
<?php

session_start();

$pageTitle = "Shopping Cart | Green Mart";

// Generate CSRF token if it does not exist.
if (empty($_SESSION["cart_csrf_token"])) {
    $_SESSION["cart_csrf_token"] = bin2hex(random_bytes(32));
}

// Connect to database.
require_once __DIR__ . "/../includes/database.php";

// Initialize cart.
$cart = $_SESSION["cart"] ?? [];

$cartItems = [];
$subtotal = 0;
$cartError = null;

try {

    // Get valid product IDs and quantities.
    $productIds = [];

    foreach ($cart as $productId => $quantity) {

        $productId = filter_var($productId, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

        if (
            $productId !== false &&
            $productId !== null &&
            $productId > 0 &&
            $quantity !== false &&
            $quantity !== null &&
            $quantity > 0
        ) {
            $productIds[$productId] = $quantity;
        }
    }

    // Retrieve products from database.
    if (!empty($productIds)) {

        $placeholders = implode(
            ",",
            array_fill(0, count($productIds), "?")
        );

        $stmt = $pdo->prepare("
            SELECT
                products.id,
                products.name,
                products.price,
                products.stock_quantity,
                products.image
            FROM products
            INNER JOIN categories
                ON products.category_id = categories.id
            WHERE products.id IN ($placeholders)
              AND products.is_active = 1
              AND categories.is_active = 1
        ");

        $stmt->execute(array_keys($productIds));

        $products = $stmt->fetchAll();

        foreach ($products as $product) {

            $productId = (int) $product["id"];
            $quantity = $productIds[$productId];

            $price = (float) $product["price"];
            $stock = (int) $product["stock_quantity"];

            $lineTotal = $price * $quantity;

            $cartItems[] = [
                "id" => $productId,
                "name" => $product["name"],
                "price" => $price,
                "quantity" => $quantity,
                "stock" => $stock,
                "image" => $product["image"],
                "line_total" => $lineTotal
            ];

            $subtotal += $lineTotal;
        }
    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $cartError = "Unable to load your cart. Please try again.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="Review your Green Mart shopping cart."
    >

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body>

    <!-- Announcement Bar -->
    <div class="announcement-bar">
        <p>Freshness at Your Doorstep 🌿</p>
    </div>

    <!-- Header -->
    <header class="site-header">

        <nav class="navbar container" aria-label="Main navigation">

            <!-- Brand -->
            <a class="logo" href="../index.php">

                <span class="logo-icon">🌿</span>

                <span class="logo-text">
                    Green Mart<span class="logo-dot">.</span>
                </span>

            </a>

            <!-- Navigation Links -->
            <ul class="nav-links">

                <li>
                    <a href="../index.php">Home</a>
                </li>

                <li>
                    <a href="../index.php#products">Shop</a>
                </li>

                <li>
                    <a href="../index.php#categories">Categories</a>
                </li>

                <li>
                    <a href="../index.php#about">About</a>
                </li>

            </ul>

            <!-- Navigation Actions -->
            <div class="nav-actions">

                <a
                    class="icon-button"
                    href="../account/login.php"
                    aria-label="My account"
                    title="My account"
                >
                    &#128100;
                </a>

                <a
                    class="icon-button"
                    href="index.php"
                    aria-label="Shopping cart"
                    title="Shopping cart"
                    aria-current="page"
                >
                    &#128722;
                </a>

            </div>

        </nav>

    </header>

    <!-- Main Cart Content -->
    <main class="cart-page container">

        <!-- Cart Notification -->
        <?php if (!empty($_SESSION["cart_message"])): ?>

            <p class="cart-message">

                <?php
                echo htmlspecialchars(
                    $_SESSION["cart_message"],
                    ENT_QUOTES,
                    "UTF-8"
                );
                ?>

            </p>

            <?php unset($_SESSION["cart_message"]); ?>

        <?php endif; ?>

        <!-- Cart Heading -->
        <section class="cart-heading">

            <h1>Your Shopping Cart</h1>

            <p>
                Review your selected groceries before checkout.
            </p>

        </section>

        <!-- Database Error -->
        <?php if ($cartError !== null): ?>

            <p class="cart-message">
                <?php
                echo htmlspecialchars(
                    $cartError,
                    ENT_QUOTES,
                    "UTF-8"
                );
                ?>
            </p>

        <!-- Empty Cart -->
        <?php elseif (empty($cartItems)): ?>

            <section class="empty-cart">

                <div class="empty-cart-icon">
                    &#128722;
                </div>

                <h2>Your cart is empty</h2>

                <p>
                    You haven't added any products to your cart yet.
                </p>

                <a
                    href="../index.php#products"
                    class="btn"
                >
                    Continue Shopping
                </a>

            </section>

        <!-- Cart Products -->
        <?php else: ?>

            <section class="cart-layout">

                <div class="cart-products">

                    <?php foreach ($cartItems as $item): ?>

                        <article class="cart-item">

                            <!-- Product Image -->
                            <div class="cart-item-image">

                                <?php if (!empty($item["image"])): ?>

                                    <img
                                        src="../<?php echo htmlspecialchars(
                                            $item["image"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ); ?>"
                                        alt="<?php echo htmlspecialchars(
                                            $item["name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ); ?>"
                                    >

                                <?php else: ?>

                                    <div class="cart-placeholder">
                                        🌿
                                    </div>

                                <?php endif; ?>

                            </div>

                            <!-- Product Details -->
                            <div class="cart-item-details">

                                <h2>
                                    <?php echo htmlspecialchars(
                                        $item["name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ); ?>
                                </h2>

                                <p class="cart-item-price">

                                    Rs.
                                    <?php echo number_format(
                                        $item["price"],
                                        2
                                    ); ?>

                                    each

                                </p>

                                <!-- Update Quantity Form -->
                                <form
                                    action="update.php"
                                    method="POST"
                                    class="cart-quantity-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars(
                                            $_SESSION["cart_csrf_token"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?php echo (int) $item["id"]; ?>"
                                    >

                                    <label
                                        for="quantity-<?php echo (int) $item["id"]; ?>"
                                    >
                                        Quantity:
                                    </label>

                                    <input
                                        type="number"
                                        id="quantity-<?php echo (int) $item["id"]; ?>"
                                        name="quantity"
                                        value="<?php echo (int) $item["quantity"]; ?>"
                                        min="1"
                                        max="<?php echo (int) $item["stock"]; ?>"
                                        required
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-outline"
                                    >
                                        Update
                                    </button>

                                </form>

                                <!-- Remove Product Form -->
                                <form
                                    action="remove.php"
                                    method="POST"
                                    class="cart-remove-form"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars(
                                            $_SESSION["cart_csrf_token"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?php echo (int) $item["id"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="cart-remove-button"
                                    >
                                        Remove
                                    </button>

                                </form>

                                <!-- Stock Warning -->
                                <?php if ($item["quantity"] > $item["stock"]): ?>

                                    <p class="cart-stock-warning">

                                        Only
                                        <?php echo $item["stock"]; ?>
                                        items available in stock.

                                    </p>

                                <?php endif; ?>

                            </div>

                            <!-- Product Total -->
                            <div class="cart-item-total">

                                <strong>

                                    Rs.
                                    <?php echo number_format(
                                        $item["line_total"],
                                        2
                                    ); ?>

                                </strong>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <!-- Order Summary -->
                <aside class="cart-summary">

                    <h2>Order Summary</h2>

                    <div class="cart-summary-row">

                        <span>Subtotal</span>

                        <strong>
                            Rs.
                            <?php echo number_format($subtotal, 2); ?>
                        </strong>

                    </div>

                    <div class="cart-summary-row">

                        <span>Delivery</span>

                        <span>Calculated at checkout</span>

                    </div>

                    <div class="cart-summary-total">

                        <span>Subtotal</span>

                        <strong>
                            Rs.
                            <?php echo number_format($subtotal, 2); ?>
                        </strong>

                    </div>

                    <a
                        href="../index.php#products"
                        class="btn cart-continue"
                    >
                        Continue Shopping
                    </a>

                </aside>

            </section>

        <?php endif; ?>

    </main>

    <!-- Footer -->
    <footer class="site-footer">

        <p>
            &copy; <?php echo date("Y"); ?> Green Mart.
            All rights reserved.
        </p>

    </footer>

</body>

</html>
