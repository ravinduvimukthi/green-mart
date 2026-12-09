
<?php

session_start();

// Only accept POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

// Verify CSRF token.
$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = $_SESSION["customer_logout_token"] ?? "";

if (
    $sessionToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit("Invalid logout request.");
}

// Verify customer session.
if (($_SESSION["user_role"] ?? "") !== "customer") {
    http_response_code(403);
    exit("Unauthorized request.");
}

// Clear session data.
$_SESSION = [];

// Remove session cookie.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session.
session_destroy();

// Redirect to customer login.
header("Location: login.php");
exit;