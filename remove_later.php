<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   DATABASE
========================================================= */

require_once "php/db.php";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   VALIDATE PRODUCT ID
========================================================= */

$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($product_id <= 0) {
    header("Location: buy_later.php");
    exit();
}


/* =========================================================
   DELETE FROM WISHLIST
   Scoped to the logged-in user only
========================================================= */

$sql = "
    DELETE FROM buy_later
    WHERE user_id = ?
      AND product_id = ?
";

$stmt = mysqli_prepare($conn, $sql);

if ($stmt) {

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $user_id,
        $product_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}


/* =========================================================
   REDIRECT BACK TO WISHLIST
========================================================= */

header("Location: buy_later.php");
exit();