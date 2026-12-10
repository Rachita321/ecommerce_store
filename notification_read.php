<?php

session_start();

/* =========================================================
   USER LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


/* =========================================================
   DATABASE
========================================================= */

require 'php/db.php';

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET NOTIFICATION ID
========================================================= */

$notification_id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;


if ($notification_id <= 0) {
    header("Location: notifications.php");
    exit();
}


/* =========================================================
   GET CUSTOMER NOTIFICATION
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "
    SELECT
        id,
        order_id,
        link,
        is_read
    FROM notifications
    WHERE id = ?
    AND recipient_type = 'customer'
    AND recipient_id = ?
    LIMIT 1
    "
);


if (!$stmt) {
    header("Location: notifications.php");
    exit();
}


mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $notification_id,
    $user_id
);


mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$notification = null;

if ($result) {
    $notification = mysqli_fetch_assoc($result);
}

mysqli_stmt_close($stmt);


/* =========================================================
   NOTIFICATION NOT FOUND
========================================================= */

if (!$notification) {
    header("Location: notifications.php");
    exit();
}


/* =========================================================
   MARK NOTIFICATION AS READ
========================================================= */

$update = mysqli_prepare(
    $conn,
    "
    UPDATE notifications
    SET is_read = 1
    WHERE id = ?
    AND recipient_type = 'customer'
    AND recipient_id = ?
    "
);


if ($update) {

    mysqli_stmt_bind_param(
        $update,
        "ii",
        $notification_id,
        $user_id
    );

    mysqli_stmt_execute($update);

    mysqli_stmt_close($update);
}


/* =========================================================
   GET ORDER ID
========================================================= */

$order_id = (int) ($notification['order_id'] ?? 0);


/* =========================================================
   ORDER NOTIFICATION
   Always open the customer's order details
========================================================= */

if ($order_id > 0) {

    header(
        "Location: order_details.php?id=" . $order_id
    );

    exit();
}


/* =========================================================
   REDIRECT TO STORED LINK
========================================================= */

$link = trim($notification['link'] ?? '');


if ($link !== '') {

    /*
     * Remove unnecessary leading slash so links such as:
     *
     * /products.php
     * //products.php
     *
     * are normalized.
     */
    $link = ltrim($link, "/");


    /*
     * Do not allow external URLs.
     *
     * Allowed:
     * products.php
     * products.php?category=2
     * buy_later.php
     * profile.php
     *
     * Blocked:
     * https://example.com
     * http://example.com
     * //example.com
     */
    if (
        !preg_match('/^(https?:\/\/|\/\/)/i', $link) &&
        !str_contains($link, "\r") &&
        !str_contains($link, "\n")
    ) {

        header("Location: " . $link);
        exit();
    }
}


/* =========================================================
   FINAL FALLBACK
========================================================= */

header("Location: notifications.php");
exit();

?>