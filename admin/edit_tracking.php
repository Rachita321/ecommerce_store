<?php
session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}

$page = "orders";
$pageTitle = "Update Tracking";

include "../php/db.php";


/* ==========================
   CHECK ORDER ID
========================== */

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){

    header("Location: orders.php");
    exit();

}

$id = (int)$_GET['id'];


/* ==========================
   GET ORDER
========================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM orders WHERE id=?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


if(mysqli_num_rows($result)==0){

    header("Location: orders.php");
    exit();

}


$order = mysqli_fetch_assoc($result);



$statuses = [

    "Order Placed",
    "Confirmed",
    "Packed",
    "Shipped",
    "Out for Delivery",
    "Delivered",
    "Cancelled"

];


include "includes/header.php";

?>

<link rel="stylesheet" href="css/edit_tracking.css">


<?php include "includes/sidebar.php"; ?>


<div class="main">

<?php include "includes/topbar.php"; ?>


<div class="content">


<div class="form-card">


<h1>🚚 Update Tracking</h1>


<form action="save_tracking.php" method="POST">


<input
type="hidden"
name="id"
value="<?= $order['id']; ?>">



<label>Status</label>

<select name="status">

<?php foreach($statuses as $status){ ?>

<option

value="<?= htmlspecialchars($status); ?>"

<?= $order['status']==$status ? "selected" : ""; ?>

>

<?= htmlspecialchars($status); ?>

</option>


<?php } ?>

</select>



<label>Courier</label>

<input

type="text"

name="courier"

value="<?= htmlspecialchars($order['courier'] ?? ''); ?>"

>



<label>Tracking Number</label>


<input

type="text"

name="tracking_number"

value="<?= htmlspecialchars($order['tracking_number'] ?? ''); ?>"

>



<label>Current Location</label>


<input

type="text"

name="current_location"

value="<?= htmlspecialchars($order['current_location'] ?? ''); ?>"

>



<label>Estimated Delivery</label>


<input

type="date"

name="estimated_delivery"

value="<?= htmlspecialchars($order['estimated_delivery'] ?? ''); ?>"

>



<label>Tracking Note</label>


<textarea

name="note"

rows="4"

placeholder="Example: Package has left the warehouse."

></textarea>



<div class="buttons">


<button type="submit">

💾 Save Tracking

</button>


<a href="orders.php" class="back-btn">

← Back

</a>


</div>



</form>


</div>


</div>


</div>


<?php include "includes/footer.php"; ?>