<?php

/* =========================================================
   GLOWCARE — SAVE FOR LATER (TOGGLE WISHLIST)
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/php/db.php';


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {

    if (
        isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    ) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'saved'   => false,
            'message' => 'Please login first.',
            'redirect' => 'login.php'
        ]);
        exit();
    }

    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   PRODUCT ID
========================================================= */

$product_id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;


/* =========================================================
   AJAX DETECTION
========================================================= */

$is_ajax = (
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
);


/* =========================================================
   RESPONSE HELPER
========================================================= */

function respond(bool $success, bool $saved, string $message, bool $is_ajax): void
{
    if ($is_ajax) {

        header('Content-Type: application/json');

        echo json_encode([
            'success' => $success,
            'saved'   => $saved,
            'message' => $message
        ]);

        exit();
    }

    /* Non-AJAX fallback: safe redirect */
    $redirect = 'products.php';

    if (!empty($_SERVER['HTTP_REFERER'])) {

        $referer_host = parse_url(
            $_SERVER['HTTP_REFERER'],
            PHP_URL_HOST
        );

        if (
            $referer_host === null ||
            $referer_host === ($_SERVER['HTTP_HOST'] ?? '')
        ) {
            $redirect = $_SERVER['HTTP_REFERER'];
        }
    }

    header("Location: " . $redirect);
    exit();
}


/* =========================================================
   VALIDATE PRODUCT ID
========================================================= */

if ($product_id <= 0) {
    respond(false, false, 'Invalid product.', $is_ajax);
}


/* =========================================================
   VERIFY PRODUCT EXISTS AND IS ACTIVE
========================================================= */

$product_check = mysqli_prepare(
    $conn,
    "SELECT id FROM products WHERE id = ? AND status = 'Active' LIMIT 1"
);

if (!$product_check) {
    respond(false, false, 'Database error.', $is_ajax);
}

mysqli_stmt_bind_param($product_check, 'i', $product_id);
mysqli_stmt_execute($product_check);
mysqli_stmt_store_result($product_check);

if (mysqli_stmt_num_rows($product_check) === 0) {
    mysqli_stmt_close($product_check);
    respond(false, false, 'Product not found.', $is_ajax);
}

mysqli_stmt_close($product_check);


/* =========================================================
   CHECK EXISTING ENTRY
========================================================= */

$check = mysqli_prepare(
    $conn,
    "SELECT id FROM buy_later WHERE user_id = ? AND product_id = ? LIMIT 1"
);

if (!$check) {
    respond(false, false, 'Database error.', $is_ajax);
}

mysqli_stmt_bind_param($check, 'ii', $user_id, $product_id);
mysqli_stmt_execute($check);
mysqli_stmt_store_result($check);

$exists = mysqli_stmt_num_rows($check) > 0;

mysqli_stmt_close($check);


/* =========================================================
   TOGGLE
========================================================= */

if ($exists) {

    /* Remove */
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM buy_later WHERE user_id = ? AND product_id = ?"
    );

    if (!$stmt) {
        respond(false, true, 'Database error.', $is_ajax);
    }

    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $product_id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        respond(true, false, 'Removed from wishlist.', $is_ajax);
    }

    mysqli_stmt_close($stmt);
    respond(false, true, 'Could not remove.', $is_ajax);

} else {

    /* Add */
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO buy_later (user_id, product_id) VALUES (?, ?)"
    );

    if (!$stmt) {
        respond(false, false, 'Database error.', $is_ajax);
    }

    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $product_id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        respond(true, true, 'Added to wishlist.', $is_ajax);
    }

    mysqli_stmt_close($stmt);
    respond(false, false, 'Could not add to wishlist.', $is_ajax);
}