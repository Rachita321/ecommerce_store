<?php
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<title>Payment Failed</title>

<style>

body{
font-family:Poppins,sans-serif;
background:#fff8f8;
display:flex;
justify-content:center;
align-items:center;
height:100vh;
}

.card{
background:#fff;
padding:50px;
border-radius:20px;
box-shadow:0 15px 40px rgba(0,0,0,.1);
text-align:center;
max-width:500px;
}

.fail{
font-size:80px;
color:#d32f2f;
}

h1{
color:#d32f2f;
}

.btn{
display:inline-block;
margin-top:25px;
padding:14px 30px;
background:#d32f2f;
color:#fff;
text-decoration:none;
border-radius:8px;
}

.btn:hover{
background:#b71c1c;
}

</style>

</head>

<body>

<div class="card">

<div class="fail">✖</div>

<h1>Payment Failed</h1>

<p>Your payment was cancelled or could not be completed.</p>

<a href="../checkout.php" class="btn">
Try Again
</a>

</div>

</body>

</html>