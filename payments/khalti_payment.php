<?php
session_start();

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Khalti Payment | GlowCare</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Poppins',sans-serif;
}

body{
    background:#f5fbf6;
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
}

.card{
    width:90%;
    max-width:550px;
    background:#fff;
    padding:40px;
    border-radius:20px;
    text-align:center;
    box-shadow:0 15px 40px rgba(0,0,0,.1);
}

.icon{
    font-size:80px;
    margin-bottom:20px;
}

h1{
    color:#5c2d91;
    margin-bottom:15px;
}

p{
    color:#666;
    line-height:1.8;
    margin-bottom:30px;
}

.btn{
    display:inline-block;
    padding:14px 30px;
    background:#5c2d91;
    color:#fff;
    text-decoration:none;
    border-radius:8px;
    transition:.3s;
}

.btn:hover{
    background:#4a2375;
}

</style>

</head>

<body>

<div class="card">

<div class="icon">🚧</div>

<h1>Khalti Payment Coming Soon</h1>

<p>
We are currently working on integrating Khalti Payment.
Please use <strong>eSewa</strong> or <strong>Cash on Delivery</strong> for now.
</p>

<a href="../checkout.php" class="btn">
← Back to Checkout
</a>

</div>

</body>
</html>