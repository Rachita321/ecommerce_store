<?php

/* =========================================================
   GLOWCARE ADMIN — DELETE PRODUCT
========================================================= */

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

require_once "../php/db.php";


/* =========================================================
   PRODUCT ID
========================================================= */

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION['error'] = "Invalid Product ID.";
    header("Location: products.php");
    exit();
}


/* =========================================================
   CHECK PRODUCT EXISTS
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, name, image FROM products WHERE id = ? LIMIT 1"
);

if (!$stmt) {
    $_SESSION['error'] = "Database error.";
    header("Location: products.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result  = mysqli_stmt_get_result($stmt);
$product = $result ? mysqli_fetch_assoc($result) : null;

mysqli_stmt_close($stmt);

if (!$product) {
    $_SESSION['error'] = "Product not found.";
    header("Location: products.php");
    exit();
}


/* =========================================================
   CHECK IF PRODUCT IS USED IN ANY ORDER
   (this is what causes the foreign-key error)
========================================================= */

$order_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total FROM order_items WHERE product_id = ?"
);

$order_count = 0;

if ($order_stmt) {
    mysqli_stmt_bind_param($order_stmt, "i", $id);
    mysqli_stmt_execute($order_stmt);

    $order_res = mysqli_stmt_get_result($order_stmt);
    $order_row = $order_res ? mysqli_fetch_assoc($order_res) : null;

    $order_count = (int) ($order_row['total'] ?? 0);

    mysqli_stmt_close($order_stmt);
}


/* =========================================================
   BLOCK DELETION IF ORDERED
========================================================= */

if ($order_count > 0) {

    $_SESSION['error'] =
        'Cannot delete "' . $product['name'] . '". '
        . 'It appears in ' . $order_count . ' order item' 
        . ($order_count === 1 ? '' : 's') . '. '
        . 'Please set its status to Inactive instead.';

    header("Location: edit_product.php?id=" . $id);
    exit();
}


/* =========================================================
   COLLECT IMAGE FILES TO DELETE FROM DISK
========================================================= */

$files_to_delete = [];

/* Main product image */
if (!empty($product['image'])) {
    $files_to_delete[] = trim((string) $product['image']);
}


/* Gallery images */
$gal_stmt = mysqli_prepare(
    $conn,
    "SELECT image FROM product_images WHERE product_id = ?"
);

if ($gal_stmt) {
    mysqli_stmt_bind_param($gal_stmt, "i", $id);
    mysqli_stmt_execute($gal_stmt);

    $gal_res = mysqli_stmt_get_result($gal_stmt);

    while ($row = $gal_res->fetch_assoc()) {
        if (!empty($row['image'])) {
            $files_to_delete[] = trim((string) $row['image']);
        }
    }

    mysqli_stmt_close($gal_stmt);
}


/* Variant IDs */
$variant_ids = [];

$v_stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM product_variants WHERE product_id = ?"
);

if ($v_stmt) {
    mysqli_stmt_bind_param($v_stmt, "i", $id);
    mysqli_stmt_execute($v_stmt);

    $v_res = mysqli_stmt_get_result($v_stmt);

    while ($row = $v_res->fetch_assoc()) {
        $variant_ids[] = (int) $row['id'];
    }

    mysqli_stmt_close($v_stmt);
}


/* Variant images */
if (!empty($variant_ids)) {

    $ids_in = implode(',', array_map('intval', $variant_ids));

    $vi_query = mysqli_query(
        $conn,
        "SELECT image FROM variant_images WHERE variant_id IN ($ids_in)"
    );

    if ($vi_query) {
        while ($row = mysqli_fetch_assoc($vi_query)) {
            if (!empty($row['image'])) {
                $files_to_delete[] = trim((string) $row['image']);
            }
        }
    }
}


/* =========================================================
   DELETE EVERYTHING (transaction)
========================================================= */

mysqli_begin_transaction($conn);

try {

    /* 1. Variant images */
    if (!empty($variant_ids)) {

        $ids_in = implode(',', array_map('intval', $variant_ids));

        $del_vi = mysqli_prepare(
            $conn,
            "DELETE FROM variant_images WHERE variant_id IN ($ids_in)"
        );

        if ($del_vi) {
            mysqli_stmt_execute($del_vi);
            mysqli_stmt_close($del_vi);
        }
    }


    /* 2. Variants */
    $del_v = mysqli_prepare(
        $conn,
        "DELETE FROM product_variants WHERE product_id = ?"
    );

    if ($del_v) {
        mysqli_stmt_bind_param($del_v, "i", $id);
        mysqli_stmt_execute($del_v);
        mysqli_stmt_close($del_v);
    }


    /* 3. Gallery images */
    $del_gi = mysqli_prepare(
        $conn,
        "DELETE FROM product_images WHERE product_id = ?"
    );

    if ($del_gi) {
        mysqli_stmt_bind_param($del_gi, "i", $id);
        mysqli_stmt_execute($del_gi);
        mysqli_stmt_close($del_gi);
    }


    /* 4. Wishlist entries */
    $del_bl = mysqli_prepare(
        $conn,
        "DELETE FROM buy_later WHERE product_id = ?"
    );

    if ($del_bl) {
        mysqli_stmt_bind_param($del_bl, "i", $id);
        mysqli_stmt_execute($del_bl);
        mysqli_stmt_close($del_bl);
    }


    /* 5. Cart entries */
    $del_cart = mysqli_prepare(
        $conn,
        "DELETE FROM cart WHERE product_id = ?"
    );

    if ($del_cart) {
        mysqli_stmt_bind_param($del_cart, "i", $id);
        mysqli_stmt_execute($del_cart);
        mysqli_stmt_close($del_cart);
    }


    /* 6. Reviews */
    $del_rev = mysqli_prepare(
        $conn,
        "DELETE FROM reviews WHERE product_id = ?"
    );

    if ($del_rev) {
        mysqli_stmt_bind_param($del_rev, "i", $id);
        mysqli_stmt_execute($del_rev);
        mysqli_stmt_close($del_rev);
    }


    /* 7. The product itself */
    $del_p = mysqli_prepare(
        $conn,
        "DELETE FROM products WHERE id = ?"
    );

    if (!$del_p) {
        throw new Exception("Could not prepare product delete.");
    }

    mysqli_stmt_bind_param($del_p, "i", $id);

    if (!mysqli_stmt_execute($del_p)) {
        throw new Exception(mysqli_stmt_error($del_p));
    }

    mysqli_stmt_close($del_p);

    mysqli_commit($conn);

} catch (Throwable $e) {

    mysqli_rollback($conn);

    $_SESSION['error'] =
        "Unable to delete product. " . $e->getMessage();

    header("Location: products.php");
    exit();
}


/* =========================================================
   DELETE IMAGE FILES FROM DISK
========================================================= */

$image_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images';

foreach (array_unique($files_to_delete) as $filename) {

    $filename = basename((string) $filename);

    if ($filename === '' || $filename === 'default-product.jpg') {
        continue;
    }

    $path = $image_dir . DIRECTORY_SEPARATOR . $filename;

    if (is_file($path)) {
        @unlink($path);
    }
}


/* =========================================================
   SUCCESS
========================================================= */

$_SESSION['success'] = "Product deleted successfully.";

header("Location: products.php");
exit();