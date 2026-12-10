<?php

/* =========================================================
   GLOWCARE ADMIN — EDIT PRODUCT
   Gallery in left column, Variants in right column
========================================================= */

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page = "products";
$pageTitle = "Edit Product";

require_once "../php/db.php";
require_once "../includes/helpers.php";


/* =========================================================
   CSRF HELPERS
========================================================= */

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf_token'];
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

function admin_verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['admin_csrf_token']) ||
        !hash_equals($_SESSION['admin_csrf_token'], $token)
    ) {
        http_response_code(403);
        die('CSRF token validation failed. Please refresh the page.');
    }
}


/* =========================================================
   HELPERS
========================================================= */

function cleanText($value)
{
    return trim((string) $value);
}

function isAllowedImage($extension)
{
    return in_array(
        strtolower($extension),
        ['jpg', 'jpeg', 'png', 'webp'],
        true
    );
}

function colorToHexEdit(string $name): string
{
    $name = strtolower(trim($name));

    $map = [
        'fair' => '#fce4d6', 'fair rosy' => '#f8d3c8',
        'light' => '#f5d4c0', 'light-medium' => '#e8b895',
        'medium' => '#d4a373', 'medium-tan' => '#b78b5f',
        'tan' => '#a47148', 'deep' => '#7d4e32',
        'dark' => '#5b3a24', 'rich' => '#3d2418',
        'beige' => '#e8d8c0', 'nude' => '#e3c1a5',
        'rose' => '#e6a1a1', 'pink' => '#e9a5b3',
        'peach' => '#f4b393', 'coral' => '#ef7b6b',
        'red' => '#c92b27', 'berry' => '#8e2c4e',
        'plum' => '#7b3f6b', 'mauve' => '#b36d8b',
        'brown' => '#8b5e3c', 'chocolate' => '#5c3a21',
        'black' => '#1a1a1a', 'white' => '#ffffff',
        'ivory' => '#f4efe6', 'gold' => '#c9a227',
        'bronze' => '#a97142', 'green' => '#2e7d32',
        'mint' => '#b2e0c2', 'olive' => '#6b7f3a',
    ];

    if (isset($map[$name])) return $map[$name];

    foreach ($map as $key => $hex) {
        if (str_contains($name, $key)) return $hex;
    }

    return '#e5e5e5';
}

function jsonResponse(array $data): void
{
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}


/* =========================================================
   PRODUCT ID
========================================================= */

$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($product_id <= 0) {
    header("Location: products.php");
    exit();
}


/* =========================================================
   =========================================================
   AJAX ENDPOINTS (must run BEFORE any HTML output)
   =========================================================
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_action'])) {

    $action = $_POST['form_action'];

    /* ------------------- ADD VARIANT ------------------- */

    if ($action === 'add_variant') {

        admin_verify_csrf();

        $v_color    = trim($_POST['variant_color'] ?? '');
        $v_size     = trim($_POST['variant_size'] ?? '');
        $v_sku      = trim($_POST['variant_sku'] ?? '');
        $v_price    = (float) ($_POST['variant_price'] ?? 0);
        $v_discount = (float) ($_POST['variant_discount'] ?? 0);
        $v_stock    = (int) ($_POST['variant_stock'] ?? 0);
        $v_low      = (int) ($_POST['variant_low_stock'] ?? 5);

        if ($v_color === '' && $v_size === '') {
            jsonResponse(['success' => false, 'message' => 'Enter at least a color or size.']);
        }

        if ($v_price < 0) $v_price = 0;
        if ($v_discount < 0) $v_discount = 0;
        if ($v_discount > 100) $v_discount = 100;
        if ($v_stock < 0) $v_stock = 0;
        if ($v_low < 1) $v_low = 5;

        $insertStmt = mysqli_prepare(
            $conn,
            "INSERT INTO product_variants
                (product_id, sku, size, color, price, discount, stock, low_stock, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Active', NOW())"
        );

        if (!$insertStmt) {
            jsonResponse(['success' => false, 'message' => 'DB prepare failed.']);
        }

        mysqli_stmt_bind_param(
            $insertStmt,
            'isssddii',
            $product_id,
            $v_sku,
            $v_size,
            $v_color,
            $v_price,
            $v_discount,
            $v_stock,
            $v_low
        );

        if (!mysqli_stmt_execute($insertStmt)) {
            $err = mysqli_stmt_error($insertStmt);
            mysqli_stmt_close($insertStmt);
            jsonResponse(['success' => false, 'message' => 'Insert failed: ' . $err]);
        }

        $newId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($insertStmt);

        jsonResponse(['success' => true, 'id' => $newId, 'message' => 'Variant added.']);
    }


    /* ------------------- UPDATE VARIANT ------------------- */

    if ($action === 'update_variant') {

        admin_verify_csrf();

        $v_id       = (int) ($_POST['variant_id'] ?? 0);
        $v_color    = trim($_POST['variant_color'] ?? '');
        $v_size     = trim($_POST['variant_size'] ?? '');
        $v_sku      = trim($_POST['variant_sku'] ?? '');
        $v_price    = (float) ($_POST['variant_price'] ?? 0);
        $v_discount = (float) ($_POST['variant_discount'] ?? 0);
        $v_stock    = (int) ($_POST['variant_stock'] ?? 0);
        $v_low      = (int) ($_POST['variant_low_stock'] ?? 5);

        if ($v_id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid variant ID.']);
        }

        if ($v_price < 0) $v_price = 0;
        if ($v_discount < 0) $v_discount = 0;
        if ($v_discount > 100) $v_discount = 100;
        if ($v_stock < 0) $v_stock = 0;
        if ($v_low < 1) $v_low = 5;

        $upd = mysqli_prepare(
            $conn,
            "UPDATE product_variants
             SET sku = ?, size = ?, color = ?, price = ?, discount = ?, stock = ?, low_stock = ?
             WHERE id = ? AND product_id = ?"
        );

        if (!$upd) {
            jsonResponse(['success' => false, 'message' => 'DB prepare failed.']);
        }

        mysqli_stmt_bind_param(
            $upd,
            'sssddiiii',
            $v_sku,
            $v_size,
            $v_color,
            $v_price,
            $v_discount,
            $v_stock,
            $v_low,
            $v_id,
            $product_id
        );

        if (!mysqli_stmt_execute($upd)) {
            $err = mysqli_stmt_error($upd);
            mysqli_stmt_close($upd);
            jsonResponse(['success' => false, 'message' => 'Update failed: ' . $err]);
        }

        mysqli_stmt_close($upd);

        jsonResponse(['success' => true, 'message' => 'Variant updated.']);
    }


    /* ------------------- DELETE VARIANT ------------------- */

    if ($action === 'delete_variant') {

        admin_verify_csrf();

        $v_id = (int) ($_POST['variant_id'] ?? 0);

        if ($v_id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid variant ID.']);
        }

        $check = mysqli_prepare($conn, "SELECT id FROM product_variants WHERE id = ? AND product_id = ? LIMIT 1");

        if (!$check) {
            jsonResponse(['success' => false, 'message' => 'DB error.']);
        }

        mysqli_stmt_bind_param($check, 'ii', $v_id, $product_id);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        $exists = mysqli_stmt_num_rows($check) > 0;
        mysqli_stmt_close($check);

        if (!$exists) {
            jsonResponse(['success' => false, 'message' => 'Variant not found.']);
        }

        mysqli_begin_transaction($conn);

        try {
            $imgDel = mysqli_prepare($conn, "DELETE FROM variant_images WHERE variant_id = ?");
            if ($imgDel) {
                mysqli_stmt_bind_param($imgDel, 'i', $v_id);
                mysqli_stmt_execute($imgDel);
                mysqli_stmt_close($imgDel);
            }

            $vDel = mysqli_prepare($conn, "DELETE FROM product_variants WHERE id = ? AND product_id = ?");
            if (!$vDel) throw new Exception('Prepare failed');
            mysqli_stmt_bind_param($vDel, 'ii', $v_id, $product_id);
            mysqli_stmt_execute($vDel);
            mysqli_stmt_close($vDel);

            mysqli_commit($conn);
            jsonResponse(['success' => true, 'message' => 'Variant deleted.']);

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            jsonResponse(['success' => false, 'message' => 'Delete failed.']);
        }
    }


    /* ------------------- ADD GALLERY IMAGE ------------------- */

    if ($action === 'add_gallery_image') {

        admin_verify_csrf();

        if (!isset($_FILES['gallery_image']) || $_FILES['gallery_image']['error'] === UPLOAD_ERR_NO_FILE) {
            jsonResponse(['success' => false, 'message' => 'No file uploaded.']);
        }

        $file = $_FILES['gallery_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            jsonResponse(['success' => false, 'message' => 'Upload error.']);
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            jsonResponse(['success' => false, 'message' => 'Max 2 MB.']);
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!isAllowedImage($extension)) {
            jsonResponse(['success' => false, 'message' => 'Invalid file type.']);
        }

        if (@getimagesize($file['tmp_name']) === false) {
            jsonResponse(['success' => false, 'message' => 'Not a valid image.']);
        }

        $newName = 'gallery_' . time() . '_' . bin2hex(random_bytes(5)) . '.' . $extension;
        $dir     = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images';

        if (!is_dir($dir)) @mkdir($dir, 0755, true);

        $path = $dir . DIRECTORY_SEPARATOR . $newName;

        if (!move_uploaded_file($file['tmp_name'], $path)) {
            jsonResponse(['success' => false, 'message' => 'Save failed.']);
        }

        $maxStmt = mysqli_prepare($conn, "SELECT COALESCE(MAX(sort_order), -1) + 1 AS next_order FROM product_images WHERE product_id = ?");
        $nextOrder = 0;
        if ($maxStmt) {
            mysqli_stmt_bind_param($maxStmt, 'i', $product_id);
            mysqli_stmt_execute($maxStmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($maxStmt));
            $nextOrder = (int) ($row['next_order'] ?? 0);
            mysqli_stmt_close($maxStmt);
        }

        $insertStmt = mysqli_prepare($conn, "INSERT INTO product_images (product_id, image, sort_order, created_at) VALUES (?, ?, ?, NOW())");
        if (!$insertStmt) {
            @unlink($path);
            jsonResponse(['success' => false, 'message' => 'DB error.']);
        }

        mysqli_stmt_bind_param($insertStmt, 'isi', $product_id, $newName, $nextOrder);

        if (!mysqli_stmt_execute($insertStmt)) {
            mysqli_stmt_close($insertStmt);
            @unlink($path);
            jsonResponse(['success' => false, 'message' => 'Insert failed.']);
        }

        $newId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($insertStmt);

        jsonResponse(['success' => true, 'id' => $newId, 'image' => $newName]);
    }


    /* ------------------- DELETE GALLERY IMAGE ------------------- */

    if ($action === 'delete_gallery_image') {

        admin_verify_csrf();

        $img_id = (int) ($_POST['image_id'] ?? 0);

        if ($img_id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid ID.']);
        }

        $getStmt = mysqli_prepare($conn, "SELECT image FROM product_images WHERE id = ? AND product_id = ? LIMIT 1");
        if (!$getStmt) {
            jsonResponse(['success' => false, 'message' => 'DB error.']);
        }
        mysqli_stmt_bind_param($getStmt, 'ii', $img_id, $product_id);
        mysqli_stmt_execute($getStmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($getStmt));
        mysqli_stmt_close($getStmt);

        if (!$row) {
            jsonResponse(['success' => false, 'message' => 'Image not found.']);
        }

        $delStmt = mysqli_prepare($conn, "DELETE FROM product_images WHERE id = ? AND product_id = ?");
        if ($delStmt) {
            mysqli_stmt_bind_param($delStmt, 'ii', $img_id, $product_id);
            mysqli_stmt_execute($delStmt);
            mysqli_stmt_close($delStmt);
        }

        $filePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . basename($row['image']);
        if (is_file($filePath)) @unlink($filePath);

        jsonResponse(['success' => true, 'message' => 'Image deleted.']);
    }
}


/* =========================================================
   LOAD PRODUCT DATA
========================================================= */

$stmt = mysqli_prepare($conn, "SELECT * FROM products WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$result  = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$product) {
    header("Location: products.php");
    exit();
}


/* Categories */
$categories = [];
$categoryResult = mysqli_query($conn, "SELECT id, name FROM categories WHERE status = 'Active' ORDER BY name ASC");
if ($categoryResult) {
    while ($row = mysqli_fetch_assoc($categoryResult)) {
        $categories[] = $row;
    }
}


/* Gallery images */
$gallery_images = [];
$img_stmt = mysqli_prepare($conn, "SELECT id, image, sort_order FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC");
if ($img_stmt) {
    mysqli_stmt_bind_param($img_stmt, 'i', $product_id);
    mysqli_stmt_execute($img_stmt);
    $img_result = mysqli_stmt_get_result($img_stmt);
    while ($row = $img_result->fetch_assoc()) {
        $gallery_images[] = $row;
    }
    mysqli_stmt_close($img_stmt);
}


/* Variants */
$variants = [];
$v_stmt = mysqli_prepare(
    $conn,
    "SELECT id, sku, size, color, price, discount, stock, low_stock, status
     FROM product_variants WHERE product_id = ? ORDER BY id ASC"
);
if ($v_stmt) {
    mysqli_stmt_bind_param($v_stmt, 'i', $product_id);
    mysqli_stmt_execute($v_stmt);
    $v_result = mysqli_stmt_get_result($v_stmt);

    while ($row = $v_result->fetch_assoc()) {

        $vimg_stmt = mysqli_prepare(
            $conn,
            "SELECT id, image FROM variant_images WHERE variant_id = ? ORDER BY sort_order ASC, id ASC"
        );

        $variant_images = [];
        if ($vimg_stmt) {
            mysqli_stmt_bind_param($vimg_stmt, 'i', $row['id']);
            mysqli_stmt_execute($vimg_stmt);
            $vimg_result = mysqli_stmt_get_result($vimg_stmt);
            while ($img = $vimg_result->fetch_assoc()) {
                $variant_images[] = $img;
            }
            mysqli_stmt_close($vimg_stmt);
        }

        $row['images'] = $variant_images;
        $variants[]    = $row;
    }

    mysqli_stmt_close($v_stmt);
}

$variant_count = count($variants);
$has_variants  = ($variant_count > 0);


/* Current values */
$productName        = $product['name'] ?? '';
$productSKU         = $product['sku'] ?? '';
$productCategory    = isset($product['category_id']) ? (int) $product['category_id'] : 0;
$productPrice       = isset($product['price']) ? (float) $product['price'] : 0;
$productDiscount    = isset($product['discount']) ? (float) $product['discount'] : 0;
$productStock       = isset($product['stock']) ? (int) $product['stock'] : 0;
$productLowStock    = isset($product['low_stock']) ? (int) $product['low_stock'] : 5;
$productDescription = $product['description'] ?? '';
$productBenefits    = $product['benefits'] ?? '';
$productIngredients = $product['ingredients'] ?? '';
$productHowToUse    = $product['how_to_use'] ?? '';
$productStatus      = $product['status'] ?? 'Active';
$productImage       = $product['image'] ?? '';

if ($productLowStock <= 0) $productLowStock = 5;


/* Messages */
$error   = '';
$success = '';


/* =========================================================
   HANDLE MAIN PRODUCT FORM
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['form_action']) &&
    $_POST['form_action'] === 'update_product'
) {

    admin_verify_csrf();

    $productName        = cleanText($_POST['name'] ?? '');
    $productSKU         = cleanText($_POST['sku'] ?? '');
    $productCategory    = (int) ($_POST['category_id'] ?? 0);
    $productPrice       = isset($_POST['price'])      ? (float) $_POST['price']      : 0;
    $productDiscount    = isset($_POST['discount'])   ? (float) $_POST['discount']   : 0;
    $productStock       = isset($_POST['stock'])      ? (int) $_POST['stock']        : 0;
    $productLowStock    = isset($_POST['low_stock'])  ? (int) $_POST['low_stock']    : 5;
    $productDescription = $_POST['description'] ?? '';
    $productBenefits    = $_POST['benefits']    ?? '';
    $productIngredients = $_POST['ingredients'] ?? '';
    $productHowToUse    = $_POST['how_to_use']  ?? '';
    $productStatus      = cleanText($_POST['status'] ?? 'Active');

    if ($productName === '') {
        $error = "Product name is required.";
    } elseif ($productCategory <= 0) {
        $error = "Please select a category.";
    } elseif ($productPrice < 0) {
        $error = "Product price cannot be negative.";
    } elseif ($productDiscount < 0 || $productDiscount > 100) {
        $error = "Discount must be between 0% and 100%.";
    } elseif ($productStock < 0) {
        $error = "Stock cannot be negative.";
    } elseif ($productLowStock < 1) {
        $error = "Low-stock limit must be at least 1.";
    } elseif (!in_array($productStatus, ['Active', 'Inactive'], true)) {
        $error = "Invalid product status.";
    }

    $newImageName      = $productImage;
    $uploadedImagePath = '';

    if (
        $error === '' &&
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $error = "There was a problem uploading the product image.";
        } elseif ($_FILES['image']['size'] > (2 * 1024 * 1024)) {
            $error = "Product image must be 2 MB or smaller.";
        } else {

            $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if (!isAllowedImage($extension)) {
                $error = "Only JPG, JPEG, PNG and WEBP images are allowed.";
            } else {

                $imageInfo = @getimagesize($_FILES['image']['tmp_name']);

                if ($imageInfo === false) {
                    $error = "The uploaded file is not a valid image.";
                } else {

                    $newImageName =
                        'product_' . time() . '_' .
                        bin2hex(random_bytes(5)) . '.' . $extension;

                    $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images';

                    if (!is_dir($uploadDirectory)) {
                        @mkdir($uploadDirectory, 0755, true);
                    }

                    $uploadedImagePath = $uploadDirectory . DIRECTORY_SEPARATOR . $newImageName;

                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadedImagePath)) {
                        $error = "Unable to save the uploaded product image.";
                    }
                }
            }
        }
    }


    if ($error === '') {

        mysqli_begin_transaction($conn);

        try {

            $updateStmt = mysqli_prepare(
                $conn,
                "UPDATE products
                 SET name = ?, sku = ?, category_id = ?, price = ?, discount = ?,
                     stock = ?, low_stock = ?, description = ?, benefits = ?,
                     ingredients = ?, how_to_use = ?, status = ?, image = ?
                 WHERE id = ?"
            );

            if (!$updateStmt) throw new Exception("Unable to prepare product update.");

            mysqli_stmt_bind_param(
                $updateStmt,
                "ssidddissssssi",
                $productName, $productSKU, $productCategory,
                $productPrice, $productDiscount, $productStock, $productLowStock,
                $productDescription, $productBenefits, $productIngredients,
                $productHowToUse, $productStatus, $newImageName, $product_id
            );

            if (!mysqli_stmt_execute($updateStmt)) {
                throw new Exception(mysqli_stmt_error($updateStmt));
            }

            mysqli_stmt_close($updateStmt);

            mysqli_commit($conn);

            if ($uploadedImagePath !== '' && !empty($productImage)) {
                $oldImage = basename((string) $productImage);

                if ($oldImage !== '') {
                    $oldImagePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $oldImage;

                    if (is_file($oldImagePath) && realpath($oldImagePath) !== realpath($uploadedImagePath)) {
                        @unlink($oldImagePath);
                    }
                }
            }

            $productImage = $newImageName;
            $success = "Product updated successfully.";

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            if ($uploadedImagePath !== '' && is_file($uploadedImagePath)) {
                @unlink($uploadedImagePath);
            }

            $error = "Unable to update product: " . $e->getMessage();
        }
    }
}


/* Display values */
$finalPrice = $productPrice;
if ($productDiscount > 0) {
    $finalPrice = $productPrice - ($productPrice * $productDiscount / 100);
}
$finalPrice = max(0, $finalPrice);

if ($productStock <= 0) {
    $stockStatus = "Out of Stock";
    $stockClass  = "out-stock";
} elseif ($productStock <= $productLowStock) {
    $stockStatus = "Low Stock";
    $stockClass  = "low-stock";
} else {
    $stockStatus = "In Stock";
    $stockClass  = "in-stock";
}

?>
<?php include "includes/header.php"; ?>

<link rel="stylesheet" href="css/edit_product.css">

<div class="admin-layout">

    <?php include "includes/sidebar.php"; ?>

    <main class="admin-main">

        <?php include "includes/topbar.php"; ?>

        <div class="edit-product-page">

            <!-- PAGE HEADER -->
            <div class="ep-page-header">
                <div>
                    <div class="ep-breadcrumb">
                        <a href="products.php">Products</a>
                        <i class="bi bi-chevron-right"></i>
                        <span>Edit Product</span>
                    </div>
                    <h1>Edit Product</h1>
                    <p class="ep-page-subtitle">Update product information, pricing, discount, images, and variants.</p>
                </div>

                <div class="ep-header-actions">
                    <a href="products.php" class="ep-btn ep-btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Products
                    </a>
                    <a href="../product_details.php?id=<?= $product_id; ?>" target="_blank" class="ep-btn ep-btn-outline">
                        <i class="bi bi-eye"></i> View Product
                    </a>
                </div>
            </div>


            <!-- ALERTS -->
            <?php if ($error !== ''): ?>
                <div class="ep-alert ep-alert-danger">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <div><?= htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="ep-alert ep-alert-success">
                    <i class="bi bi-check-circle-fill"></i>
                    <div><?= htmlspecialchars($success); ?></div>
                </div>
            <?php endif; ?>


            <!-- MAIN PRODUCT FORM -->
            <form method="POST" enctype="multipart/form-data" class="ep-form">

                <?= admin_csrf_field(); ?>
                <input type="hidden" name="form_action" value="update_product">

                <div class="ep-form-grid">

                    <!-- =============================================
                         LEFT COLUMN
                    ============================================== -->
                    <div class="ep-form-col">

                        <!-- Product Information -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-box-seam"></i></div>
                                <div>
                                    <h2>Product Information</h2>
                                    <p>Basic information about your product.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">

                                <div class="ep-field">
                                    <label for="name">Product Name <span>*</span></label>
                                    <input type="text" id="name" name="name"
                                           value="<?= htmlspecialchars($productName); ?>"
                                           placeholder="Enter product name" required>
                                </div>

                                <div class="ep-row">
                                    <div class="ep-field">
                                        <label for="sku">SKU</label>
                                        <input type="text" id="sku" name="sku"
                                               value="<?= htmlspecialchars($productSKU); ?>"
                                               placeholder="Enter SKU">
                                    </div>
                                    <div class="ep-field">
                                        <label for="category_id">Category <span>*</span></label>
                                        <select id="category_id" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?= (int) $category['id']; ?>"
                                                    <?= $productCategory === (int) $category['id'] ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($category['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="ep-field">
                                    <label for="description">Description</label>
                                    <textarea id="description" name="description" rows="5"
                                              placeholder="Enter product description"><?= htmlspecialchars($productDescription); ?></textarea>
                                </div>

                            </div>
                        </section>

                        <!-- Pricing -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-tag"></i></div>
                                <div>
                                    <h2>Pricing</h2>
                                    <p>Set the product price and discount.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">

                                <div class="ep-row">
                                    <div class="ep-field">
                                        <label for="price">Price <span>*</span></label>
                                        <div class="ep-input-prefix">
                                            <span>NPR</span>
                                            <input type="number" id="price" name="price" min="0" step="0.01"
                                                   value="<?= htmlspecialchars(number_format($productPrice, 2, '.', '')); ?>" required>
                                        </div>
                                    </div>
                                    <div class="ep-field">
                                        <label for="discount">Discount</label>
                                        <div class="ep-input-suffix">
                                            <input type="number" id="discount" name="discount" min="0" max="100" step="0.01"
                                                   value="<?= htmlspecialchars(number_format($productDiscount, 2, '.', '')); ?>">
                                            <span>%</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="ep-price-preview">
                                    <div class="ep-price-preview-title">Final Customer Price</div>
                                    <div class="ep-price-preview-value">
                                        NPR <span id="finalPricePreview"><?= number_format($finalPrice, 2); ?></span>
                                    </div>
                                    <?php if ($productDiscount > 0): ?>
                                        <div class="ep-price-preview-discount">
                                            <span>Original: NPR <?= number_format($productPrice, 2); ?></span>
                                            <strong><?= rtrim(rtrim(number_format($productDiscount, 2), '0'), '.'); ?>% OFF</strong>
                                        </div>
                                    <?php endif; ?>
                                </div>

                            </div>
                        </section>

                        <!-- Inventory -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-boxes"></i></div>
                                <div>
                                    <h2>Inventory</h2>
                                    <p>Manage product stock and stock alerts.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">

                                <div class="ep-row">
                                    <div class="ep-field">
                                        <label for="stock">Stock Quantity <span>*</span></label>
                                        <input type="number" id="stock" name="stock" min="0" step="1"
                                               value="<?= (int) $productStock; ?>" required>
                                    </div>
                                    <div class="ep-field">
                                        <label for="low_stock">Low Stock Limit</label>
                                        <input type="number" id="low_stock" name="low_stock" min="1" step="1"
                                               value="<?= (int) $productLowStock; ?>">
                                        <small>Product is marked Low Stock when stock is at or below this limit.</small>
                                    </div>
                                </div>

                                <div class="ep-stock-preview">
                                    <div class="ep-stock-preview-left">
                                        <i class="bi bi-box"></i>
                                        <div>
                                            <strong>Current Stock Status</strong>
                                            <span id="stockStatusText"><?= htmlspecialchars($stockStatus); ?></span>
                                        </div>
                                    </div>
                                    <span id="stockStatusBadge" class="ep-stock-badge <?= htmlspecialchars($stockClass); ?>">
                                        <?= htmlspecialchars($stockStatus); ?>
                                    </span>
                                </div>

                            </div>
                        </section>

                        <!-- Product Gallery (in LEFT column) -->
                        <section class="ep-card ep-gallery-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-images"></i></div>
                                <div>
                                    <h2>Product Gallery</h2>
                                    <p>Extra images shown as thumbnails on the product page.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">

                                <div class="ep-gallery-grid" id="galleryGrid">
                                    <?php if (!empty($gallery_images)): ?>
                                        <?php foreach ($gallery_images as $img): ?>
                                            <div class="ep-gallery-item" data-image-id="<?= (int) $img['id']; ?>">
                                                <img src="../images/<?= htmlspecialchars($img['image']); ?>"
                                                     alt="Gallery image"
                                                     onerror="this.onerror=null;this.src='../images/default-product.jpg';">
                                                <button type="button"
                                                        class="ep-gallery-remove"
                                                        data-image-id="<?= (int) $img['id']; ?>"
                                                        title="Remove image">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="ep-gallery-empty" id="galleryEmpty">
                                            <i class="bi bi-images"></i>
                                            <p>No gallery images yet. Add your first one below.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <label for="gallery_upload" class="ep-gallery-upload-btn">
                                    <i class="bi bi-plus-circle"></i> Add Gallery Image
                                </label>
                                <input type="file" id="gallery_upload" accept="image/*" hidden>

                                <p class="ep-help">
                                    These images appear below the main image as clickable thumbnails.
                                    JPG/PNG/WEBP, max 2 MB each.
                                </p>

                            </div>
                        </section>

                        <!-- Product Details -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-stars"></i></div>
                                <div>
                                    <h2>Product Details</h2>
                                    <p>Info customers see on the product page.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">

                                <div class="ep-field">
                                    <label for="benefits">Benefits</label>
                                    <textarea id="benefits" name="benefits" rows="5"
                                              placeholder="Enter product benefits"><?= htmlspecialchars($productBenefits); ?></textarea>
                                </div>

                                <div class="ep-field">
                                    <label for="ingredients">Ingredients</label>
                                    <textarea id="ingredients" name="ingredients" rows="5"
                                              placeholder="Enter product ingredients"><?= htmlspecialchars($productIngredients); ?></textarea>
                                </div>

                                <div class="ep-field">
                                    <label for="how_to_use">How to Use</label>
                                    <textarea id="how_to_use" name="how_to_use" rows="5"
                                              placeholder="Explain how customers should use this product"><?= htmlspecialchars($productHowToUse); ?></textarea>
                                </div>

                            </div>
                        </section>

                    </div>


                    <!-- =============================================
                         RIGHT COLUMN
                    ============================================== -->
                    <div class="ep-form-col">

                        <!-- Main Image -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-image"></i></div>
                                <div>
                                    <h2>Main Image</h2>
                                    <p>Primary product image.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">

                                <div class="ep-image-area">
                                    <div class="ep-image-preview" id="currentImagePreview">
                                        <?php if (!empty($productImage)): ?>
                                            <img src="../images/<?= htmlspecialchars($productImage); ?>"
                                                 alt="<?= htmlspecialchars($productName); ?>"
                                                 id="imagePreview"
                                                 onerror="this.onerror=null;this.src='../images/default-product.jpg';">
                                        <?php else: ?>
                                            <div class="ep-no-image">
                                                <i class="bi bi-image"></i>
                                                <span>No image</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <label for="image" class="ep-upload-btn">
                                        <i class="bi bi-cloud-arrow-up"></i> Choose New Image
                                    </label>

                                    <input type="file" id="image" name="image"
                                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                           hidden>

                                    <p class="ep-help">JPG, JPEG, PNG or WEBP. Max 2 MB.</p>
                                </div>

                            </div>
                        </section>

                        <!-- Status -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-toggle-on"></i></div>
                                <div>
                                    <h2>Product Status</h2>
                                    <p>Control product visibility.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">
                                <div class="ep-status-options">
                                    <label class="ep-status-option <?= $productStatus === 'Active' ? 'selected' : ''; ?>">
                                        <input type="radio" name="status" value="Active"
                                               <?= $productStatus === 'Active' ? 'checked' : ''; ?>>
                                        <span class="ep-status-radio"></span>
                                        <div>
                                            <strong>Active</strong>
                                            <small>Product is visible to customers.</small>
                                        </div>
                                    </label>
                                    <label class="ep-status-option <?= $productStatus === 'Inactive' ? 'selected' : ''; ?>">
                                        <input type="radio" name="status" value="Inactive"
                                               <?= $productStatus === 'Inactive' ? 'checked' : ''; ?>>
                                        <span class="ep-status-radio"></span>
                                        <div>
                                            <strong>Inactive</strong>
                                            <small>Product is hidden from customers.</small>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </section>

                        <!-- Summary -->
                        <section class="ep-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-info-circle"></i></div>
                                <div>
                                    <h2>Product Summary</h2>
                                    <p>Current product information.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">
                                <div class="ep-summary-row">
                                    <span>Product ID</span>
                                    <strong>#<?= $product_id; ?></strong>
                                </div>
                                <div class="ep-summary-row">
                                    <span>Type</span>
                                    <strong><?= $has_variants ? 'Variant Product (' . $variant_count . ')' : 'Simple Product'; ?></strong>
                                </div>
                                <div class="ep-summary-row">
                                    <span>Price</span>
                                    <strong id="summaryPrice">NPR <?= number_format($finalPrice, 2); ?></strong>
                                </div>
                                <div class="ep-summary-row">
                                    <span>Stock</span>
                                    <strong id="summaryStock"><?= (int) $productStock; ?></strong>
                                </div>
                                <div class="ep-summary-row">
                                    <span>Status</span>
                                    <strong><?= htmlspecialchars($productStatus); ?></strong>
                                </div>
                            </div>
                        </section>

                        <!-- Product Variants (in RIGHT column) -->
                        <section class="ep-card ep-variants-card">
                            <div class="ep-card-header">
                                <div class="ep-card-icon"><i class="bi bi-palette"></i></div>
                                <div>
                                    <h2>Product Variants</h2>
                                    <p>Colors, sizes, and variant-specific prices.</p>
                                </div>
                            </div>
                            <div class="ep-card-body">

                                <div class="ep-variants-list" id="variantsList">
                                    <?php if (!empty($variants)): ?>
                                        <?php foreach ($variants as $v): ?>
                                            <div class="ep-variant-item" data-variant-id="<?= (int) $v['id']; ?>">

                                                <div class="ep-variant-header">
                                                    <div class="ep-variant-swatch"
                                                         style="background: <?= htmlspecialchars(colorToHexEdit($v['color'])); ?>;"
                                                         title="<?= htmlspecialchars($v['color']); ?>"></div>

                                                    <strong><?= htmlspecialchars($v['color'] ?: '—'); ?></strong>

                                                    <?php if ($v['size']): ?>
                                                        <span class="ep-variant-pill"><?= htmlspecialchars($v['size']); ?></span>
                                                    <?php endif; ?>

                                                    <button type="button"
                                                            class="ep-variant-delete"
                                                            data-variant-id="<?= (int) $v['id']; ?>"
                                                            title="Delete variant">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </div>

                                                <div class="ep-variant-fields">
                                                    <input type="text" class="v-color" value="<?= htmlspecialchars($v['color']); ?>" placeholder="Color">
                                                    <input type="text" class="v-size" value="<?= htmlspecialchars($v['size']); ?>" placeholder="Size">
                                                    <input type="text" class="v-sku" value="<?= htmlspecialchars($v['sku']); ?>" placeholder="SKU">
                                                    <input type="number" class="v-price" value="<?= htmlspecialchars(number_format((float)$v['price'], 2, '.', '')); ?>" placeholder="Price" step="0.01" min="0">
                                                    <input type="number" class="v-discount" value="<?= htmlspecialchars(number_format((float)$v['discount'], 2, '.', '')); ?>" placeholder="Disc %" step="0.01" min="0" max="100">
                                                    <input type="number" class="v-stock" value="<?= (int) $v['stock']; ?>" placeholder="Stock" step="1" min="0">
                                                    <input type="number" class="v-low" value="<?= (int) $v['low_stock']; ?>" placeholder="Low" step="1" min="1">
                                                </div>

                                                <div class="ep-variant-actions">
                                                    <button type="button"
                                                            class="ep-btn ep-btn-sm ep-btn-save-variant variant-save"
                                                            data-variant-id="<?= (int) $v['id']; ?>">
                                                        <i class="bi bi-check2"></i> Save
                                                    </button>
                                                </div>

                                                <?php if (!empty($v['images'])): ?>
                                                    <div class="ep-variant-images">
                                                        <?php foreach ($v['images'] as $vimg): ?>
                                                            <img src="../images/<?= htmlspecialchars($vimg['image']); ?>"
                                                                 alt="Variant image"
                                                                 onerror="this.onerror=null;this.src='../images/default-product.jpg';">
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>

                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="ep-variants-empty" id="variantsEmpty">
                                            <i class="bi bi-palette"></i>
                                            <p>No variants yet. Add your first color or size below.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>


                                <!-- Add New Variant -->
                                <div class="ep-add-variant">
                                    <h3>Add New Variant</h3>

                                    <div class="ep-add-variant-grid">

                                        <div class="ep-av-field">
                                            <label for="new_v_color">Color</label>
                                            <input type="text" id="new_v_color" placeholder="e.g. Rose">
                                        </div>

                                        <div class="ep-av-field">
                                            <label for="new_v_size">Size</label>
                                            <input type="text" id="new_v_size" placeholder="e.g. Standard">
                                        </div>

                                        <div class="ep-av-field">
                                            <label for="new_v_sku">SKU</label>
                                            <input type="text" id="new_v_sku" placeholder="e.g. BLUSH-ROSE">
                                        </div>

                                        <div class="ep-av-field">
                                            <label for="new_v_price">Price (NPR)</label>
                                            <input type="number" id="new_v_price" placeholder="0" step="0.01" min="0" value="0">
                                        </div>

                                        <div class="ep-av-field">
                                            <label for="new_v_discount">Discount %</label>
                                            <input type="number" id="new_v_discount" placeholder="0" step="0.01" min="0" max="100" value="0">
                                        </div>

                                        <div class="ep-av-field">
                                            <label for="new_v_stock">Stock</label>
                                            <input type="number" id="new_v_stock" placeholder="0" step="1" min="0" value="0">
                                        </div>

                                        <div class="ep-av-field">
                                            <label for="new_v_low">Low Stock Alert</label>
                                            <input type="number" id="new_v_low" placeholder="5" step="1" min="1" value="5">
                                        </div>

                                    </div>

                                    <button type="button" id="addVariantBtn" class="ep-btn ep-btn-add-variant">
                                        <i class="bi bi-plus-circle"></i> Add Variant
                                    </button>
                                </div>

                            </div>
                        </section>

                    </div>

                </div>

                <div class="ep-form-actions">
                    <a href="products.php" class="ep-btn ep-btn-cancel">Cancel</a>
                    <button type="submit" class="ep-btn ep-btn-save">
                        <i class="bi bi-check2-circle"></i> Update Product
                    </button>
                </div>

            </form>

        </div>

    </main>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    const CSRF = "<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>";
    const PAGE_URL = window.location.href;

    /* =========================================================
       TOAST
    ========================================================= */
    function showToast(message, type) {
        let existing = document.querySelector('.ep-toast');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.className = 'ep-toast ep-toast-' + (type || 'success');
        toast.innerHTML = `
            <i class="bi bi-${type === 'error' ? 'exclamation-circle-fill' : 'check-circle-fill'}"></i>
            <span>${message}</span>
        `;
        document.body.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }


    /* =========================================================
       PRICE PREVIEW
    ========================================================= */
    const priceInput = document.getElementById("price");
    const discountInput = document.getElementById("discount");
    const finalPricePreview = document.getElementById("finalPricePreview");
    const summaryPrice = document.getElementById("summaryPrice");

    function updatePrice() {
        let price = parseFloat(priceInput.value) || 0;
        let discount = parseFloat(discountInput.value) || 0;
        if (discount < 0) discount = 0;
        if (discount > 100) discount = 100;
        let finalPrice = price - (price * discount / 100);
        if (finalPrice < 0) finalPrice = 0;
        const formatted = finalPrice.toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
        finalPricePreview.textContent = formatted;
        if (summaryPrice) summaryPrice.textContent = "NPR " + formatted;
    }
    priceInput.addEventListener("input", updatePrice);
    discountInput.addEventListener("input", updatePrice);


    /* =========================================================
       STOCK PREVIEW
    ========================================================= */
    const stockInput = document.getElementById("stock");
    const lowStockInput = document.getElementById("low_stock");
    const stockStatusText = document.getElementById("stockStatusText");
    const stockStatusBadge = document.getElementById("stockStatusBadge");
    const summaryStock = document.getElementById("summaryStock");

    function updateStockStatus() {
        let stock = parseInt(stockInput.value, 10);
        let lowStock = parseInt(lowStockInput.value, 10);
        if (isNaN(stock) || stock < 0) stock = 0;
        if (isNaN(lowStock) || lowStock < 1) lowStock = 5;
        let status = "", className = "";
        if (stock <= 0) { status = "Out of Stock"; className = "out-stock"; }
        else if (stock <= lowStock) { status = "Low Stock"; className = "low-stock"; }
        else { status = "In Stock"; className = "in-stock"; }
        stockStatusText.textContent = status;
        stockStatusBadge.textContent = status;
        stockStatusBadge.className = "ep-stock-badge " + className;
        if (summaryStock) summaryStock.textContent = stock;
    }
    stockInput.addEventListener("input", updateStockStatus);
    lowStockInput.addEventListener("input", updateStockStatus);


    /* =========================================================
       MAIN IMAGE PREVIEW
    ========================================================= */
    const imageInput = document.getElementById("image");
    const currentImagePreview = document.getElementById("currentImagePreview");

    imageInput.addEventListener("change", function () {
        const file = this.files[0];
        if (!file) return;
        const allowed = ["image/jpeg", "image/png", "image/webp"];
        if (!allowed.includes(file.type)) {
            alert("Please select a JPG, JPEG, PNG or WEBP image.");
            this.value = "";
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            alert("Image size must be 2 MB or smaller.");
            this.value = "";
            return;
        }
        const reader = new FileReader();
        reader.onload = function (event) {
            currentImagePreview.innerHTML = "";
            const img = document.createElement("img");
            img.src = event.target.result;
            img.alt = "New product image";
            img.id = "imagePreview";
            currentImagePreview.appendChild(img);
        };
        reader.readAsDataURL(file);
    });


    /* =========================================================
       STATUS
    ========================================================= */
    const statusOptions = document.querySelectorAll(".ep-status-option");
    statusOptions.forEach(function (option) {
        const radio = option.querySelector('input[type="radio"]');
        radio.addEventListener("change", function () {
            statusOptions.forEach(item => item.classList.remove("selected"));
            option.classList.add("selected");
        });
    });


    /* =========================================================
       AJAX helper
    ========================================================= */
    function postAjax(formData) {
        return fetch(PAGE_URL, {
            method: "POST",
            body: formData,
            credentials: "same-origin"
        })
        .then(r => r.text())
        .then(text => {
            try {
                return JSON.parse(text);
            } catch (err) {
                console.error("Non-JSON response:", text.substring(0, 500));
                return { success: false, message: "Server returned invalid response." };
            }
        });
    }


    /* =========================================================
       ADD VARIANT
    ========================================================= */
    const addVariantBtn = document.getElementById("addVariantBtn");

    addVariantBtn.addEventListener("click", function () {
        const color = document.getElementById("new_v_color").value.trim();
        const size  = document.getElementById("new_v_size").value.trim();
        const sku   = document.getElementById("new_v_sku").value.trim();
        const price = document.getElementById("new_v_price").value || 0;
        const disc  = document.getElementById("new_v_discount").value || 0;
        const stock = document.getElementById("new_v_stock").value || 0;
        const low   = document.getElementById("new_v_low").value || 5;

        if (!color && !size) {
            showToast("Enter at least a color or size.", "error");
            return;
        }

        const formData = new FormData();
        formData.append("form_action", "add_variant");
        formData.append("csrf_token", CSRF);
        formData.append("variant_color", color);
        formData.append("variant_size", size);
        formData.append("variant_sku", sku);
        formData.append("variant_price", price);
        formData.append("variant_discount", disc);
        formData.append("variant_stock", stock);
        formData.append("variant_low_stock", low);

        this.disabled = true;
        this.innerHTML = '<i class="bi bi-hourglass-split"></i> Adding...';

        postAjax(formData)
            .then(data => {
                if (!data.success) {
                    showToast(data.message || "Add failed.", "error");
                    return;
                }
                showToast("Variant added!", "success");
                setTimeout(() => window.location.reload(), 600);
            })
            .catch(err => { console.error(err); showToast("Add failed.", "error"); })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = '<i class="bi bi-plus-circle"></i> Add Variant';
            });
    });


    /* =========================================================
       SAVE VARIANT
    ========================================================= */
    document.querySelectorAll(".variant-save").forEach(function (btn) {
        btn.addEventListener("click", function () {
            const id = this.dataset.variantId;
            const item = document.querySelector(`.ep-variant-item[data-variant-id="${id}"]`);

            const formData = new FormData();
            formData.append("form_action", "update_variant");
            formData.append("csrf_token", CSRF);
            formData.append("variant_id", id);
            formData.append("variant_color", item.querySelector(".v-color").value);
            formData.append("variant_size", item.querySelector(".v-size").value);
            formData.append("variant_sku", item.querySelector(".v-sku").value);
            formData.append("variant_price", item.querySelector(".v-price").value);
            formData.append("variant_discount", item.querySelector(".v-discount").value);
            formData.append("variant_stock", item.querySelector(".v-stock").value);
            formData.append("variant_low_stock", item.querySelector(".v-low").value);

            this.disabled = true;
            const originalHTML = this.innerHTML;
            this.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving...';

            postAjax(formData)
                .then(data => {
                    if (!data.success) {
                        showToast(data.message || "Save failed.", "error");
                        return;
                    }
                    showToast("Variant saved!", "success");

                    const newColor = item.querySelector(".v-color").value;
                    const newSize = item.querySelector(".v-size").value;

                    item.querySelector(".ep-variant-header strong").textContent = newColor || "—";
                    const swatch = item.querySelector(".ep-variant-swatch");
                    if (swatch) swatch.style.background = colorToHex(newColor);

                    const sizePill = item.querySelector(".ep-variant-pill");
                    if (sizePill) sizePill.textContent = newSize;
                })
                .catch(err => { console.error(err); showToast("Save failed.", "error"); })
                .finally(() => {
                    this.disabled = false;
                    this.innerHTML = originalHTML;
                });
        });
    });


    /* =========================================================
       DELETE VARIANT
    ========================================================= */
    document.querySelectorAll(".ep-variant-delete").forEach(function (btn) {
        btn.addEventListener("click", function () {
            if (!confirm("Delete this variant? Its images will also be removed.")) return;

            const id = this.dataset.variantId;
            const formData = new FormData();
            formData.append("form_action", "delete_variant");
            formData.append("csrf_token", CSRF);
            formData.append("variant_id", id);

            postAjax(formData)
                .then(data => {
                    if (!data.success) {
                        showToast(data.message || "Delete failed.", "error");
                        return;
                    }
                    showToast("Variant deleted.", "success");
                    setTimeout(() => window.location.reload(), 500);
                })
                .catch(err => { console.error(err); showToast("Delete failed.", "error"); });
        });
    });


    /* =========================================================
       COLOR HEX MAP
    ========================================================= */
    function colorToHex(name) {
        name = (name || "").toLowerCase().trim();
        const map = {
            'rose': '#e6a1a1', 'pink': '#e9a5b3', 'nude': '#e3c1a5',
            'red': '#c92b27', 'coral': '#ef7b6b', 'peach': '#f4b393',
            'beige': '#e8d8c0', 'brown': '#8b5e3c', 'black': '#1a1a1a',
            'white': '#ffffff', 'green': '#2e7d32', 'blue': '#1a6ecc',
            'purple': '#7b3f6b', 'gold': '#c9a227', 'silver': '#c0c0c0',
        };
        if (map[name]) return map[name];
        for (const key in map) {
            if (name.includes(key)) return map[key];
        }
        return '#e5e5e5';
    }


    /* =========================================================
       GALLERY UPLOAD
    ========================================================= */
    const galleryUpload = document.getElementById("gallery_upload");
    const galleryGrid = document.getElementById("galleryGrid");

    galleryUpload.addEventListener("change", function () {
        const file = this.files[0];
        if (!file) return;

        const formData = new FormData();
        formData.append("form_action", "add_gallery_image");
        formData.append("csrf_token", CSRF);
        formData.append("gallery_image", file);

        const label = document.querySelector('label[for="gallery_upload"]');
        if (label) {
            label.style.pointerEvents = "none";
            label.innerHTML = '<i class="bi bi-hourglass-split"></i> Uploading...';
        }

        postAjax(formData)
            .then(data => {
                if (!data.success) {
                    showToast(data.message || "Upload failed.", "error");
                    return;
                }

                const emptyState = document.getElementById("galleryEmpty");
                if (emptyState) emptyState.remove();

                const item = document.createElement("div");
                item.className = "ep-gallery-item";
                item.dataset.imageId = data.id;
                item.innerHTML = `
                    <img src="../images/${data.image}" alt="Gallery image">
                    <button type="button" class="ep-gallery-remove" data-image-id="${data.id}" title="Remove">
                        <i class="bi bi-x-lg"></i>
                    </button>
                `;
                galleryGrid.appendChild(item);
                attachGalleryRemoveHandler(item.querySelector(".ep-gallery-remove"));
                showToast("Image added!", "success");
            })
            .catch(err => { console.error(err); showToast("Upload failed.", "error"); })
            .finally(() => {
                galleryUpload.value = "";
                if (label) {
                    label.style.pointerEvents = "";
                    label.innerHTML = '<i class="bi bi-plus-circle"></i> Add Gallery Image';
                }
            });
    });

    function attachGalleryRemoveHandler(btn) {
        if (!btn) return;
        btn.addEventListener("click", function () {
            if (!confirm("Remove this image?")) return;

            const id = this.dataset.imageId;
            const formData = new FormData();
            formData.append("form_action", "delete_gallery_image");
            formData.append("csrf_token", CSRF);
            formData.append("image_id", id);

            postAjax(formData)
                .then(data => {
                    if (!data.success) {
                        showToast(data.message || "Delete failed.", "error");
                        return;
                    }
                    const item = document.querySelector(`.ep-gallery-item[data-image-id="${id}"]`);
                    if (item) item.remove();
                    showToast("Image removed.", "success");

                    if (!document.querySelectorAll(".ep-gallery-item").length) {
                        galleryGrid.innerHTML = `
                            <div class="ep-gallery-empty" id="galleryEmpty">
                                <i class="bi bi-images"></i>
                                <p>No gallery images yet. Add your first one below.</p>
                            </div>
                        `;
                    }
                })
                .catch(err => { console.error(err); showToast("Delete failed.", "error"); });
        });
    }

    document.querySelectorAll(".ep-gallery-remove").forEach(attachGalleryRemoveHandler);


    /* =========================================================
       INITIAL
    ========================================================= */
    updatePrice();
    updateStockStatus();

    window.scrollTo(0, 0);
});
</script>

<?php include "includes/footer.php"; ?>