<?php

session_start();

include "../php/db.php";


/* =========================================
   ONLY ALLOW POST REQUEST
========================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Location: Adminlogin.php");
    exit();

}


/* =========================================
   GET FORM DATA
========================================= */

$username = trim($_POST["username"] ?? "");
$password = $_POST["password"] ?? "";


/* =========================================
   VALIDATE INPUT
========================================= */

if ($username === "" || $password === "") {

    header("Location: Adminlogin.php?error=empty");
    exit();

}


/* =========================================
   FIND ADMIN
========================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, username, password
     FROM admins
     WHERE username = ?
     LIMIT 1"
);

if (!$stmt) {

    header("Location: Adminlogin.php?error=database");
    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "s",
    $username
);


mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


/* =========================================
   CHECK ADMIN ACCOUNT
========================================= */

if (mysqli_num_rows($result) !== 1) {

    mysqli_stmt_close($stmt);

    header("Location: Adminlogin.php?error=invalid");
    exit();

}


$admin = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================
   VERIFY PASSWORD
========================================= */

if (!password_verify($password, $admin["password"])) {

    header("Location: Adminlogin.php?error=invalid");
    exit();

}


/* =========================================
   LOGIN SUCCESS
========================================= */

session_regenerate_id(true);

$_SESSION["admin_id"] = $admin["id"];

$_SESSION["admin_name"] = $admin["username"];


/* =========================================
   REDIRECT
========================================= */

header("Location: dashboard.php");
exit();

?>