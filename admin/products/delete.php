
<?php

session_start();

require_once __DIR__ . "/../../includes/database.php";

// Only authenticated administrators can delete products.
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Only accept POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// Verify CSRF token.
$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = $_SESSION["admin_delete_token"] ?? "";

if (
    $sessionToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit("Invalid request. Please refresh the page.");
}

// Validate product ID.
$productId = filter_var(
    $_POST["id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$productId || $productId < 1) {
    header("Location: index.php");
    exit;
}

try {

    // Check whether the product exists.
    $checkStmt = $pdo->prepare("
        SELECT id
        FROM products
        WHERE id = :id
        LIMIT 1
    ");

    $checkStmt->execute([
        ":id" => $productId
    ]);

    if (!$checkStmt->fetch()) {
        header("Location: index.php?error=not_found");
        exit;
    }

    // Delete product from database.
    $deleteStmt = $pdo->prepare("
        DELETE FROM products
        WHERE id = :id
    ");

    $deleteStmt->execute([
        ":id" => $productId
    ]);

    header("Location: index.php?success=deleted");
    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);
    exit("Unable to delete product. Please try again.");

}

?>
