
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
    header("Location: index.php");
    exit;
}

// Remove product from session cart.
if (isset($_SESSION["cart"][$productId])) {

    unset($_SESSION["cart"][$productId]);

    $_SESSION["cart_message"] =
        "Product removed from your cart.";

} else {

    $_SESSION["cart_message"] =
        "Product was not found in your cart.";
}

header("Location: index.php");
exit;
