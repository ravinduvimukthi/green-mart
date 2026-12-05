
<?php

session_start();

// Only accept POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

// Verify CSRF token.
$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = $_SESSION["admin_logout_token"] ?? "";

if (
    $sessionToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit("Invalid logout request.");
}

// Verify administrator session.
if (($_SESSION["user_role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Unauthorized request.");
}

// Clear session data.
$_SESSION = [];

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
// Destroy the session.
session_destroy();

// Redirect to admin login.
header("Location: login.php");
exit;

?>
