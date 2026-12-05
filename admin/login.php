
<?php

session_start();

require_once __DIR__ . "/../includes/database.php";

// Redirect authenticated administrators.
if (
    isset($_SESSION["user_id"]) &&
    ($_SESSION["user_role"] ?? "") === "admin"
) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$email = "";

// Generate CSRF token.
if (empty($_SESSION["admin_login_token"])) {
    $_SESSION["admin_login_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (
        !hash_equals(
            $_SESSION["admin_login_token"],
            $csrfToken
        )
    ) {
        $error = "Invalid request. Please refresh the page.";
    } elseif ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } else {

        $sql = "SELECT id, name, email, password, role
                FROM users
                WHERE email = :email
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([":email" => $email]);

        $user = $stmt->fetch();

        if (
            $user &&
            $user["role"] === "admin" &&
            password_verify($password, $user["password"])
        ) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["name"];
            $_SESSION["user_role"] = $user["role"];

            unset($_SESSION["admin_login_token"]);

            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Invalid admin email or password.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Green Mart</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body class="auth-page">

    <div class="auth-container">

        <a href="../index.php" class="logo auth-brand">
            Green Mart<span>.</span>
        </a>

        <div class="auth-card">

            <h1>Admin Login</h1>

            <p class="auth-description">
                Sign in to access the Green Mart administration panel.
            </p>

            <?php if ($error !== ""): ?>
                <div class="auth-message">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="auth-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION["admin_login_token"], ENT_QUOTES, "UTF-8"); ?>"
                >

                <div>
                    <label for="email">Admin Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?php echo htmlspecialchars($email, ENT_QUOTES, "UTF-8"); ?>"
                        placeholder="Enter admin email"
                        required
                    >
                </div>

                <div>
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter admin password"
                        required
                    >
                </div>

                <button type="submit" class="btn">
                    Login to Admin Panel
                </button>

            </form>

            <p class="auth-footer">
                <a href="../index.php">Back to Green Mart</a>
            </p>

        </div>

    </div>

</body>

</html>
