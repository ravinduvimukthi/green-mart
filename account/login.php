
<?php

session_start();

// Generate CSRF token.
if (empty($_SESSION["customer_login_token"])) {
    $_SESSION["customer_login_token"] = bin2hex(random_bytes(32));
}

// Database connection.
require_once __DIR__ . "/../includes/database.php";

$error = "";
$email = "";

// Handle login form submission.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validate CSRF token.
    $submittedToken = $_POST["csrf_token"] ?? "";
    $sessionToken = $_SESSION["customer_login_token"] ?? "";

    if (
        $sessionToken === "" ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        http_response_code(403);
        exit("Invalid login request.");
    }

    // Get form values.
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $error = "Please enter your email and password.";

    } else {

        // Find customer by email.
        $sql = "SELECT id, name, email, password, role
                FROM users
                WHERE email = :email
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ":email" => $email
        ]);

        $user = $stmt->fetch();

        // Verify customer credentials.
        if (
            $user &&
            $user["role"] === "customer" &&
            password_verify($password, $user["password"])
        ) {

            // Regenerate session ID after successful login.
            session_regenerate_id(true);

            // Store customer information.
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["name"];
            $_SESSION["user_role"] = $user["role"];

            // Remove login CSRF token.
            unset($_SESSION["customer_login_token"]);

            // Redirect to customer dashboard.
            header("Location: dashboard.php");
            exit;

        } else {

            $error = "Invalid email or password.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Customer Login | Green Mart</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body class="auth-page">

    <div class="auth-container">

        <a href="../index.php" class="logo auth-brand">
            Green Mart<span>.</span>
        </a>

        <div class="auth-card">

            <h1>Welcome Back!</h1>

            <p class="auth-description">
                Login to your Green Mart account.
            </p>

            <?php if ($error !== ""): ?>
                <div class="auth-message">
                    <?php
                    echo htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php
                    echo htmlspecialchars(
                        $_SESSION["customer_login_token"],
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>"
                >

                <div>
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?php
                        echo htmlspecialchars(
                            $email,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>"
                        placeholder="Enter your email"
                        required
                    >
                </div>

                <div>
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >
                </div>

                <button type="submit" class="btn">
                    Login
                </button>

            </form>

            <p class="auth-footer">
                Don't have an account?
                <a href="register.php">Create an account</a>
            </p>

        </div>

    </div>

</body>
</html>
