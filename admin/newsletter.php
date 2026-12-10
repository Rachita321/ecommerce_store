<?php
session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}

$page = "newsletter";
$pageTitle = "Newsletter Subscribers";

include "../php/db.php";


/* ===========================
   SEARCH
=========================== */

$search = "";

$sql = "SELECT * FROM newsletter_subscribers";


if(isset($_GET['search']) && $_GET['search'] != ""){

    $search = mysqli_real_escape_string($conn,$_GET['search']);

    $sql .= " WHERE email LIKE '%$search%'";
}


$sql .= " ORDER BY subscribed_at DESC";


$result = mysqli_query($conn,$sql);



/* ===========================
   STATISTICS
=========================== */

$total = mysqli_fetch_assoc(
    mysqli_query($conn,"
    SELECT COUNT(*) total
    FROM newsletter_subscribers
    ")
);


$thisMonth = mysqli_fetch_assoc(
    mysqli_query($conn,"
    SELECT COUNT(*) total
    FROM newsletter_subscribers
    WHERE MONTH(subscribed_at)=MONTH(CURDATE())
    AND YEAR(subscribed_at)=YEAR(CURDATE())
    ")
);



$today = mysqli_fetch_assoc(
    mysqli_query($conn,"
    SELECT COUNT(*) total
    FROM newsletter_subscribers
    WHERE DATE(subscribed_at)=CURDATE()
    ")
);



include "includes/header.php";

?>

<link rel="stylesheet" href="css/admin.css">
<link rel="stylesheet" href="css/newsletter.css">


<?php include "includes/sidebar.php"; ?>


<div class="main">


<?php include "includes/topbar.php"; ?>


<div class="content">


<div class="page-header">

<div>

<h1>
<i class="bi bi-envelope-paper-fill"></i>
Newsletter Subscribers
</h1>

<p>
Manage your subscribers and promotional emails.
</p>

</div>

</div>




<div class="stats-grid">


<div class="stat-card">

<h3>
Total Subscribers
</h3>

<h2>
<?= $total['total']; ?>
</h2>

</div>



<div class="stat-card">

<h3>
This Month
</h3>

<h2>
<?= $thisMonth['total']; ?>
</h2>

</div>




<div class="stat-card">

<h3>
Today
</h3>

<h2>
<?= $today['total']; ?>
</h2>

</div>




<div class="stat-card">

<h3>
Campaigns
</h3>

<h2>
0
</h2>

</div>


</div>





<div class="toolbar">


<form method="GET">


<input
type="text"
name="search"
placeholder="Search email..."
value="<?= htmlspecialchars($search); ?>">



<button class="btn green">

<i class="bi bi-search"></i>

Search

</button>


</form>




<div class="toolbar-buttons">


<a href="newsletter_form.php"
class="btn blue">

<i class="bi bi-send-fill"></i>

Send Newsletter

</a>



<a href="export_csv.php"
class="btn green">

<i class="bi bi-download"></i>

Export CSV

</a>


</div>


</div>






<div class="table-card">


<table class="newsletter-table">


<thead>

<tr>

<th>ID</th>

<th>Email Address</th>

<th>Subscribed</th>

<th>Action</th>

</tr>

</thead>



<tbody>



<?php

if(mysqli_num_rows($result)>0){

while($row=mysqli_fetch_assoc($result)){

?>


<tr>


<td>

<?= $row['id']; ?>

</td>



<td>

<?= htmlspecialchars($row['email']); ?>

</td>




<td>

<?= date(
"d M Y",
strtotime($row['subscribed_at'])
); ?>

</td>




<td>


<a
class="delete-btn"

href="delete_subscriber.php?id=<?= $row['id']; ?>"

onclick="return confirm('Delete subscriber?')">

<i class="bi bi-trash-fill"></i>

Delete

</a>


</td>


</tr>



<?php

}

}else{

?>


<tr>

<td colspan="4" style="text-align:center;padding:30px;">

No subscribers found.

</td>

</tr>


<?php

}

?>


</tbody>


</table>


</div>




</div>


</div>



<?php include "includes/footer.php"; ?>