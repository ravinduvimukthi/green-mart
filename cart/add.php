
<?php

session_start();

// Accept POST requests only.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Validate CSRF token.
$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = $_SESSION["cart_csrf_token"] ?? "";

if (
    $sessionToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit("Invalid request. Please try again.");
}

// Validate product ID.
$productId = filter_input(
    INPUT_POST,
    "product_id",
    FILTER_VALIDATE_INT
);

if (!$productId || $productId < 1) {
    $_SESSION["cart_message"] = "Invalid product.";
    header("Location: ../index.php#products");
    exit;
}

// Connect to database.
require_once __DIR__ . "/../includes/database.php";

try {
    // Retrieve an active product with an active category.
    $stmt = $pdo->prepare("
        SELECT
            products.id,
            products.stock_quantity
        FROM products
        INNER JOIN categories
            ON products.category_id = categories.id
        WHERE products.id = :product_id
          AND products.is_active = 1
          AND categories.is_active = 1
        LIMIT 1
    ");

    $stmt->execute([
        ":product_id" => $productId
    ]);

    $product = $stmt->fetch();

    if (!$product) {
        $_SESSION["cart_message"] =
            "This product is currently unavailable.";

        header("Location: ../index.php#products");
        exit;
    }

    if ((int) $product["stock_quantity"] < 1) {
        $_SESSION["cart_message"] =
            "This product is out of stock.";

        header("Location: ../index.php#products");
        exit;
    }

    // Initialize cart.
    if (!isset($_SESSION["cart"])) {
        $_SESSION["cart"] = [];
    }

    // Calculate requested quantity.
    $currentQuantity = (int) (
        $_SESSION["cart"][$productId] ?? 0
    );

    $newQuantity = $currentQuantity + 1;

    // Prevent adding more than available stock.
    if ($newQuantity > (int) $product["stock_quantity"]) {
        $_SESSION["cart_message"] =
            "You cannot add more than the available stock.";
    } else {
        $_SESSION["cart"][$productId] = $newQuantity;

        $_SESSION["cart_message"] =
            "Product added to your cart successfully.";
    }

} catch (PDOException $e) {
    error_log($e->getMessage());

    $_SESSION["cart_message"] =
        "Something went wrong. Please try again.";
}

// Return to product catalogue.
// Temporary cart debugging.


// Return to product catalogue.
header("Location: ../index.php#products");
exit;