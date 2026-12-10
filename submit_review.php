<?php

/* =========================================================
   GLOWCARE — SUBMIT REVIEW
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/php/db.php';


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   POST ONLY
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_orders.php');
    exit();
}


/* =========================================================
   CSRF
========================================================= */

verify_csrf();


/* =========================================================
   COLLECT INPUT
   Accepts both "comment" (from reviews.php)
   and "review" (legacy from older product_details.php)
========================================================= */

$order_id   = isset($_POST['order_id'])   ? (int) $_POST['order_id']   : 0;
$product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$rating     = isset($_POST['rating'])     ? (int) $_POST['rating']     : 0;

$comment = '';
if (isset($_POST['comment'])) {
    $comment = trim((string) $_POST['comment']);
} elseif (isset($_POST['review'])) {
    $comment = trim((string) $_POST['review']);
}


/* =========================================================
   VALIDATE
========================================================= */

if ($product_id <= 0) {
    header('Location: my_orders.php');
    exit();
}

if ($rating < 1 || $rating > 5) {
    header('Location: product_details.php?id=' . $product_id . '&error=invalid_rating#reviews');
    exit();
}

if ($comment === '') {
    header('Location: product_details.php?id=' . $product_id . '&error=empty_comment#reviews');
    exit();
}

if (mb_strlen($comment) > 1000) {
    header('Location: product_details.php?id=' . $product_id . '&error=comment_too_long#reviews');
    exit();
}


/* =========================================================
   AUTO-LOOKUP ORDER ID IF NOT PROVIDED
   (Makes this endpoint work from product_details.php)
========================================================= */

if ($order_id <= 0) {

    $lookup = mysqli_prepare(
        $conn,
        "SELECT o.id
         FROM order_items oi
         INNER JOIN orders o ON o.id = oi.order_id
         WHERE o.user_id = ?
           AND oi.product_id = ?
           AND o.status NOT IN ('Cancelled', 'Failed')
         ORDER BY o.id DESC
         LIMIT 1"
    );

    if ($lookup) {

        mysqli_stmt_bind_param($lookup, 'ii', $user_id, $product_id);
        mysqli_stmt_execute($lookup);

        $row = mysqli_fetch_assoc(
            mysqli_stmt_get_result($lookup)
        );

        if ($row) {
            $order_id = (int) $row['id'];
        }

        mysqli_stmt_close($lookup);
    }
}


/* =========================================================
   VERIFY USER ACTUALLY PURCHASED THIS PRODUCT
========================================================= */

$order_stmt = mysqli_prepare(
    $conn,
    "SELECT id, order_number
     FROM orders
     WHERE id = ? AND user_id = ?
     LIMIT 1"
);

if (!$order_stmt) {
    header('Location: my_orders.php');
    exit();
}

mysqli_stmt_bind_param($order_stmt, 'ii', $order_id, $user_id);
mysqli_stmt_execute($order_stmt);

$order = mysqli_fetch_assoc(
    mysqli_stmt_get_result($order_stmt)
);

mysqli_stmt_close($order_stmt);

if (!$order) {
    header('Location: my_orders.php');
    exit();
}


/* =========================================================
   VERIFY PRODUCT IS IN THIS ORDER
========================================================= */

$check_item = mysqli_prepare(
    $conn,
    "SELECT id FROM order_items
     WHERE order_id = ? AND product_id = ?
     LIMIT 1"
);

if (!$check_item) {
    header('Location: my_orders.php');
    exit();
}

mysqli_stmt_bind_param($check_item, 'ii', $order_id, $product_id);
mysqli_stmt_execute($check_item);
mysqli_stmt_store_result($check_item);

$product_in_order = mysqli_stmt_num_rows($check_item) > 0;

mysqli_stmt_close($check_item);

if (!$product_in_order) {
    header('Location: my_orders.php');
    exit();
}


/* =========================================================
   VERIFY NOT ALREADY REVIEWED
========================================================= */

$check_review = mysqli_prepare(
    $conn,
    "SELECT id FROM reviews
     WHERE user_id = ? AND product_id = ?
     LIMIT 1"
);

if (!$check_review) {
    header('Location: product_details.php?id=' . $product_id . '&error=db_error#reviews');
    exit();
}

mysqli_stmt_bind_param($check_review, 'ii', $user_id, $product_id);
mysqli_stmt_execute($check_review);
mysqli_stmt_store_result($check_review);

$already_reviewed = mysqli_stmt_num_rows($check_review) > 0;

mysqli_stmt_close($check_review);

if ($already_reviewed) {
    header('Location: product_details.php?id=' . $product_id . '&info=already_reviewed#reviews');
    exit();
}


/* =========================================================
   FETCH NAMES FOR LEGACY COLUMNS
========================================================= */

$user_name    = '';
$product_name = '';

$user_stmt = mysqli_prepare(
    $conn,
    "SELECT name FROM users WHERE id = ? LIMIT 1"
);

if ($user_stmt) {
    mysqli_stmt_bind_param($user_stmt, 'i', $user_id);
    mysqli_stmt_execute($user_stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($user_stmt));
    if ($row) $user_name = (string) ($row['name'] ?? '');
    mysqli_stmt_close($user_stmt);
}

$prod_stmt = mysqli_prepare(
    $conn,
    "SELECT name FROM products WHERE id = ? LIMIT 1"
);

if ($prod_stmt) {
    mysqli_stmt_bind_param($prod_stmt, 'i', $product_id);
    mysqli_stmt_execute($prod_stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($prod_stmt));
    if ($row) $product_name = (string) ($row['name'] ?? '');
    mysqli_stmt_close($prod_stmt);
}


/* =========================================================
   INSERT REVIEW
========================================================= */

$insert = mysqli_prepare(
    $conn,
    "INSERT INTO reviews
        (user_id, product_id, order_id, rating, comment,
         user_name, product_name, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
);

if (!$insert) {
    header('Location: product_details.php?id=' . $product_id . '&error=db_error#reviews');
    exit();
}

mysqli_stmt_bind_param(
    $insert,
    'iiiisss',
    $user_id,
    $product_id,
    $order_id,
    $rating,
    $comment,
    $user_name,
    $product_name
);

$success = mysqli_stmt_execute($insert);

mysqli_stmt_close($insert);


/* =========================================================
   REDIRECT
========================================================= */

if ($success) {
    header('Location: product_details.php?id=' . $product_id . '&review=success#reviews');
    exit();
}

header('Location: product_details.php?id=' . $product_id . '&error=insert_failed#reviews');
exit();