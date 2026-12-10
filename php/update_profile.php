<?php
session_start();
include "db.php";

$id=$_SESSION['user_id'];

$name = $_POST['name'];
$email = $_POST['email'];
$phone = $_POST['phone'];
$birthday = $_POST['birthday'];
$gender = $_POST['gender'];
$province = $_POST['province'];
$city = $_POST['city'];
$address = $_POST['address'];

mysqli_query($conn, "
UPDATE users SET
name='$name',
email='$email',
phone='$phone',
birthday='$birthday',
gender='$gender',
province='$province',
city='$city',
address='$address'
WHERE id='$id'
");

header("Location: ../profile.php");
?>