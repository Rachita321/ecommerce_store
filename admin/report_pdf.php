<?php

require "../vendor/autoload.php";
include "../php/db.php";

use Dompdf\Dompdf;
use Dompdf\Options;


$where = "1";


// Date filter
if(!empty($_GET['from'])){

    $from = mysqli_real_escape_string($conn,$_GET['from']);

    $where .= " AND DATE(order_date) >= '$from'";
}


if(!empty($_GET['to'])){

    $to = mysqli_real_escape_string($conn,$_GET['to']);

    $where .= " AND DATE(order_date) <= '$to'";
}


// Status filter
if(!empty($_GET['status'])){

    $status = mysqli_real_escape_string($conn,$_GET['status']);

    $where .= " AND status='$status'";
}


// Payment filter
if(!empty($_GET['payment_status'])){

    $payment = mysqli_real_escape_string($conn,$_GET['payment_status']);

    $where .= " AND payment_status='$payment'";
}



$result = mysqli_query($conn,

"
SELECT *
FROM orders
WHERE $where
ORDER BY order_date DESC
"

);



$totalSales = 0;
$totalOrders = mysqli_num_rows($result);



$html = '

<!DOCTYPE html>

<html>

<head>

<style>

body{

font-family: DejaVu Sans, Arial;

color:#333;

}


.header{

text-align:center;

margin-bottom:20px;

}


.logo{

font-size:28px;

font-weight:bold;

color:#2e7d32;

}


.subtitle{

font-size:14px;

}


.info{

margin-bottom:20px;

font-size:13px;

}


table{

width:100%;

border-collapse:collapse;

}


th{

background:#2e7d32;

color:white;

padding:10px;

font-size:12px;

}


td{

padding:8px;

border:1px solid #ddd;

text-align:center;

font-size:12px;

}


.summary{

margin-top:20px;

width:100%;

}


.summary td{

border:none;

font-size:14px;

font-weight:bold;

}


.footer{

margin-top:30px;

text-align:center;

font-size:12px;

color:#777;

}


</style>

</head>


<body>


<div class="header">

<div class="logo">

GlowCare

</div>


<div class="subtitle">

Premium Beauty & Skincare Store

<br>

Kathmandu, Nepal

</div>


</div>



<div class="info">

Generated Date:
'.date("d M Y h:i A").'

</div>



<table>


<tr>

<th>Order ID</th>

<th>Customer</th>

<th>Date</th>

<th>Status</th>

<th>Payment</th>

<th>Total</th>

</tr>

';



while($row=mysqli_fetch_assoc($result)){


$totalSales += $row['total'];



$customer = isset($row['fullname']) 
? $row['fullname'] 
: "Customer";



$html .= '

<tr>

<td>'.$row['id'].'</td>

<td>'.htmlspecialchars($customer).'</td>

<td>'.$row['order_date'].'</td>

<td>'.$row['status'].'</td>

<td>'.$row['payment_status'].'</td>

<td>

NPR '.number_format($row['total'],2).'

</td>


</tr>

';


}



$html .= '

</table>



<table class="summary">


<tr>

<td>

Total Orders:

'.$totalOrders.'

</td>


<td>

Total Sales:

NPR '.number_format($totalSales,2).'

</td>

</tr>


</table>



<div class="footer">

Thank you for using GlowCare Admin System.

</div>



</body>

</html>

';





$options = new Options();

$options->set('isHtml5ParserEnabled',true);

$options->set('isRemoteEnabled',true);



$dompdf = new Dompdf($options);


$dompdf->loadHtml($html);


$dompdf->setPaper(
    'A4',
    'landscape'
);


$dompdf->render();



$dompdf->stream(

"GlowCare_Sales_Report.pdf",

[
    "Attachment"=>true
]

);


exit();

?>