<?php
session_start();

include "../php/db.php";
include "config.php";

if (!isset($_GET['order_id'])) {
    die("Order ID not found.");
}

$order_id = intval($_GET['order_id']);

$sql = "SELECT * FROM orders WHERE id = '$order_id'";
$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) == 0) {
    die("Order not found.");
}

$order = mysqli_fetch_assoc($result);

$total_amount = $order['total'];
$transaction_uuid = uniqid("GC_");

// Generate Signature
$signed_field_names = "total_amount,transaction_uuid,product_code";

$signature_string =
"total_amount={$total_amount},transaction_uuid={$transaction_uuid},product_code=" . ESEWA_PRODUCT_CODE;

$signature = base64_encode(
    hash_hmac(
        'sha256',
        $signature_string,
        ESEWA_SECRET_KEY,
        true
    )
);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Redirecting to eSewa...</title>

<style>

body{
    font-family:Poppins,sans-serif;
    background:#f5fff5;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}

.box{
    background:#fff;
    padding:40px;
    border-radius:15px;
    text-align:center;
    box-shadow:0 10px 30px rgba(0,0,0,.1);
}

.loader{
    width:60px;
    height:60px;
    border:6px solid #ddd;
    border-top:6px solid #2e7d32;
    border-radius:50%;
    animation:spin 1s linear infinite;
    margin:auto;
    margin-bottom:20px;
}

@keyframes spin{
100%{transform:rotate(360deg);}
}

</style>

</head>

<body>

<div class="box">

<div class="loader"></div>

<h2>Redirecting to eSewa...</h2>

<p>Please wait while we connect you to the secure payment gateway.</p>

</div>

<form id="esewaForm"
action="<?= ESEWA_PAYMENT_URL ?>"
method="POST">

<input type="hidden" name="amount" value="<?= $total_amount ?>">
<input type="hidden" name="tax_amount" value="0">
<input type="hidden" name="total_amount" value="<?= $total_amount ?>">
<input type="hidden" name="transaction_uuid" value="<?= $transaction_uuid ?>">
<input type="hidden" name="product_code" value="<?= ESEWA_PRODUCT_CODE ?>">
<input type="hidden" name="product_service_charge" value="0">
<input type="hidden" name="product_delivery_charge" value="0">
<input type="hidden" name="success_url" value="<?= SUCCESS_URL ?>">
<input type="hidden" name="failure_url" value="<?= FAILURE_URL ?>">
<input type="hidden" name="signed_field_names" value="<?= $signed_field_names ?>">
<input type="hidden" name="signature" value="<?= $signature ?>">

</form>

<script>
setTimeout(function(){
    document.getElementById("esewaForm").submit();
},1000);
</script>

</body>
</html>