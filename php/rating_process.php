<?php

session_start();

include "db.php";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {

    header("Location: ../login.php");
    exit();

}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET FORM DATA
========================================================= */

$product_id = isset($_POST['product_id'])
    ? (int) $_POST['product_id']
    : 0;

$rating = isset($_POST['rating'])
    ? (int) $_POST['rating']
    : 0;

$comment = isset($_POST['comment'])
    ? trim($_POST['comment'])
    : '';


/* =========================================================
   BASIC VALIDATION
========================================================= */

if ($product_id <= 0) {

    header("Location: ../products.php");
    exit();

}


if ($rating < 1 || $rating > 5) {

    header(
        "Location: ../product_details.php?id=$product_id&review=invalid_rating"
    );

    exit();

}


/* =========================================================
   GET PRODUCT
========================================================= */

$product_sql = "
    SELECT id, name
    FROM products
    WHERE id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $product_sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $product_id
);

mysqli_stmt_execute($stmt);

$product_result = mysqli_stmt_get_result($stmt);

$product = mysqli_fetch_assoc($product_result);

mysqli_stmt_close($stmt);


if (!$product) {

    header("Location: ../products.php");
    exit();

}


$product_name = $product['name'];


/* =========================================================
   CHECK WHETHER CUSTOMER PURCHASED PRODUCT
========================================================= */

$purchase_sql = "
    SELECT oi.order_id
    FROM order_items oi

    INNER JOIN orders o
        ON oi.order_id = o.id

    WHERE o.user_id = ?
      AND oi.product_id = ?

    LIMIT 1
";

$stmt = mysqli_prepare($conn, $purchase_sql);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $user_id,
    $product_id
);

mysqli_stmt_execute($stmt);

$purchase_result = mysqli_stmt_get_result($stmt);

$purchased = mysqli_num_rows($purchase_result) > 0;

$order = mysqli_fetch_assoc($purchase_result);

mysqli_stmt_close($stmt);


if (!$purchased) {

    header(
        "Location: ../product_details.php?id=$product_id&review=not_purchased"
    );

    exit();

}

$order_id = (int) $order['order_id'];


/* =========================================================
   CHECK FOR EXISTING REVIEW
========================================================= */

$existing_sql = "
    SELECT id
    FROM reviews
    WHERE user_id = ?
      AND product_id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $existing_sql);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $user_id,
    $product_id
);

mysqli_stmt_execute($stmt);

$existing_result = mysqli_stmt_get_result($stmt);

$already_reviewed = mysqli_num_rows($existing_result) > 0;

mysqli_stmt_close($stmt);


if ($already_reviewed) {

    header(
        "Location: ../product_details.php?id=$product_id&review=already_reviewed"
    );

    exit();

}


/* =========================================================
   GET CUSTOMER NAME
========================================================= */

$user_sql = "
    SELECT name
    FROM users
    WHERE id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $user_sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $user_id
);

mysqli_stmt_execute($stmt);

$user_result = mysqli_stmt_get_result($stmt);

$user = mysqli_fetch_assoc($user_result);

mysqli_stmt_close($stmt);


$user_name = $user['name'] ?? 'Customer';


/* =========================================================
   INSERT REVIEW
========================================================= */

$insert_sql = "
    INSERT INTO reviews
    (
        user_id,
        product_id,
        order_id,
        rating,
        comment,
        user_name,
        product_name
    )
    VALUES (?, ?, ?, ?, ?, ?, ?)
";

$stmt = mysqli_prepare($conn, $insert_sql);

mysqli_stmt_bind_param(
    $stmt,
    "iiiisss",
    $user_id,
    $product_id,
    $order_id,
    $rating,
    $comment,
    $user_name,
    $product_name
);


if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header(
        "Location: ../product_details.php?id=$product_id&review=success"
    );

    exit();

}


mysqli_stmt_close($stmt);


/* =========================================================
   ERROR
========================================================= */

header(
    "Location: ../product_details.php?id=$product_id&review=error"
);

exit();

?>