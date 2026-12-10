<?php
session_start();

if(!isset($_SESSION['admin_id'])){
    header("Location: Adminlogin.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>Send Newsletter</title>

<link rel="stylesheet" href="css/admin.css">

</head>

<body>

<h2>📧 Send Newsletter</h2>

<form action="send_process.php" method="POST">

    <label>Subject</label>

    <input
        type="text"
        name="subject"
        placeholder="Enter email subject"
        required>

    <br><br>

    <label>Message</label>

    <textarea
        name="message"
        rows="12"
        placeholder="Write your promotional email..."
        required></textarea>

    <br><br>

    <button type="submit">

        Send To All Subscribers

    </button>

</form>

</body>

</html>