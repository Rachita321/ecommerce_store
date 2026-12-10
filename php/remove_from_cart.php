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

require_once __DIR__ . "/db.php";


/* =========================================================
   USER LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {

    header(
        "Location: ../login.php?message=login_required"
    );

    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET CART ITEM ID
========================================================= */

$cart_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);


/* =========================================================
   VALIDATE CART ID
========================================================= */

if ($cart_id === false || $cart_id === null || $cart_id <= 0) {

    header(
        "Location: ../cart.php?error=invalid_item"
    );

    exit();
}


/* =========================================================
   DELETE CART ITEM
   Only the logged-in user's own cart item can be deleted.
========================================================= */

$delete_sql = "
    DELETE FROM cart
    WHERE id = ?
      AND user_id = ?
    LIMIT 1
";


$delete_stmt = mysqli_prepare(
    $conn,
    $delete_sql
);


/* =========================================================
   PREPARE CHECK
========================================================= */

if (!$delete_stmt) {

    error_log(
        "Remove cart prepare error: " . mysqli_error($conn)
    );

    header(
        "Location: ../cart.php?error=remove_failed"
    );

    exit();
}


/* =========================================================
   BIND PARAMETERS
========================================================= */

mysqli_stmt_bind_param(
    $delete_stmt,
    "ii",
    $cart_id,
    $user_id
);


/* =========================================================
   EXECUTE DELETE
========================================================= */

if (!mysqli_stmt_execute($delete_stmt)) {

    error_log(
        "Remove cart execute error: " .
        mysqli_stmt_error($delete_stmt)
    );

    mysqli_stmt_close($delete_stmt);

    header(
        "Location: ../cart.php?error=remove_failed"
    );

    exit();
}


/* =========================================================
   CHECK WHETHER ITEM WAS DELETED
========================================================= */

$affected_rows = mysqli_stmt_affected_rows($delete_stmt);

mysqli_stmt_close($delete_stmt);


/* =========================================================
   ITEM NOT FOUND
========================================================= */

if ($affected_rows < 1) {

    header(
        "Location: ../cart.php?error=item_not_found"
    );

    exit();
}


/* =========================================================
   SUCCESS
========================================================= */

header(
    "Location: ../cart.php?removed=1"
);

exit();

?>