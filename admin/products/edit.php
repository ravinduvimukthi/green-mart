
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

// Validate product ID.
$productId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$productId || $productId < 1) {
    header("Location: index.php");
    exit;
}

// Generate CSRF token.
if (empty($_SESSION["admin_product_token"])) {
    $_SESSION["admin_product_token"] = bin2hex(random_bytes(32));
}

$errors = [];

// Load product.
try {
    $stmt = $pdo->prepare("
        SELECT *
        FROM products
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute([":id" => $productId]);
    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        exit("Product not found.");
    }

    // Load active categories, including the current category
    // even if it has since been deactivated.
    $categoryStmt = $pdo->prepare("
        SELECT id, name
        FROM categories
        WHERE is_active = 1 OR id = :category_id
        ORDER BY name ASC
    ");

    $categoryStmt->execute([
        ":category_id" => $product["category_id"]
    ]);

    $categories = $categoryStmt->fetchAll();

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Unable to load product information.");
}

// Populate form values.
$name = $product["name"];
$categoryId = (string) $product["category_id"];
$description = $product["description"] ?? "";
$price = (string) $product["price"];
$stockQuantity = (string) $product["stock_quantity"];
$isActive = (string) $product["is_active"];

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

    // Validate name.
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

    if ($stockValue === false || $stockValue < 0) {
        $errors[] = "Enter a valid stock quantity.";
    }

    // Validate status.
    if (!in_array($isActive, ["0", "1"], true)) {
        $errors[] = "Invalid product status.";
    }

    // Keep existing image unless a new image is uploaded.
    $newImagePath = $product["image"];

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
                $imageDirectory = __DIR__ . "/../../assets/images";

                if (!is_dir($imageDirectory) || !is_writable($imageDirectory)) {
                    $errors[] = "Product image directory is not writable.";
                } else {
                    $newFilename = bin2hex(random_bytes(16))
                        . "." . $allowedTypes[$mimeType];

                    $newImagePath = "assets/images/" . $newFilename;
                }
            }
        }
    }

    if (empty($errors)) {

        $uploadedImage = false;
        $newImageFullPath = null;

        try {
            // Generate unique slug, excluding this product.
            $baseSlug = strtolower($name);
            $baseSlug = preg_replace("/[^a-z0-9]+/i", "-", $baseSlug);
            $baseSlug = trim($baseSlug, "-");

            if ($baseSlug === "") {
                $baseSlug = "product";
            }

            $slug = $baseSlug;
            $counter = 1;

            $slugStmt = $pdo->prepare("
                SELECT id
                FROM products
                WHERE slug = :slug AND id != :id
                LIMIT 1
            ");

            while (true) {
                $slugStmt->execute([
                    ":slug" => $slug,
                    ":id" => $productId
                ]);

                if (!$slugStmt->fetch()) {
                    break;
                }

                $slug = $baseSlug . "-" . $counter;
                $counter++;
            }

            // Move replacement image if provided.
            if (
                isset($_FILES["image"]) &&
                $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {
                $newImageFullPath = __DIR__ . "/../../" . $newImagePath;

                if (!move_uploaded_file(
                    $_FILES["image"]["tmp_name"],
                    $newImageFullPath
                )) {
                    throw new RuntimeException(
                        "Unable to save the new image."
                    );
                }

                $uploadedImage = true;
            }

            $updateStmt = $pdo->prepare("
                UPDATE products
                SET
                    category_id = :category_id,
                    name = :name,
                    slug = :slug,
                    description = :description,
                    price = :price,
                    stock_quantity = :stock_quantity,
                    image = :image,
                    is_active = :is_active
                WHERE id = :id
            ");

            $updateStmt->execute([
                ":category_id" => (int) $categoryId,
                ":name" => $name,
                ":slug" => $slug,
                ":description" => $description !== ""
                    ? $description
                    : null,
                ":price" => number_format((float) $price, 2, ".", ""),
                ":stock_quantity" => $stockValue,
                ":image" => $newImagePath,
                ":is_active" => (int) $isActive,
                ":id" => $productId
            ]);

            // Delete old uploaded image only after successful update.
            if (
                $uploadedImage &&
                !empty($product["image"]) &&
                strpos($product["image"], "assets/images/") === 0
            ) {
                $oldImage = realpath(
                    __DIR__ . "/../../" . $product["image"]
                );

                $imageDirectory = realpath(
                    __DIR__ . "/../../assets/images"
                );

                if (
                    $oldImage !== false &&
                    $imageDirectory !== false &&
                    strpos(
                        $oldImage,
                        $imageDirectory . DIRECTORY_SEPARATOR
                    ) === 0 &&
                    is_file($oldImage)
                ) {
                    unlink($oldImage);
                }
            }

            unset($_SESSION["admin_product_token"]);

            header("Location: index.php?success=updated");
            exit;

        } catch (Throwable $e) {
            error_log($e->getMessage());

            if (
                $uploadedImage &&
                $newImageFullPath !== null &&
                is_file($newImageFullPath)
            ) {
                unlink($newImageFullPath);
            }

            $errors[] = "Unable to update product. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Product | Green Mart</title>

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
        <h1>Edit Product</h1>
        <p>Update your grocery product information.</p>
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
                        required
                    >
                </div>

            </div>

            <div class="admin-form-group">
                <label>Current Product Image</label>

                <?php if (!empty($product["image"])): ?>
                    <img
                        src="../../<?php echo htmlspecialchars(
                            $product["image"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>"
                        alt="Current product image"
                        style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;"
                    >
                <?php else: ?>
                    <p>No product image uploaded.</p>
                <?php endif; ?>
            </div>

            <div class="admin-form-group">
                <label for="image">Replace Product Image (Optional)</label>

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
                    Update Product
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
