<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

include "php/db.php";

$user_id = $_SESSION['user_id'];
$order_id = (int)$_GET['id'];

$orderQuery = mysqli_query($conn,"
SELECT
    o.*,
    s.name AS delivery_partner_name,
    s.phone AS delivery_partner_phone
FROM orders o
LEFT JOIN staff s
    ON o.delivery_partner_id = s.id
    AND s.role = 'delivery_partner'
WHERE o.id='$order_id'
AND o.user_id='$user_id'
");

$order = mysqli_fetch_assoc($orderQuery);

if(!$order){
    die("Order not found.");
}

$tracking = mysqli_query($conn,"
SELECT *
FROM tracking_history
WHERE order_id='$order_id'
ORDER BY created_at ASC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>Track Order | GlowCare</title>

<link rel="stylesheet" href="css/track_order.css">

</head>

<body>

<div class="container">

<a href="my_orders.php" class="back-btn">← Back to My Orders</a>

<h1>🚚 Track Order</h1>

<div class="order-card">

<h2>Order #<?= htmlspecialchars($order['order_number']) ?></h2>

<p>
    <strong>Order Status:</strong>
    <?= htmlspecialchars($order['status']) ?>
</p>

<p>
    <strong>Delivery Status:</strong>

    <?php
    $delivery_status =
        $order['tracking_status'] ?: 'Assigned';
    ?>

    <?= htmlspecialchars($delivery_status) ?>
</p>

<p>
    <strong>Courier:</strong>
    <?= htmlspecialchars($order['courier']) ?>
</p>

<p>
    <strong>Tracking Number:</strong>
    <?= htmlspecialchars($order['tracking_number']) ?>
</p>

<?php if (!empty($order['delivery_partner_name'])): ?>

    <p>
        <strong>Delivery Partner:</strong>
        <?= htmlspecialchars($order['delivery_partner_name']) ?>
    </p>

    <?php if (!empty($order['delivery_partner_phone'])): ?>

        <p>
            <strong>Phone:</strong>
            <?= htmlspecialchars($order['delivery_partner_phone']) ?>
        </p>

    <?php endif; ?>

<?php endif; ?>

<p>
    <strong>Current Location:</strong>
    <?= htmlspecialchars($order['current_location']) ?>
</p>

<p><strong>Estimated Delivery:</strong>

<?php
if(!empty($order['estimated_delivery'])){
    echo date("F d, Y", strtotime($order['estimated_delivery']));
}else{
    echo "Not Available";
}
?>

</p>

</div>

<h2 class="title">Tracking Timeline</h2>

<div class="timeline">

<?php

if(mysqli_num_rows($tracking)>0){

while($row=mysqli_fetch_assoc($tracking)){

?>

<div class="timeline-item">

<div class="circle"></div>

<div class="content">

<h3><?= htmlspecialchars($row['status']) ?></h3>

<p><?= htmlspecialchars($row['location']) ?></p>

<p><?= htmlspecialchars($row['note']) ?></p>

<small>

<?= date("F d, Y h:i A", strtotime($row['created_at'])) ?>

</small>

</div>

</div>

<?php
}

}else{

?>

<p>No tracking updates available.</p>

<?php } ?>

</div>

</div>

</body>

</html>