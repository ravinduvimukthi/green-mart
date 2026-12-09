
<?php

session_start();

require_once __DIR__ . "/../../includes/database.php";

// Protect admin page.
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Generate CSRF token.
if (empty($_SESSION["admin_product_token"])) {
    $_SESSION["admin_product_token"] = bin2hex(random_bytes(32));
}

$errors = [];
$name = "";
$categoryId = "";
$description = "";
$price = "";
$stockQuantity = "";
$isActive = "1";

// Load active categories.
try {
    $categoryStmt = $pdo->query(
        "SELECT id, name FROM categories
         WHERE is_active = 1
         ORDER BY name ASC"
    );

    $categories = $categoryStmt->fetchAll();

} catch (PDOException $e) {
    error_log($e->getMessage());
    $categories = [];
    $errors[] = "Unable to load product categories.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $categoryId = $_POST["category_id"] ?? "";
    $description = trim($_POST["description"] ?? "");
    $price = trim($_POST["price"] ?? "");
    $stockQuantity = trim($_POST["stock_quantity"] ?? "");
    $isActive = $_POST["is_active"] ?? "1";

    // Validate CSRF token.
    $submittedToken = $_POST["csrf_token"] ?? "";
    $sessionToken = $_SESSION["admin_product_token"] ?? "";

    if (
        $sessionToken === "" ||
        !hash_equals($sessionToken, $submittedToken)
    ) {
        $errors[] = "Invalid request. Please refresh the page.";
    }

    // Validate product name.
    if ($name === "" || strlen($name) > 150) {
        $errors[] = "Product name is required and must not exceed 150 characters.";
    }

    // Validate category.
    $validCategory = false;

    foreach ($categories as $category) {
        if ((string) $category["id"] === (string) $categoryId) {
            $validCategory = true;
            break;
        }
    }

    if (!$validCategory) {
        $errors[] = "Please select a valid category.";
    }

    // Validate description.
    if (strlen($description) > 5000) {
        $errors[] = "Description is too long.";
    }

    // Validate price.
    if (
        $price === "" ||
        !is_numeric($price) ||
        !is_finite((float) $price) ||
        (float) $price < 0 ||
        (float) $price > 99999999.99
    ) {
        $errors[] = "Enter a valid product price.";
    }

    // Validate stock.
    $stockValue = filter_var(
        $stockQuantity,
        FILTER_VALIDATE_INT
    );

    if (
        $stockValue === false ||
        $stockValue < 0
    ) {
        $errors[] = "Enter a valid stock quantity.";
    }

    // Validate active status.
    if (!in_array($isActive, ["0", "1"], true)) {
        $errors[] = "Invalid product status.";
    }

    // Validate image upload.
    $imagePath = null;

    if (
        isset($_FILES["image"]) &&
        $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES["image"];

        if ($file["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "Image upload failed.";
        } elseif ($file["size"] > 2 * 1024 * 1024) {
            $errors[] = "Image size must not exceed 2 MB.";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file["tmp_name"]);

            $allowedTypes = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (
                !isset($allowedTypes[$mimeType]) ||
                @getimagesize($file["tmp_name"]) === false
            ) {
                $errors[] = "Only valid JPG, PNG and WebP images are allowed.";
            } else {
                $extension = $allowedTypes[$mimeType];

                $imageDirectory = __DIR__ . "/../../assets/images";

                if (!is_dir($imageDirectory)) {
                    $errors[] = "Product image directory does not exist.";
                } elseif (!is_writable($imageDirectory)) {
                    $errors[] = "Product image directory is not writable.";
                } else {
                    $imageFilename = bin2hex(random_bytes(16))
                        . "." . $extension;

                    $imagePath = "assets/images/" . $imageFilename;
                }
            }
        }
    }

    // Insert product when validation succeeds.
    if (empty($errors)) {

        try {
            // Generate a URL-friendly unique slug.
            $baseSlug = strtolower($name);
            $baseSlug = preg_replace("/[^a-z0-9]+/i", "-", $baseSlug);
            $baseSlug = trim($baseSlug, "-");

            if ($baseSlug === "") {
                $baseSlug = "product";
            }

            $slug = $baseSlug;
            $counter = 1;

            $slugStmt = $pdo->prepare(
                "SELECT id FROM products WHERE slug = :slug LIMIT 1"
            );

            while (true) {
                $slugStmt->execute([":slug" => $slug]);

                if (!$slugStmt->fetch()) {
                    break;
                }

                $slug = $baseSlug . "-" . $counter;
                $counter++;
            }

            // Move uploaded image before inserting its path.
            if ($imagePath !== null) {
                $destination = __DIR__ . "/../../" . $imagePath;

                if (!move_uploaded_file(
                    $_FILES["image"]["tmp_name"],
                    $destination
                )) {
                    throw new RuntimeException(
                        "Unable to save the uploaded image."
                    );
                }
            }

            $insertStmt = $pdo->prepare("
                INSERT INTO products (
                    category_id,
                    name,
                    slug,
                    description,
                    price,
                    stock_quantity,
                    image,
                    is_active
                ) VALUES (
                    :category_id,
                    :name,
                    :slug,
                    :description,
                    :price,
                    :stock_quantity,
                    :image,
                    :is_active
                )
            ");

            $insertStmt->execute([
                ":category_id" => (int) $categoryId,
                ":name" => $name,
                ":slug" => $slug,
                ":description" => $description !== ""
                    ? $description
                    : null,
                ":price" => number_format((float) $price, 2, ".", ""),
                ":stock_quantity" => $stockValue,
                ":image" => $imagePath,
                ":is_active" => (int) $isActive
            ]);

            // Prevent resubmission.
            unset($_SESSION["admin_product_token"]);

            header("Location: index.php?success=created");
            exit;

        } catch (Throwable $e) {
            error_log($e->getMessage());

            // Remove uploaded image if database insertion failed.
            if (
                $imagePath !== null &&
                is_file(__DIR__ . "/../../" . $imagePath)
            ) {
                unlink(__DIR__ . "/../../" . $imagePath);
            }

            $errors[] = "Unable to create product. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Product | Green Mart</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="../../assets/css/admin.css">
</head>

<body>

<header class="site-header">
    <nav class="navbar container">

        <a href="../dashboard.php" class="logo">
            Green Mart<span>.</span>
        </a>

        <div class="nav-actions">
            <a href="index.php" class="btn">Back to Products</a>
        </div>

    </nav>
</header>

<main class="content-section container">

    <div class="section-heading">
        <p class="eyebrow">PRODUCT MANAGEMENT</p>
        <h1>Add New Product</h1>
        <p>Add a new grocery product to your Green Mart store.</p>
    </div>

    <div class="admin-form-card">

        <?php if (!empty($errors)): ?>
            <div class="auth-message" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li>
                            <?php echo htmlspecialchars(
                                $error,
                                ENT_QUOTES,
                                "UTF-8"
                            ); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(
                    $_SESSION["admin_product_token"],
                    ENT_QUOTES,
                    "UTF-8"
                ); ?>"
            >

            <div class="admin-form-group">
                <label for="name">Product Name *</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    maxlength="150"
                    value="<?php echo htmlspecialchars(
                        $name,
                        ENT_QUOTES,
                        "UTF-8"
                    ); ?>"
                    placeholder="Enter product name"
                    required
                >
            </div>

            <div class="admin-form-group">
                <label for="category_id">Category *</label>

                <select id="category_id" name="category_id" required>
                    <option value="">Select a category</option>

                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?php echo (int) $category["id"]; ?>"
                            <?php echo (string) $categoryId === (string) $category["id"] ? "selected" : ""; ?>
                        >
                            <?php echo htmlspecialchars(
                                $category["name"],
                                ENT_QUOTES,
                                "UTF-8"
                            ); ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="admin-form-group">
                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="5000"
                    placeholder="Enter product description"
                ><?php echo htmlspecialchars(
                    $description,
                    ENT_QUOTES,
                    "UTF-8"
                ); ?></textarea>
            </div>

            <div class="admin-form-row">

                <div class="admin-form-group">
                    <label for="price">Price (LKR) *</label>

                    <input
                        type="number"
                        id="price"
                        name="price"
                        min="0"
                        max="99999999.99"
                        step="0.01"
                        value="<?php echo htmlspecialchars(
                            $price,
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>"
                        placeholder="450.00"
                        required
                    >
                </div>

                <div class="admin-form-group">
                    <label for="stock_quantity">Stock Quantity *</label>

                    <input
                        type="number"
                        id="stock_quantity"
                        name="stock_quantity"
                        min="0"
                        step="1"
                        value="<?php echo htmlspecialchars(
                            $stockQuantity,
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>"
                        placeholder="100"
                        required
                    >
                </div>

            </div>

            <div class="admin-form-group">
                <label for="image">Product Image</label>

                <input
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small>JPG, PNG or WebP. Maximum size: 2 MB.</small>
            </div>

            <div class="admin-form-group">
                <label for="is_active">Product Status</label>

                <select id="is_active" name="is_active">
                    <option value="1" <?php echo $isActive === "1" ? "selected" : ""; ?>>
                        Active
                    </option>

                    <option value="0" <?php echo $isActive === "0" ? "selected" : ""; ?>>
                        Inactive
                    </option>
                </select>
            </div>

            <div class="admin-form-actions">

                <button type="submit" class="btn">
                    Save Product
                </button>

                <a href="index.php" class="admin-cancel-link">
                    Cancel
                </a>

            </div>

        </form>

    </div>

</main>

</body>
</html>
