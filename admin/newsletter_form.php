<?php
session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}

$page = "newsletter";
$pageTitle = "Send Newsletter";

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
📩 Send Newsletter
</h1>

<p>
Send updates and offers to your subscribers
</p>

</div>

</div>



<div class="form-card">


<form action="send_newsletter.php" method="POST">


<label>
Newsletter Subject
</label>


<input
type="text"
name="subject"
placeholder="Enter newsletter subject"
required>



<label>
Message
</label>


<textarea
name="message"
rows="10"
placeholder="Write your newsletter message..."
required></textarea>



<div class="buttons">


<button
type="submit"
name="send"
class="save-btn">

<i class="bi bi-send-fill"></i>
Send Newsletter

</button>



<a href="newsletter.php" class="cancel-btn">

Cancel

</a>


</div>


</form>


</div>


</div>


</div>


<?php include "includes/footer.php"; ?>