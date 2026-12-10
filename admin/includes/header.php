<?php

/* =========================================================
   GLOWCARE ADMIN — HEADER
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../php/db.php";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$admin_id = (int) $_SESSION['admin_id'];

$admin_name = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);


/* =========================================================
   ADMIN NOTIFICATIONS (count)
========================================================= */

$notification_count = 0;

$count_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM notifications
     WHERE recipient_type = 'admin'
       AND is_read = 0"
);

if ($count_stmt) {

    mysqli_stmt_execute($count_stmt);

    $count_res = mysqli_stmt_get_result($count_stmt);
    $count_row = $count_res ? mysqli_fetch_assoc($count_res) : null;

    $notification_count = (int) ($count_row['total'] ?? 0);

    mysqli_stmt_close($count_stmt);
}


/* =========================================================
   RECENT NOTIFICATIONS
========================================================= */

$notifications = [];

$recent_stmt = mysqli_prepare(
    $conn,
    "SELECT
        id,
        order_id,
        title,
        message,
        link,
        is_read,
        created_at
     FROM notifications
     WHERE recipient_type = 'admin'
     ORDER BY id DESC
     LIMIT 5"
);

if ($recent_stmt) {

    mysqli_stmt_execute($recent_stmt);

    $recent_res = mysqli_stmt_get_result($recent_stmt);

    while ($row = $recent_res->fetch_assoc()) {
        $notifications[] = $row;
    }

    mysqli_stmt_close($recent_stmt);
}

?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>GlowCare Admin</title>


    <!-- =================================================
         BOOTSTRAP ICONS
    ================================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- =================================================
         GOOGLE FONTS
    ================================================== -->

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >


    <!-- =================================================
         ADMIN CSS
    ================================================== -->

    <link
        rel="stylesheet"
        href="css/admin.css"
    >

    <link
        rel="stylesheet"
        href="css/admin-header.css"
    >

    <link
        rel="stylesheet"
        href="css/admin-sidebar.css"
    >

    <link
        rel="stylesheet"
        href="css/admin-topbar.css"
    >

</head>


<body class="admin-body">


<div class="admin-wrapper">