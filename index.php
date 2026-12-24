<?php

session_start();

$pageTitle = "Green Mart | Fresh Groceries";

// Generate CSRF token for cart actions.
if (empty($_SESSION["cart_csrf_token"])) {
    $_SESSION["cart_csrf_token"] = bin2hex(random_bytes(32));
}

require_once __DIR__ . "/includes/database.php";

try {
    $stmt = $pdo->prepare("
        SELECT
            products.id,
            products.name,
            products.slug,
            products.description,
            products.price,
            products.stock_quantity,
            products.image,
            categories.name AS category_name
        FROM products
        INNER JOIN categories
            ON products.category_id = categories.id
        WHERE products.is_active = 1
          AND categories.is_active = 1
        ORDER BY products.created_at DESC
    ");

    $stmt->execute();

    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $products = [];
}

?>






<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="description"
        content="Discover fresh groceries, fruits and vegetables at Green Mart.">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>



</head>

<body>

    <!-- Navigation -->
    <!-- Announcement Bar -->
    <div class="announcement-bar">
        <p>Freshness at Your Doorstep 🌿</p>
    </div>

    <!-- Main Header -->
    <header class="site-header">
        <nav class="navbar container" aria-label="Main navigation">

            <!-- Brand -->
            <a class="logo" href="index.php" aria-label="Green Mart Home">
                <span class="logo-icon">🌿</span>
                <span class="logo-text">Green Mart<span class="logo-dot">.</span></span>
            </a>

            <!-- Navigation Links -->
            <ul class="nav-links">
                <li><a href="index.php" aria-current="page">Home</a></li>
                <li><a href="#products">Shop</a></li>
                <li><a href="#categories">Categories</a></li>
                <li><a href="#about">About</a></li>
                <li><a href="#footer">Help</a></li>
            </ul>

            <!-- Navigation Actions -->
            <div class="nav-actions">

                <button class="icon-button"
                    type="button"
                    aria-label="Search (coming soon)"
                    title="Search coming soon">
                    &#128269;
                </button>

                <a class="icon-button"
                    href="login.php"
                    aria-label="My account"
                    title="My account">
                    &#128100;
                </a>

                <a class="icon-button"
                    href="#products"
                    aria-label="Wishlist (coming soon)"
                    title="Wishlist coming soon">
                    &#9825;
                </a>

                <a class="icon-button"
                    href="#products"
                    aria-label="Shopping cart (coming soon)"
                    title="Shopping cart coming soon">
                    &#128722;
                </a>

            </div>

        </nav>
    </header>

    <main>

        <!-- Hero Section -->
        <section class="hero">
            <div class="container hero-content">

                <div class="hero-text">

                    <p class="hero-badge">🌿 Fresh &amp; Natural</p>

                    <h1>
                        Fresh groceries<br>
                        for everyday<br>
                        cooking<span>.</span>
                    </h1>

                    <p class="hero-description">
                        From ripe fruits and crisp greens to quality cuts
                        and fresh fish, find everything you need for
                        your everyday cooking.
                    </p>

                    <div class="hero-actions">
                        <a class="btn" href="#products">
                            Shop groceries &rarr;
                        </a>

                        <a class="btn btn-outline" href="#categories">
                            Browse categories
                        </a>
                    </div>

                </div>

                <div class="hero-image">
                    <img
                        src="assets/images/hero-grocery.webp"
                        alt="Fresh groceries and vegetables">
                </div>

            </div>
        </section>


        <!-- Product Categories -->
        <section class="content-section container" id="categories">

            <div class="section-heading">
                <p class="eyebrow">EXPLORE OUR STORE</p>
                <h2>Shop by Category</h2>
                <p>Find the everyday essentials you need.</p>
            </div>

            <div class="category-grid">

                <a class="category-card" href="#products">
                    <img src="assets/images/fruits.png" alt="Fresh fruits">
                    <div class="category-card-info">
                        <h3>Fruits</h3>
                        <span class="category-arrow" aria-hidden="true">→</span>
                    </div>
                </a>

                <a class="category-card" href="#products">
                    <img src="assets/images/meat.png" alt="Fresh meat">
                    <div class="category-card-info">
                        <h3>Meat</h3>
                        <span class="category-arrow" aria-hidden="true">→</span>
                    </div>
                </a>

                <a class="category-card" href="#products">
                    <img src="assets/images/vegetables.png" alt="Fresh vegetables">
                    <div class="category-card-info">
                        <h3>Vegetables</h3>
                        <span class="category-arrow" aria-hidden="true">→</span>
                    </div>
                </a>

                <a class="category-card" href="#products">
                    <img src="assets/images/fish.png" alt="Fresh fish">
                    <div class="category-card-info">
                        <h3>Fish</h3>
                        <span class="category-arrow" aria-hidden="true">→</span>
                    </div>
                </a>
            </div>
        </section>


        <section class="content-section container" id="products">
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
            <div class="section-heading">
                <p class="eyebrow">THE GROCERY AISLE</p>
                <h2>Fresh groceries</h2>
                <p>Fresh choices for your everyday shopping.</p>
            </div>

            <!-- Category Filters -->
            <div class="product-filters" aria-label="Filter products by category">
                <button class="filter-button is-active"
                    type="button"
                    data-filter="all"
                    aria-pressed="true">
                    All groceries
                </button>

                <button class="filter-button"
                    type="button"
                    data-filter="fresh fruits"
                    aria-pressed="false">
                    Fruits
                </button>

                <button class="filter-button"
                    type="button"
                    data-filter="meat"
                    aria-pressed="false">
                    Meat
                </button>

                <button class="filter-button"
                    type="button"
                    data-filter="fresh vegetables"
                    aria-pressed="false">
                    Vegetables
                </button>

                <button class="filter-button"
                    type="button"
                    data-filter="fish"
                    aria-pressed="false">
                    Fish
                </button>
            </div>

            <p class="product-count" id="productCount">
                <?php echo count($products); ?> products
            </p>

            <div class="product-grid" id="productGrid">

                <?php if (!empty($products)): ?>

                    <?php foreach ($products as $product): ?>

                        <article
                            class="product-card"
                            data-category="<?php echo htmlspecialchars(strtolower(trim($product['category_name'])), ENT_QUOTES, 'UTF-8'); ?>">

                            <div class="product-image">
                                <img
                                    src="<?php echo htmlspecialchars($product['image'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>">

                            </div>

                            <div class="product-info">

                                <p class="product-category">
                                    <?php echo htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>

                                <h3>
                                    <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>

                                <p class="product-price">
                                    Rs. <?php echo number_format((float) $product['price'], 2); ?>
                                </p>

                                <?php if ((int) $product['stock_quantity'] > 0): ?>

                                    <form action="cart/add.php" method="POST">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo htmlspecialchars(
                                                        $_SESSION["cart_csrf_token"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ); ?>">

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?php echo (int) $product['id']; ?>">

                                        <button class="btn product-action" type="submit">
                                            Add to Cart
                                        </button>
                                    </form>

                                <?php else: ?>

                                    <button class="btn product-action" type="button" disabled>
                                        Out of Stock
                                    </button>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>No products are currently available.</p>

                <?php endif; ?>

            </div>

            <p class="no-products-message" id="noProductsMessage" hidden>
                No products found in this category.
            </p>

        </section>



        <section class="content-section container" id="about">
            <h2>About Green Mart</h2>
            <p>Your everyday grocery shopping destination.</p>
        </section>

    </main>

    <footer class="site-footer">
        <p>
            &copy; <?php echo date("Y"); ?> Green Mart.
            All rights reserved.
        </p>
    </footer>


    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const filterButtons = document.querySelectorAll(".filter-button");
            const productCards = document.querySelectorAll(".product-card");
            const productCount = document.getElementById("productCount");
            const noProductsMessage = document.getElementById("noProductsMessage");

            function filterProducts(selectedCategory) {
                let visibleCount = 0;

                productCards.forEach((card) => {
                    const productCategory = card.dataset.category;

                    const isVisible =
                        selectedCategory === "all" ||
                        productCategory === selectedCategory;

                    card.hidden = !isVisible;

                    if (isVisible) {
                        visibleCount++;
                    }
                });

                productCount.textContent =
                    `${visibleCount} ${visibleCount === 1 ? "product" : "products"}`;

                noProductsMessage.hidden = visibleCount !== 0;
            }

            filterButtons.forEach((button) => {
                button.addEventListener("click", () => {
                    filterButtons.forEach((item) => {
                        item.classList.remove("is-active");
                        item.setAttribute("aria-pressed", "false");
                    });

                    button.classList.add("is-active");
                    button.setAttribute("aria-pressed", "true");

                    filterProducts(button.dataset.filter);
                });
            });
        });
    </script>
</body>

</html>