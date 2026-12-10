<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page = "inventory";

include "../php/db.php";


$pageTitle = "Stock History";


$search = "";


$sql = "
SELECT
    inventory_history.*,
    products.name,
    products.sku

FROM inventory_history

INNER JOIN products

ON inventory_history.product_id = products.id
";



if (!empty($_GET['search'])) {

    $search = mysqli_real_escape_string($conn,$_GET['search']);

    $sql .= "
    WHERE
    products.name LIKE '%$search%'
    OR products.sku LIKE '%$search%'
    ";

}


$sql .= "
ORDER BY inventory_history.created_at DESC
";



$result = mysqli_query($conn,$sql);

?>


<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">


<title>
<?= $pageTitle ?>
</title>


<link rel="stylesheet" href="css/admin.css">

<link rel="stylesheet" href="css/inventory.css">


</head>


<body>


<div class="admin-container">


<?php include "includes/sidebar.php"; ?>



<div class="main">



<?php include "includes/header.php"; ?>



<div class="content">



<div class="container">



<h1>
📦 Stock History
</h1>




<form method="GET" class="search-box">


<input

type="text"

name="search"

placeholder="Search Product..."

value="<?= htmlspecialchars($search) ?>"

>


<button type="submit">

Search

</button>


</form>





<table>


<thead>


<tr>

<th>Date</th>

<th>SKU</th>

<th>Product</th>

<th>Type</th>

<th>Quantity</th>

<th>Note</th>


</tr>


</thead>



<tbody>



<?php while($row=mysqli_fetch_assoc($result)){ ?>


<tr>


<td>

<?= date("d M Y h:i A",strtotime($row['created_at'])) ?>

</td>



<td>

<?= htmlspecialchars($row['sku']) ?>

</td>



<td>

<?= htmlspecialchars($row['name']) ?>

</td>



<td>


<?php

if($row['type']=="Stock In"){

echo "<span class='green'>
Stock In
</span>";

}
else{

echo "<span class='red'>
".htmlspecialchars($row['type'])."
</span>";

}

?>


</td>



<td>

<?= $row['quantity'] ?>

</td>



<td>

<?= htmlspecialchars($row['note']) ?>

</td>



</tr>


<?php } ?>



</tbody>


</table>



</div>


</div>



</div>


</div>



<?php include "includes/footer.php"; ?>


</body>

</html>