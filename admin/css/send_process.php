<?php

session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$subject=$_POST['subject'];
$message=$_POST['message'];

$result=mysqli_query($conn,"
SELECT email
FROM newsletter_subscribers
");

while($row=mysqli_fetch_assoc($result)){

    $email=$row['email'];

    // Email sending will be added here.

}

echo "<h2>Newsletter prepared successfully.</h2>";
echo "<p>Next we'll connect PHPMailer so emails are actually sent.</p>";