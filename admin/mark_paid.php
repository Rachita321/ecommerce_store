<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* ===========================
   CHECK ORDER ID
=========================== */

if(!isset($_GET['id'])){

    $_SESSION['error'] = "Invalid Order ID.";

    header("Location: orders.php");
    exit();

}


$id = (int)$_GET['id'];



/* ===========================
   CHECK ORDER EXISTS
=========================== */

$check = mysqli_query(
    $conn,
    "SELECT id FROM orders WHERE id='$id'"
);


if(mysqli_num_rows($check)==0){

    $_SESSION['error'] = "Order not found.";

    header("Location: orders.php");
    exit();

}



/* ===========================
   UPDATE PAYMENT STATUS
=========================== */


$update = mysqli_query(
    $conn,
    "
    UPDATE orders
    SET payment_status='Paid'
    WHERE id='$id'
    "
);



if($update){

    $_SESSION['success'] = "Payment marked as Paid successfully.";

}else{

    $_SESSION['error'] = "Failed to update payment status.";

}



header("Location: orders.php");
exit();

?>