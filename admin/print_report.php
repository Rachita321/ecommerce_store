<?php

session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


$where="1";


if(!empty($_GET['from'])){

    $from=mysqli_real_escape_string($conn,$_GET['from']);

    $where.=" AND DATE(order_date)>='$from'";

}


if(!empty($_GET['to'])){

    $to=mysqli_real_escape_string($conn,$_GET['to']);

    $where.=" AND DATE(order_date)<='$to'";

}



if(!empty($_GET['status'])){

    $status=mysqli_real_escape_string($conn,$_GET['status']);

    $where.=" AND status='$status'";

}



$result=mysqli_query($conn,

"SELECT *
FROM orders
WHERE $where
ORDER BY order_date DESC"

);


if(!$result){

    die(mysqli_error($conn));

}


?>



<!DOCTYPE html>

<html lang="en">

<head>


<meta charset="UTF-8">


<title>
GlowCare Sales Report
</title>



<link rel="stylesheet"
href="css/admin.css">


<style>


*{

box-sizing:border-box;
font-family:'Segoe UI',sans-serif;

}



body{

background:#f5f8f5;
padding:30px;

}



.report-card{

max-width:1100px;
margin:auto;
background:white;
padding:35px;
border-radius:18px;
box-shadow:0 10px 30px rgba(0,0,0,.12);

}




.header{

display:flex;
justify-content:space-between;
align-items:center;

border-bottom:2px solid #e8eee8;
padding-bottom:20px;
margin-bottom:25px;

}



.logo{

width:80px;
height:80px;
object-fit:contain;

}



.company{

display:flex;
gap:20px;
align-items:center;

}



.company h1{

color:#2e7d32;
margin-bottom:5px;

}



.company p{

margin:3px;
color:#666;

}




.report-title{

text-align:right;

}



.report-title h2{

color:#2e7d32;

}




.info{

text-align:center;
margin-bottom:25px;
color:#666;

}




table{

width:100%;
border-collapse:collapse;

}



th{

background:#2e7d32;
color:white;
padding:12px;

}



td{

padding:12px;
border-bottom:1px solid #ddd;
text-align:center;

}



tr:nth-child(even){

background:#f8fbf8;

}



.total-row{

font-weight:bold;
color:#2e7d32;

}




.print-btn{

background:#2e7d32;
color:white;
border:none;
padding:12px 30px;
border-radius:30px;
cursor:pointer;
margin-bottom:20px;
font-size:16px;

}



.print-btn:hover{

background:#1b5e20;

}




@media print{


body{

background:white;
padding:0;

}


.print-btn{

display:none;

}


.report-card{

box-shadow:none;
border-radius:0;

}


}



</style>



</head>



<body>



<div class="report-card">



<button class="print-btn"
onclick="window.print()">

🖨 Print Report

</button>




<div class="header">



<div class="company">


<img src="../images/logo.png"
class="logo"
onerror="this.style.display='none'">



<div>

<h1>
GlowCare
</h1>

<p>
Premium Beauty & Skincare Store
</p>

<p>
Kathmandu, Nepal
</p>

<p>
Email: info@glowcare.com
</p>


</div>


</div>




<div class="report-title">

<h2>
Sales Report
</h2>


<p>
Generated:
<br>

<?=date("d M Y h:i A")?>

</p>


</div>


</div>





<table>


<tr>

<th>
Order ID
</th>


<th>
Customer
</th>


<th>
Date
</th>


<th>
Status
</th>


<th>
Payment
</th>


<th>
Total
</th>


</tr>



<?php

$total=0;

while($row=mysqli_fetch_assoc($result)){


$total += $row['total'];

?>


<tr>


<td>
<?=$row['id'];?>
</td>


<td>
<?=htmlspecialchars($row['fullname'] ?? 'Customer');?>
</td>


<td>
<?=date("d M Y",strtotime($row['order_date']));?>
</td>


<td>
<?=$row['status'];?>
</td>


<td>
<?=$row['payment_status'];?>
</td>


<td>

NPR <?=number_format($row['total'],2);?>

</td>


</tr>



<?php } ?>



<tr class="total-row">

<td colspan="5">

Total Sales

</td>


<td>

NPR <?=number_format($total,2);?>

</td>


</tr>



</table>



</div>



<script>


window.onload=function(){

setTimeout(function(){

window.print();

},500);


}


</script>



</body>


</html>