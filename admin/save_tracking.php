<?php
session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$id = (int)$_POST['id'];

$status = mysqli_real_escape_string($conn, $_POST['status']);
$courier = mysqli_real_escape_string($conn, $_POST['courier']);
$tracking_number = mysqli_real_escape_string($conn, $_POST['tracking_number']);
$current_location = mysqli_real_escape_string($conn, $_POST['current_location']);
$estimated_delivery = mysqli_real_escape_string($conn, $_POST['estimated_delivery']);
$note = mysqli_real_escape_string($conn, $_POST['note']);

mysqli_query($conn,"
UPDATE orders
SET
    status='$status',
    courier='$courier',
    tracking_number='$tracking_number',
    current_location='$current_location',
    estimated_delivery='$estimated_delivery'
WHERE id='$id'
");

mysqli_query($conn,"
INSERT INTO tracking_history
(
    order_id,
    status,
    location,
    note
)
VALUES
(
    '$id',
    '$status',
    '$current_location',
    '$note'
)
");

header("Location: orders.php?success=1");
exit();
?>