<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =========================================
   CHECK REQUEST
========================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}


/* =========================================
   ORDER ID
========================================= */

$orderId = (int)($_POST['order_id'] ?? 0);

if ($orderId <= 0) {
    die("Invalid Order ID.");
}


/* =========================================
   FORM DATA
========================================= */

$status = trim($_POST['tracking_status'] ?? '');

$current_location = trim(
    $_POST['current_location'] ?? ''
);

$courier = trim(
    $_POST['courier'] ?? ''
);

$tracking_number = trim(
    $_POST['tracking_number'] ?? ''
);

$estimated_delivery = trim(
    $_POST['estimated_delivery'] ?? ''
);

$note = trim(
    $_POST['note'] ?? ''
);

$delivery_partner_id = (int)(
    $_POST['delivery_partner'] ?? 0
);


/* =========================================
   VALID STATUS
========================================= */

$allowedStatuses = [
    "Order Placed",
    "Processing",
    "Shipped",
    "Out for Delivery",
    "Delivered"
];

if (!in_array($status, $allowedStatuses, true)) {
    die("Invalid tracking status.");
}


/* =========================================
   CHECK ORDER EXISTS
========================================= */

$sql = "
    SELECT id
    FROM orders
    WHERE id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $orderId
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {

    mysqli_stmt_close($stmt);

    die("Order not found.");
}

mysqli_stmt_close($stmt);


/* =========================================
   CHECK DELIVERY PARTNER
   USING STAFF TABLE
========================================= */

if ($delivery_partner_id > 0) {

    $sql = "
        SELECT id
        FROM staff
        WHERE id = ?
        AND role = 'delivery_partner'
        AND status = 'Active'
        LIMIT 1
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $delivery_partner_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {

        mysqli_stmt_close($stmt);

        die("Selected delivery partner is not active.");
    }

    mysqli_stmt_close($stmt);
}


/* =========================================
   UPDATE ORDER
========================================= */

if ($delivery_partner_id > 0) {

    $sql = "
        UPDATE orders
        SET
            tracking_status = ?,
            current_location = ?,
            courier = ?,
            tracking_number = ?,
            estimated_delivery = NULLIF(?, ''),
            delivery_partner_id = ?
        WHERE id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "sssssii",
        $status,
        $current_location,
        $courier,
        $tracking_number,
        $estimated_delivery,
        $delivery_partner_id,
        $orderId
    );

} else {

    $sql = "
        UPDATE orders
        SET
            tracking_status = ?,
            current_location = ?,
            courier = ?,
            tracking_number = ?,
            estimated_delivery = NULLIF(?, '')
        WHERE id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "sssssi",
        $status,
        $current_location,
        $courier,
        $tracking_number,
        $estimated_delivery,
        $orderId
    );
}


if (!mysqli_stmt_execute($stmt)) {

    $error = mysqli_stmt_error($stmt);

    mysqli_stmt_close($stmt);

    die("Failed to update order: " . $error);
}

mysqli_stmt_close($stmt);


/* =========================================
   TRACKING HISTORY
========================================= */

$sql = "
    INSERT INTO tracking_history
    (
        order_id,
        status,
        location,
        note
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?
    )
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "isss",
    $orderId,
    $status,
    $current_location,
    $note
);

if (!mysqli_stmt_execute($stmt)) {

    $error = mysqli_stmt_error($stmt);

    mysqli_stmt_close($stmt);

    die("Failed to save tracking history: " . $error);
}

mysqli_stmt_close($stmt);


/* =========================================
   SHIPPED DATE
========================================= */

if ($status === "Shipped") {

    $sql = "
        UPDATE orders
        SET shipped_date = NOW()
        WHERE id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $orderId
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);
}


/* =========================================
   DELIVERED DATE
========================================= */

if ($status === "Delivered") {

    $sql = "
        UPDATE orders
        SET delivered_date = NOW()
        WHERE id = ?
    ";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $orderId
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);
}


/* =========================================
   REDIRECT
========================================= */

header(
    "Location: track_order_admin.php?id=" . $orderId
);

exit();

?>