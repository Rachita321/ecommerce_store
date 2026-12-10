<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =====================================
   CHECK USER ID
===================================== */

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {

    $_SESSION['error'] = "Invalid User ID.";

    header("Location: users.php");
    exit();
}


/* =====================================
   CHECK IF USER EXISTS
===================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id
     FROM users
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

    $_SESSION['error'] = "User not found.";

    header("Location: users.php");
    exit();
}


/* =====================================
   DELETE USER
===================================== */

$delete = mysqli_prepare(
    $conn,
    "DELETE FROM users
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $delete,
    "i",
    $id
);

if (mysqli_stmt_execute($delete)) {

    $_SESSION['success'] =
        "User deleted successfully.";

} else {

    $_SESSION['error'] =
        "Unable to delete user.";
}


/* =====================================
   RETURN TO USERS
===================================== */

header("Location: users.php");
exit();

?>