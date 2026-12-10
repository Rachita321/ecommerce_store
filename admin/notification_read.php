
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =====================================================
   GET NOTIFICATION ID
===================================================== */

$notification_id = isset($_GET['id'])
    ? (int)$_GET['id']
    : 0;


if ($notification_id <= 0) {

    header("Location: notifications.php");

    exit();

}


/* =====================================================
   GET NOTIFICATION
===================================================== */

$stmt = mysqli_prepare(
    $conn,
    "
    SELECT
        id,
        order_id,
        link
    FROM notifications
    WHERE id = ?
    AND recipient_type = 'admin'
    LIMIT 1
    "
);


if (!$stmt) {

    header("Location: notifications.php");

    exit();

}


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $notification_id
);


mysqli_stmt_execute($stmt);


$result =
    mysqli_stmt_get_result($stmt);


$notification =
    mysqli_fetch_assoc($result);


mysqli_stmt_close($stmt);


if (!$notification) {

    header("Location: notifications.php");

    exit();

}


/* =====================================================
   MARK AS READ
===================================================== */

$update = mysqli_prepare(
    $conn,
    "
    UPDATE notifications
    SET is_read = 1
    WHERE id = ?
    AND recipient_type = 'admin'
    "
);


if ($update) {

    mysqli_stmt_bind_param(
        $update,
        "i",
        $notification_id
    );

    mysqli_stmt_execute($update);

    mysqli_stmt_close($update);

}


/* =====================================================
   REDIRECT
===================================================== */

if (
    !empty($notification['link'])
) {

    header(
        "Location: " .
        $notification['link']
    );

    exit();

}


/* =====================================================
   FALLBACK
===================================================== */

if (
    !empty($notification['order_id'])
) {

    header(
        "Location: orders.php?id=" .
        (int)$notification['order_id']
    );

    exit();

}


header("Location: notifications.php");

exit();

?>
