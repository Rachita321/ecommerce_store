<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: delivery_partners.php");
    exit();
}


/* Get current status */

$stmt = mysqli_prepare(
    $conn,
    "SELECT status FROM staff WHERE id = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$row) {
    header("Location: delivery_partners.php");
    exit();
}


/* Change status */

$new_status = ($row['status'] === 'Active')
    ? 'Inactive'
    : 'Active';


$stmt = mysqli_prepare(
    $conn,
    "UPDATE staff
     SET status = ?
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "si",
    $new_status,
    $id
);

mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);


/* Return */

header("Location: delivery_partners.php?success=status");
exit();