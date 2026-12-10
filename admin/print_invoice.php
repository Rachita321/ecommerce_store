<?php

session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}


if(!isset($_GET['id'])){
    die("Invalid Invoice");
}


$order_id = intval($_GET['id']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
GlowCare Invoice
</title>


<link rel="stylesheet" href="css/invoice.css">


<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">


<style>

.print-area{

    text-align:center;
    padding:20px;

}


.print-button{

    background:#2e7d32;
    color:white;
    border:none;
    padding:12px 30px;
    border-radius:30px;
    cursor:pointer;
    font-size:16px;

}


.print-button:hover{

    background:#1b5e20;

}



@media print{

    .print-area{

        display:none;

    }

}


</style>


</head>


<body>



<div class="print-area">

<button onclick="window.print()" class="print-button">

<i class="fa fa-print"></i>

Print Invoice

</button>

</div>



<?php

/*
 Load invoice design
*/

include "invoice.php";


?>


<script>

window.onload=function(){

    setTimeout(function(){

        window.print();

    },500);

}

</script>



</body>

</html>