<?php

session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}

$page = "inventory";
$pageTitle = "Inventory Management";

include "../php/db.php";


/* =========================
   Dashboard Statistics
========================= */


$totalProducts = 0;
$totalStock = 0;
$lowStock = 0;
$outStock = 0;



$result = mysqli_query($conn,
"SELECT COUNT(*) AS total FROM products");

if($result){

    $totalProducts = mysqli_fetch_assoc($result)['total'];

}



$result = mysqli_query($conn,
"SELECT SUM(stock) AS total FROM products");

if($result){

    $totalStock = mysqli_fetch_assoc($result)['total'] ?? 0;

}




// Low stock (5 or below)

$result = mysqli_query($conn,
"SELECT COUNT(*) AS total 
 FROM products 
 WHERE stock > 0 
 AND stock <= 5");


if($result){

    $lowStock = mysqli_fetch_assoc($result)['total'];

}





$result = mysqli_query($conn,
"SELECT COUNT(*) AS total 
 FROM products 
 WHERE stock = 0");


if($result){

    $outStock = mysqli_fetch_assoc($result)['total'];

}





/* =========================
        Search
========================= */


$search = "";


$sql = "

SELECT

p.*,

c.name AS category_name


FROM products p


LEFT JOIN categories c

ON p.category_id = c.id

";



if(isset($_GET['search']) && $_GET['search']!=""){


    $search = mysqli_real_escape_string(
        $conn,
        $_GET['search']
    );


    $sql .= "

    WHERE

    p.name LIKE '%$search%'

    OR p.sku LIKE '%$search%'

    OR c.name LIKE '%$search%'

    ";


}



$sql .= " ORDER BY p.id DESC";



$result = mysqli_query($conn,$sql);



if(!$result){
    die(mysqli_error($conn));
}


/* =====================================================
   LOW STOCK NOTIFICATIONS
===================================================== */

/*
   Check products that are currently low in stock.
   Low stock = 1 to 5 units.

   We only create a notification if one does not
   already exist for that product.
*/

$lowStockProducts = mysqli_query(
    $conn,
    "
    SELECT id, name, stock
    FROM products
    WHERE stock > 0
    AND stock <= 5
    "
);

if ($lowStockProducts) {

    while ($product = mysqli_fetch_assoc($lowStockProducts)) {

        $product_id = (int)$product['id'];
        $product_name = mysqli_real_escape_string(
            $conn,
            $product['name']
        );

        $stock = (int)$product['stock'];

        $title = "Low Stock Alert";

        $message =
            "Product '" .
            $product_name .
            "' is low in stock. " .
            "Only " .
            $stock .
            " unit" .
            ($stock == 1 ? "" : "s") .
            " remaining.";

        $link = "inventory.php?search=" .
                urlencode($product['name']);

        $title_safe = mysqli_real_escape_string(
            $conn,
            $title
        );

        $message_safe = mysqli_real_escape_string(
            $conn,
            $message
        );

        $link_safe = mysqli_real_escape_string(
            $conn,
            $link
        );


        /*
         * Check whether we already created
         * a low-stock notification for this
         * product.
         */
        $checkNotification = mysqli_query(
            $conn,
            "
            SELECT id
            FROM notifications
            WHERE recipient_type = 'admin'
            AND order_id IS NULL
            AND title = 'Low Stock Alert'
            AND message = '$message_safe'
            LIMIT 1
            "
        );


        /*
         * Create notification only if it
         * doesn't already exist.
         */
        if (
            $checkNotification &&
            mysqli_num_rows($checkNotification) == 0
        ) {

            mysqli_query(
                $conn,
                "
                INSERT INTO notifications
                (
                    recipient_type,
                    recipient_id,
                    order_id,
                    title,
                    message,
                    link,
                    is_read
                )
                VALUES
                (
                    'admin',
                    NULL,
                    NULL,
                    '$title_safe',
                    '$message_safe',
                    '$link_safe',
                    0
                )
                "
            );

        }

    }

}

/* =====================================================
   LOW STOCK + OUT OF STOCK NOTIFICATIONS
===================================================== */

$stockProducts = mysqli_query(
    $conn,
    "
    SELECT id, name, stock
    FROM products
    WHERE stock <= 5
    "
);

if ($stockProducts) {

    while ($product = mysqli_fetch_assoc($stockProducts)) {

        $product_id = (int)$product['id'];
        $product_name = $product['name'];
        $stock = (int)$product['stock'];

        /*
         * Decide notification type
         */
        if ($stock == 0) {

            $title = "Out of Stock";

            $message =
                "Product '" .
                $product_name .
                "' is out of stock. " .
                "Please restock it.";

        } else {

            $title = "Low Stock Alert";

            $message =
                "Product '" .
                $product_name .
                "' is low in stock. " .
                "Only " .
                $stock .
                " unit" .
                ($stock == 1 ? "" : "s") .
                " remaining.";
        }


        $title_safe = mysqli_real_escape_string(
            $conn,
            $title
        );

        $message_safe = mysqli_real_escape_string(
            $conn,
            $message
        );

        $link = "inventory.php?search=" .
                urlencode($product_name);

        $link_safe = mysqli_real_escape_string(
            $conn,
            $link
        );


        /*
         * Check if this notification already exists
         */
        $check = mysqli_query(
            $conn,
            "
            SELECT id
            FROM notifications
            WHERE recipient_type = 'admin'
            AND order_id IS NULL
            AND title = '$title_safe'
            AND message = '$message_safe'
            LIMIT 1
            "
        );


        /*
         * Create notification if it doesn't exist
         */
        if (
            $check &&
            mysqli_num_rows($check) == 0
        ) {

            mysqli_query(
                $conn,
                "
                INSERT INTO notifications
                (
                    recipient_type,
                    recipient_id,
                    order_id,
                    title,
                    message,
                    link,
                    is_read
                )
                VALUES
                (
                    'admin',
                    NULL,
                    NULL,
                    '$title_safe',
                    '$message_safe',
                    '$link_safe',
                    0
                )
                "
            );

        }

    }

}




include "includes/header.php";

?>


<link rel="stylesheet" href="css/inventory.css">


<?php include "includes/sidebar.php"; ?>


<div class="main">


<?php include "includes/topbar.php"; ?>


<div class="content">


<h1>Inventory Management</h1>




<div class="cards">


<div class="card">

<h3>Total Products</h3>

<p><?= $totalProducts ?></p>

</div>



<div class="card">

<h3>Total Stock</h3>

<p><?= $totalStock ?></p>

</div>



<div class="card">

<h3>Low Stock</h3>

<p><?= $lowStock ?></p>

</div>




<div class="card">

<h3>Out of Stock</h3>

<p><?= $outStock ?></p>

</div>


</div>





<form class="search-box" method="GET">


<input

type="text"

name="search"

placeholder="Search product..."

value="<?= htmlspecialchars($search) ?>">



<button type="submit">

Search

</button>


</form>






<table>


<thead>

<tr>

<th>Image</th>
<th>SKU</th>
<th>Product</th>
<th>Category</th>
<th>Price</th>
<th>Stock</th>
<th>Status</th>
<th>Actions</th>


</tr>

</thead>



<tbody>



<?php while($row=mysqli_fetch_assoc($result)){ ?>


<tr>



<td>


<img

src="../images/<?= htmlspecialchars($row['image']) ?>"

class="product-img"


>


</td>




<td>

<?= htmlspecialchars($row['sku']) ?>

</td>




<td>

<?= htmlspecialchars($row['name']) ?>

</td>




<td>

<?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?>

</td>




<td>

Rs <?= number_format($row['price'],2) ?>

</td>




<td>

<?= $row['stock'] ?>

</td>




<td>



<?php


if($row['stock']==0){


echo "

<span class='badge red'>

Out of Stock

</span>";



}elseif($row['stock']<=5){


echo "

<span class='badge orange'>

Low Stock

</span>";



}else{


echo "

<span class='badge green'>

In Stock

</span>";

}


?>



</td>





<td>


<a class="btn"

href="add_stock.php?id=<?= $row['id'] ?>">

Add Stock

</a>



<a class="btn secondary"

href="stock_history.php?id=<?= $row['id'] ?>">

History

</a>



</td>



</tr>



<?php } ?>



</tbody>


</table>



</div>


</div>


<?php include "includes/footer.php"; ?>