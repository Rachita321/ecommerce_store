<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =====================================
   CHECK REVIEW ID
===================================== */

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {

    $_SESSION['error'] = "Invalid Review ID.";

    header("Location: reviews.php");
    exit();
}


/* =====================================
   CHECK IF REVIEW EXISTS
===================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM reviews
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {

    $_SESSION['error'] = "Review not found.";

    header("Location: reviews.php");
    exit();
}


/* =====================================
   DELETE REVIEW
===================================== */

$delete = mysqli_prepare(
    $conn,
    "DELETE FROM reviews
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $delete,
    "i",
    $id
);

if (mysqli_stmt_execute($delete)) {

    $_SESSION['success'] =
        "Review deleted successfully.";

} else {

    $_SESSION['error'] =
        "Unable to delete review.";
}


/* =====================================
   RETURN TO REVIEWS
===================================== */

header("Location: reviews.php");
exit();

?>