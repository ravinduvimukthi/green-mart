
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

// Validate quantity.
$quantity = filter_input(
    INPUT_POST,
    "quantity",
    FILTER_VALIDATE_INT
);

if (!$productId || $productId < 1 || $quantity === false || $quantity === null || $quantity < 1) {
    $_SESSION["cart_message"] = "Invalid product or quantity.";
    header("Location: index.php");
    exit;
}

// Check whether the product exists and is available.
require_once __DIR__ . "/../includes/database.php";

try {

    $stmt = $pdo->prepare("
        SELECT products.stock_quantity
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
        unset($_SESSION["cart"][$productId]);

        $_SESSION["cart_message"] =
            "This product is no longer available.";

        header("Location: index.php");
        exit;
    }

    $availableStock = (int) $product["stock_quantity"];

    if ($quantity > $availableStock) {
        $_SESSION["cart_message"] =
            "Only " . $availableStock . " items are available.";

        header("Location: index.php");
        exit;
    }

    // Update cart quantity.
    $_SESSION["cart"][$productId] = $quantity;

    $_SESSION["cart_message"] =
        "Cart quantity updated successfully.";

} catch (PDOException $e) {

    error_log($e->getMessage());

    $_SESSION["cart_message"] =
        "Unable to update your cart. Please try again.";
}

header("Location: index.php");
exit;
