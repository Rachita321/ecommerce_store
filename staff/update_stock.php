<?php

session_start();

/* =========================================================
   STAFF AUTHENTICATION
========================================================= */

if (!isset($_SESSION['staff_id'])) {
    header("Location: login.php");
    exit();
}


/* =========================================================
   ONLY NORMAL STAFF
========================================================= */

if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'staff'
) {

    if (
        isset($_SESSION['staff_role']) &&
        $_SESSION['staff_role'] === 'delivery_partner'
    ) {
        header("Location: delivery/dashboard.php");
        exit();
    }

    header("Location: login.php");
    exit();
}


/* =========================================================
   DATABASE
========================================================= */

require "../php/db.php";


/* =========================================================
   CSRF TOKEN
========================================================= */

if (empty($_SESSION['staff_csrf'])) {
    $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));
}


/* =========================================================
   ONLY POST
========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: stock.php");
    exit();
}


/* =========================================================
   CSRF VALIDATION
========================================================= */

$postedToken = $_POST['csrf_token'] ?? '';

if (
    $postedToken === '' ||
    !hash_equals($_SESSION['staff_csrf'], $postedToken)
) {
    header("Location: stock.php?error=csrf");
    exit();
}


/* =========================================================
   GET FORM DATA
========================================================= */

$productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$stock     = isset($_POST['stock'])      ? (int) $_POST['stock']      : -1;


/* =========================================================
   VALIDATE
========================================================= */

if ($productId <= 0 || $stock < 0 || $stock > 1000000) {
    header("Location: stock.php?error=invalid");
    exit();
}


/* =========================================================
   CHECK PRODUCT EXISTS
========================================================= */

$checkStmt = mysqli_prepare(
    $conn,
    "SELECT id FROM products WHERE id = ? LIMIT 1"
);

if (!$checkStmt) {
    header("Location: stock.php?error=database");
    exit();
}

mysqli_stmt_bind_param($checkStmt, "i", $productId);
mysqli_stmt_execute($checkStmt);

$checkResult = mysqli_stmt_get_result($checkStmt);

if (!$checkResult || mysqli_num_rows($checkResult) === 0) {
    mysqli_stmt_close($checkStmt);
    header("Location: stock.php?error=notfound");
    exit();
}

mysqli_stmt_close($checkStmt);


/* =========================================================
   UPDATE STOCK
========================================================= */

$updateStmt = mysqli_prepare(
    $conn,
    "UPDATE products SET stock = ? WHERE id = ?"
);

if (!$updateStmt) {
    header("Location: stock.php?error=database");
    exit();
}

mysqli_stmt_bind_param($updateStmt, "ii", $stock, $productId);

if (mysqli_stmt_execute($updateStmt)) {
    mysqli_stmt_close($updateStmt);
    header("Location: stock.php?success=updated");
    exit();
}

mysqli_stmt_close($updateStmt);

header("Location: stock.php?error=update");
exit();