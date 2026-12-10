<?php

/* =========================================================
   GLOWCARE ADMIN — DELETE CATEGORY
========================================================= */

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

require_once "../php/db.php";


/* =========================================================
   CATEGORY ID
========================================================= */

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION['error'] = "Invalid category ID.";
    header("Location: categories.php");
    exit();
}


/* =========================================================
   CHECK IF CATEGORY EXISTS
========================================================= */

$cat_stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, image FROM categories WHERE id = ? LIMIT 1"
);

if (!$cat_stmt) {
    $_SESSION['error'] = "Database error.";
    header("Location: categories.php");
    exit();
}

mysqli_stmt_bind_param($cat_stmt, "i", $id);
mysqli_stmt_execute($cat_stmt);

$cat_result = mysqli_stmt_get_result($cat_stmt);
$category   = $cat_result ? mysqli_fetch_assoc($cat_result) : null;

mysqli_stmt_close($cat_stmt);

if (!$category) {
    $_SESSION['error'] = "Category not found.";
    header("Location: categories.php");
    exit();
}


/* =========================================================
   CHECK IF ANY PRODUCTS USE THIS CATEGORY
========================================================= */

$product_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total FROM products WHERE category_id = ?"
);

$product_count = 0;

if ($product_stmt) {
    mysqli_stmt_bind_param($product_stmt, "i", $id);
    mysqli_stmt_execute($product_stmt);

    $prod_res = mysqli_stmt_get_result($product_stmt);
    $prod_row = $prod_res ? mysqli_fetch_assoc($prod_res) : null;

    $product_count = (int) ($prod_row['total'] ?? 0);

    mysqli_stmt_close($product_stmt);
}


/* =========================================================
   BLOCK DELETION IF PRODUCTS EXIST
========================================================= */

if ($product_count > 0) {

    $_SESSION['error'] =
        'Cannot delete "' . $category['name'] . '". '
        . 'It still has ' . $product_count . ' product'
        . ($product_count === 1 ? '' : 's') . '. '
        . 'Move or delete those products first.';

    header("Location: categories.php");
    exit();
}


/* =========================================================
   DELETE
========================================================= */

$delete = mysqli_prepare(
    $conn,
    "DELETE FROM categories WHERE id = ?"
);

if (!$delete) {
    $_SESSION['error'] = "Could not prepare delete query.";
    header("Location: categories.php");
    exit();
}

mysqli_stmt_bind_param($delete, "i", $id);

if (mysqli_stmt_execute($delete)) {

    mysqli_stmt_close($delete);

    /* -----------------------------------------------------
       Delete the category image from disk (best effort)
    ----------------------------------------------------- */

    $image_file = trim((string) ($category['image'] ?? ''));

    if ($image_file !== '' && $image_file !== 'no-image.png') {

        $candidates = [
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'categories' . DIRECTORY_SEPARATOR . basename($image_file),
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . basename($image_file),
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'categories' . DIRECTORY_SEPARATOR . basename($image_file),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                @unlink($path);
                break;
            }
        }
    }

    $_SESSION['success'] =
        'Category "' . $category['name'] . '" deleted successfully.';

} else {

    $_SESSION['error'] =
        "Unable to delete category: " . mysqli_stmt_error($delete);

    mysqli_stmt_close($delete);
}


/* =========================================================
   RETURN TO CATEGORIES
========================================================= */

header("Location: categories.php");
exit();