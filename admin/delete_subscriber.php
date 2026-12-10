<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =====================================
   CHECK SUBSCRIBER ID
===================================== */

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {

    $_SESSION['error'] = "Invalid Subscriber ID.";

    header("Location: newsletter.php");
    exit();
}


/* =====================================
   CHECK IF SUBSCRIBER EXISTS
===================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM newsletter_subscribers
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

    $_SESSION['error'] = "Subscriber not found.";

    header("Location: newsletter.php");
    exit();
}


/* =====================================
   DELETE SUBSCRIBER
===================================== */

$delete = mysqli_prepare(
    $conn,
    "DELETE FROM newsletter_subscribers
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $delete,
    "i",
    $id
);

if (mysqli_stmt_execute($delete)) {

    $_SESSION['success'] =
        "Subscriber deleted successfully.";

} else {

    $_SESSION['error'] =
        "Unable to delete subscriber.";
}


/* =====================================
   RETURN TO NEWSLETTER
===================================== */

header("Location: newsletter.php");
exit();

?>