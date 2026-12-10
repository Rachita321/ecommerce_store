<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =========================================================
   GET ACCOUNT ID
========================================================= */

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: delivery_partners.php");
    exit();
}


/* =========================================================
   CHECK ACCOUNT EXISTS
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, role, profile_image
     FROM staff
     WHERE id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$staff = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$staff) {
    header("Location: delivery_partners.php");
    exit();
}


/* =========================================================
   DELETE ACCOUNT
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM staff
     WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    /* Delete profile image if it exists */

    if (!empty($staff['profile_image'])) {

        $image_path =
            "../uploads/staff/" .
            basename($staff['profile_image']);

        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }

} else {

    mysqli_stmt_close($stmt);

    die(
        "Could not delete account: " .
        mysqli_error($conn)
    );
}


/* =========================================================
   RETURN TO STAFF PAGE
========================================================= */

header(
    "Location: delivery_partners.php?success=deleted"
);

exit();