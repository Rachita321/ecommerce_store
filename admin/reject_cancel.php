<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =========================================
   GET REQUEST ID
========================================= */

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id) {

    header(
        "Location: cancellation_requests.php?error=invalid_id"
    );

    exit();

}


/* =========================================
   CHECK REQUEST
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, order_id, status
     FROM order_cancellations
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$request = mysqli_fetch_assoc($result);


if (!$request) {

    header(
        "Location: cancellation_requests.php?error=not_found"
    );

    exit();

}


/* =========================================
   CHECK STATUS
========================================= */

if ($request['status'] !== 'Pending') {

    header(
        "Location: cancellation_requests.php?error=already_processed"
    );

    exit();

}


/* =========================================
   REJECT REQUEST
========================================= */

$update = mysqli_prepare(
    $conn,
    "UPDATE order_cancellations
     SET status = 'Rejected'
     WHERE id = ?
     AND status = 'Pending'"
);

mysqli_stmt_bind_param(
    $update,
    'i',
    $id
);


if (
    mysqli_stmt_execute($update)
    &&
    mysqli_stmt_affected_rows($update) > 0
) {

    header(
        "Location: cancellation_requests.php?success=rejected"
    );

    exit();

}


/* =========================================
   FAILED
========================================= */

header(
    "Location: cancellation_requests.php?error=update_failed"
);

exit();