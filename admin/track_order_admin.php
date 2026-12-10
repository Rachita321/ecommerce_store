<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

/* =========================================================
   CHECK ORDER ID
========================================================= */

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$id = (int) $_GET['id'];


/* =========================================================
   ASSIGN DELIVERY PARTNER
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $partner_id = (int) ($_POST['delivery_partner_id'] ?? 0);

    if ($partner_id <= 0) {
        die("Please select a delivery partner.");
    }

    /* Check if selected staff member is an active delivery partner */

    $check_sql = "
        SELECT id
        FROM staff
        WHERE id = ?
        AND role = 'delivery_partner'
        AND status = 'Active'
        LIMIT 1
    ";

    $check_stmt = mysqli_prepare($conn, $check_sql);

    if (!$check_stmt) {
        die("Database error: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $check_stmt,
        "i",
        $partner_id
    );

    mysqli_stmt_execute($check_stmt);

    $check_result = mysqli_stmt_get_result($check_stmt);

    $partner = mysqli_fetch_assoc($check_result);

    mysqli_stmt_close($check_stmt);


    if (!$partner) {

        die("Selected delivery partner is not active.");

    }


    /* Assign partner to order */

    $update_sql = "
        UPDATE orders
        SET delivery_partner_id = ?
        WHERE id = ?
    ";

    $update_stmt = mysqli_prepare($conn, $update_sql);

    if (!$update_stmt) {
        die("Database error: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $update_stmt,
        "ii",
        $partner_id,
        $id
    );

    if (!mysqli_stmt_execute($update_stmt)) {

        die(
            "Failed to assign delivery partner: " .
            mysqli_stmt_error($update_stmt)
        );

    }

    mysqli_stmt_close($update_stmt);


    /*
        After assigning the delivery partner,
        go back to Orders page.
    */

    header("Location: orders.php?assigned=success");
    exit();
}


/* =========================================================
   GET ORDER DETAILS
========================================================= */

$order_sql = "
    SELECT
        o.*,

        u.name AS customer_name,
        u.email AS customer_email,
        u.phone AS customer_phone,
        u.address AS customer_address,

        s.id AS delivery_id,
        s.name AS rider_name,
        s.phone AS rider_phone

    FROM orders o

    INNER JOIN users u
        ON o.user_id = u.id

    LEFT JOIN staff s
        ON o.delivery_partner_id = s.id
        AND s.role = 'delivery_partner'

    WHERE o.id = ?

    LIMIT 1
";

$order_stmt = mysqli_prepare($conn, $order_sql);

if (!$order_stmt) {
    die("Order query failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $order_stmt,
    "i",
    $id
);

mysqli_stmt_execute($order_stmt);

$order_result = mysqli_stmt_get_result($order_stmt);

$order = mysqli_fetch_assoc($order_result);

mysqli_stmt_close($order_stmt);


if (!$order) {
    die("Order not found.");
}


/* =========================================================
   GET DELIVERY PARTNERS
========================================================= */

$partners_sql = "
    SELECT
        id,
        name,
        phone

    FROM staff

    WHERE role = 'delivery_partner'
    AND status = 'Active'

    ORDER BY name ASC
";

$partners_result = mysqli_query(
    $conn,
    $partners_sql
);

if (!$partners_result) {
    die(
        "Delivery partner query failed: " .
        mysqli_error($conn)
    );
}


/* =========================================================
   GET ORDER ITEMS
========================================================= */

$item_sql = "
    SELECT
        p.id,
        p.name,
        p.image,
        oi.quantity,
        oi.price

    FROM order_items oi

    INNER JOIN products p
        ON oi.product_id = p.id

    WHERE oi.order_id = ?
";

$item_stmt = mysqli_prepare(
    $conn,
    $item_sql
);

if (!$item_stmt) {
    die("Order items query failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $item_stmt,
    "i",
    $id
);

mysqli_stmt_execute($item_stmt);

$item_result = mysqli_stmt_get_result($item_stmt);


/* =========================================================
   TRACKING HISTORY
========================================================= */

$tracking_sql = "
    SELECT *
    FROM tracking_history
    WHERE order_id = ?
    ORDER BY created_at ASC
";

$tracking_stmt = mysqli_prepare(
    $conn,
    $tracking_sql
);

if (!$tracking_stmt) {
    die(
        "Tracking history query failed: " .
        mysqli_error($conn)
    );
}

mysqli_stmt_bind_param(
    $tracking_stmt,
    "i",
    $id
);

mysqli_stmt_execute($tracking_stmt);

$tracking_result = mysqli_stmt_get_result(
    $tracking_stmt
);


/* =========================================================
   TRACKING STATUS
========================================================= */

$steps = [
    "Order Placed",
    "Processing",
    "Shipped",
    "Out for Delivery",
    "Delivered"
];


/*
    Use tracking_status if available.
    Otherwise use normal order status.
*/

$tracking_status = !empty($order['tracking_status'])
    ? $order['tracking_status']
    : ($order['status'] ?? 'Order Placed');


$currentIndex = array_search(
    $tracking_status,
    $steps
);

if ($currentIndex === false) {
    $currentIndex = 0;
}


/* =========================================================
   PROGRESS
========================================================= */

$progress = (
    ($currentIndex + 1) /
    count($steps)
) * 100;


/* =========================================================
   STATUS COLOR
========================================================= */

$statusColor = "#6c757d";

switch ($tracking_status) {

    case "Order Placed":
        $statusColor = "#6c757d";
        break;

    case "Processing":
        $statusColor = "#ff9800";
        break;

    case "Shipped":
        $statusColor = "#2196f3";
        break;

    case "Out for Delivery":
        $statusColor = "#9c27b0";
        break;

    case "Delivered":
        $statusColor = "#4caf50";
        break;

    case "Cancelled":
        $statusColor = "#f44336";
        break;
}


/* =========================================================
   DATE FORMAT
========================================================= */

function formatDate($date)
{
    if (empty($date)) {
        return "N/A";
    }

    return date(
        "d M Y h:i A",
        strtotime($date)
    );
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Track Order
    </title>

    <link
        rel="stylesheet"
        href="css/admin.css"
    >

    <link
        rel="stylesheet"
        href="css/track_admin.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

</head>


<body>


<div class="admin-container">


    <?php include "includes/sidebar.php"; ?>


    <div class="main">


        <?php include "includes/header.php"; ?>


        <div class="content">


            <div class="page-content">


                <!-- =========================================
                     PAGE HEADER
                ========================================== -->

                <div class="page-header">

                    <div>

                        <h1>
                            Track Order
                        </h1>

                        <p>
                            Manage delivery progress and customer information.
                        </p>

                    </div>


                    <div>

                        <a
                            href="orders.php"
                            class="back-btn"
                        >

                            <i class="fas fa-arrow-left"></i>

                            Back

                        </a>

                    </div>

                </div>



                <!-- =========================================
                     ORDER SUMMARY
                ========================================== -->

                <div class="summary-grid">


                    <div class="summary-box">

                        <i class="fas fa-box"></i>

                        <div>

                            <h3>
                                Order Number
                            </h3>

                            <h2>
                                <?= htmlspecialchars(
                                    $order['order_number']
                                    ?? ('#' . $order['id'])
                                ); ?>
                            </h2>

                        </div>

                    </div>



                    <div class="summary-box">

                        <i class="fas fa-money-bill-wave"></i>

                        <div>

                            <h3>
                                Total
                            </h3>

                            <h2>
                                Rs
                                <?= number_format(
                                    (float)$order['total'],
                                    2
                                ); ?>
                            </h2>

                        </div>

                    </div>



                    <div class="summary-box">

                        <i class="fas fa-truck"></i>

                        <div>

                            <h3>
                                Status
                            </h3>

                            <span
                                class="status-badge"
                                style="
                                    background: <?= $statusColor ?>;
                                "
                            >

                                <?= htmlspecialchars(
                                    $tracking_status
                                ); ?>

                            </span>

                        </div>

                    </div>



                    <div class="summary-box">

                        <i class="fas fa-calendar-check"></i>

                        <div>

                            <h3>
                                Estimated Delivery
                            </h3>

                            <h2>

                                <?= formatDate(
                                    $order['estimated_delivery']
                                    ?? ''
                                ); ?>

                            </h2>

                        </div>

                    </div>


                </div>



                <!-- =========================================
                     CUSTOMER + DELIVERY PARTNER
                ========================================== -->

                <div class="grid-2">


                    <!-- CUSTOMER -->

                    <div class="card">

                        <h2>

                            <i class="fas fa-user"></i>

                            Customer Information

                        </h2>


                        <table class="info-table">

                            <tr>

                                <td>
                                    Name
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['customer_name']
                                    ); ?>
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Email
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['customer_email']
                                    ); ?>
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Phone
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['customer_phone']
                                    ); ?>
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Address
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['customer_address']
                                    ); ?>
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Payment
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $order['payment_method']
                                        ?? 'N/A'
                                    ); ?>
                                </td>

                            </tr>


                            <tr>

                                <td>
                                    Payment Status
                                </td>

                                <td>

                                    <span class="payment-status">

                                        <?= htmlspecialchars(
                                            $order['payment_status']
                                            ?? 'N/A'
                                        ); ?>

                                    </span>

                                </td>

                            </tr>

                        </table>

                    </div>



                    <!-- DELIVERY PARTNER -->

                    <div class="card">

                        <h2>

                            <i class="fas fa-motorcycle"></i>

                            Delivery Partner

                        </h2>


                        <?php if (!empty($order['delivery_id'])): ?>


                            <div class="driver">


                                <div class="driver-icon">

                                    <i class="fas fa-user-circle"></i>

                                </div>


                                <div>

                                    <h3>

                                        <?= htmlspecialchars(
                                            $order['rider_name']
                                        ); ?>

                                    </h3>


                                    <?php if (!empty($order['rider_phone'])): ?>

                                        <p>

                                            <i class="fas fa-phone"></i>

                                            <?= htmlspecialchars(
                                                $order['rider_phone']
                                            ); ?>

                                        </p>

                                    <?php endif; ?>


                                    <p>

                                        <i class="fas fa-check-circle"></i>

                                        Assigned

                                    </p>


                                </div>

                            </div>


                            <!-- CHANGE PARTNER -->

                            <form
                                method="POST"
                                style="margin-top:20px;"
                            >

                                <label>
                                    Change Delivery Partner
                                </label>


                                <select
                                    name="delivery_partner_id"
                                    required
                                >

                                    <option value="">
                                        Select Delivery Partner
                                    </option>


                                    <?php

                                    mysqli_data_seek(
                                        $partners_result,
                                        0
                                    );

                                    while (
                                        $partner =
                                        mysqli_fetch_assoc(
                                            $partners_result
                                        )
                                    ):

                                    ?>

                                        <option
                                            value="<?= (int)$partner['id']; ?>"
                                            <?= (
                                                (int)$order['delivery_partner_id']
                                                ===
                                                (int)$partner['id']
                                            )
                                                ? 'selected'
                                                : ''
                                            ?>
                                        >

                                            <?= htmlspecialchars(
                                                $partner['name']
                                            ); ?>

                                            <?php if (!empty($partner['phone'])): ?>

                                                -
                                                <?= htmlspecialchars(
                                                    $partner['phone']
                                                ); ?>

                                            <?php endif; ?>

                                        </option>

                                    <?php endwhile; ?>

                                </select>


                                <button
                                    type="submit"
                                    class="save-btn"
                                    style="margin-top:15px;"
                                >

                                    <i class="fas fa-save"></i>

                                    Update Delivery Partner

                                </button>

                            </form>


                        <?php else: ?>


                            <!-- NO RIDER -->

                            <form
                                method="POST"
                            >

                                <input
                                    type="hidden"
                                    name="order_id"
                                    value="<?= $id; ?>"
                                >


                                <label>
                                    Select Delivery Partner
                                </label>


                                <select
                                    name="delivery_partner_id"
                                    required
                                >

                                    <option value="">
                                        Choose Delivery Partner
                                    </option>


                                    <?php

                                    mysqli_data_seek(
                                        $partners_result,
                                        0
                                    );

                                    while (
                                        $partner =
                                        mysqli_fetch_assoc(
                                            $partners_result
                                        )
                                    ):

                                    ?>

                                        <option
                                            value="<?= (int)$partner['id']; ?>"
                                        >

                                            <?= htmlspecialchars(
                                                $partner['name']
                                            ); ?>

                                            <?php if (!empty($partner['phone'])): ?>

                                                -
                                                <?= htmlspecialchars(
                                                    $partner['phone']
                                                ); ?>

                                            <?php endif; ?>

                                        </option>

                                    <?php endwhile; ?>

                                </select>


                                <button
                                    type="submit"
                                    class="save-btn"
                                    style="margin-top:15px;"
                                >

                                    <i class="fas fa-truck"></i>

                                    Assign Delivery Partner

                                </button>

                            </form>


                        <?php endif; ?>


                    </div>

                </div>



                <!-- =========================================
                     DELIVERY PROGRESS
                ========================================== -->

                <div class="card">

                    <h2>

                        <i class="fas fa-route"></i>

                        Delivery Progress

                    </h2>


                    <div class="progress-header">

                        <span>
                            Current Status
                        </span>

                        <strong>

                            <?= htmlspecialchars(
                                $tracking_status
                            ); ?>

                        </strong>

                    </div>


                    <div class="progress">

                        <div
                            class="progress-fill"
                            style="
                                width: <?= $progress ?>%;
                            "
                        ></div>

                    </div>


                    <p class="progress-percent">

                        <?= round($progress); ?>% Complete

                    </p>

                </div>



                <!-- =========================================
                     TRACKING TIMELINE
                ========================================== -->

                <div class="card">

                    <h2>

                        <i class="fas fa-shipping-fast"></i>

                        Tracking Timeline

                    </h2>


                    <div class="timeline">


                        <?php foreach (
                            $steps as $index => $step
                        ):

                            $active =
                                $index <= $currentIndex
                                    ? "active"
                                    : "";

                        ?>


                            <div
                                class="timeline-item <?= $active ?>"
                            >


                                <div class="timeline-icon">


                                    <?php

                                    if (
                                        $index < $currentIndex
                                    ) {

                                        echo "<i class='fas fa-check'></i>";

                                    } elseif (
                                        $index == $currentIndex
                                    ) {

                                        echo "<i class='fas fa-truck'></i>";

                                    } else {

                                        echo "<i class='far fa-circle'></i>";

                                    }

                                    ?>


                                </div>


                                <div>

                                    <h3>
                                        <?= htmlspecialchars(
                                            $step
                                        ); ?>
                                    </h3>


                                    <?php if (
                                        $index == $currentIndex
                                    ): ?>

                                        <small>
                                            Current Status
                                        </small>

                                    <?php endif; ?>

                                </div>


                            </div>


                        <?php endforeach; ?>


                    </div>

                </div>



                <!-- =========================================
                     ORDERED PRODUCTS
                ========================================== -->

                <div class="card">

                    <h2>

                        <i class="fas fa-box-open"></i>

                        Ordered Products

                    </h2>


                    <table class="product-table">

                        <tr>

                            <th>
                                Image
                            </th>

                            <th>
                                Product
                            </th>

                            <th>
                                Qty
                            </th>

                            <th>
                                Price
                            </th>

                            <th>
                                Total
                            </th>

                        </tr>


                        <?php

                        $grandTotal = 0;

                        while (
                            $item =
                            mysqli_fetch_assoc(
                                $item_result
                            )
                        ):

                            $total =
                                (float)$item['price']
                                *
                                (int)$item['quantity'];

                            $grandTotal += $total;

                        ?>


                            <tr>


                                <td>

                                    <img
                                        src="../images/<?= htmlspecialchars(
                                            $item['image']
                                        ); ?>"
                                        class="product-img"
                                        alt="Product"
                                    >

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $item['name']
                                    ); ?>

                                </td>


                                <td>

                                    <?= (int)$item['quantity']; ?>

                                </td>


                                <td>

                                    Rs
                                    <?= number_format(
                                        (float)$item['price'],
                                        2
                                    ); ?>

                                </td>


                                <td>

                                    <strong>

                                        Rs
                                        <?= number_format(
                                            $total,
                                            2
                                        ); ?>

                                    </strong>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    </table>

                </div>



                <!-- =========================================
                     TRACKING HISTORY
                ========================================== -->

                <div class="card">

                    <h2>

                        <i class="fas fa-history"></i>

                        Tracking History

                    </h2>


                    <table class="history-table">

                        <tr>

                            <th>
                                Status
                            </th>

                            <th>
                                Location
                            </th>

                            <th>
                                Note
                            </th>

                            <th>
                                Date
                            </th>

                        </tr>


                        <?php

                        while (
                            $row =
                            mysqli_fetch_assoc(
                                $tracking_result
                            )
                        ):

                        ?>


                            <tr>

                                <td>

                                    <?= htmlspecialchars(
                                        $row['status']
                                    ); ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $row['location']
                                        ?? 'N/A'
                                    ); ?>

                                </td>


                                <td>

                                    <?= htmlspecialchars(
                                        $row['note']
                                        ?? ''
                                    ); ?>

                                </td>


                                <td>

                                    <?= formatDate(
                                        $row['created_at']
                                    ); ?>

                                </td>

                            </tr>


                        <?php endwhile; ?>


                    </table>

                </div>



                <!-- =========================================
                     ORDER SUMMARY
                ========================================== -->

                <div class="card">

                    <h2>

                        <i class="fas fa-file-invoice"></i>

                        Order Summary

                    </h2>


                    <div class="summary-list">


                        <div>

                            <span>
                                Subtotal
                            </span>

                            <strong>

                                Rs
                                <?= number_format(
                                    $grandTotal,
                                    2
                                ); ?>

                            </strong>

                        </div>


                        <div>

                            <span>
                                Delivery Charge
                            </span>

                            <strong>
                                Rs 0.00
                            </strong>

                        </div>


                        <div class="total">

                            <span>
                                Total Paid
                            </span>

                            <strong>

                                Rs
                                <?= number_format(
                                    (float)$order['total'],
                                    2
                                ); ?>

                            </strong>

                        </div>


                    </div>

                </div>



                <!-- =========================================
                     DELIVERY LOCATION
                ========================================== -->

                <div class="card">

                    <h2>

                        <i class="fas fa-map-marker-alt"></i>

                        Delivery Location

                    </h2>


                    <iframe
                        src="https://www.google.com/maps?q=<?= urlencode(
                            ($order['customer_address'] ?? '')
                            . ', Nepal'
                        ); ?>&output=embed"
                        width="100%"
                        height="450"
                        style="
                            border:0;
                            border-radius:12px;
                        "
                        loading="lazy"
                        allowfullscreen
                    ></iframe>

                </div>



                <!-- =========================================
                     UPDATE TRACKING
                ========================================== -->

                <div class="card">

                    <h2>

                        <i class="fas fa-edit"></i>

                        Update Tracking

                    </h2>


                    <form
                        action="update_tracking.php"
                        method="POST"
                    >


                        <input
                            type="hidden"
                            name="order_id"
                            value="<?= $order['id']; ?>"
                        >


                        <div class="form-grid">


                            <div>

                                <label>
                                    Tracking Status
                                </label>


                                <select
                                    name="tracking_status"
                                >

                                    <?php foreach (
                                        $steps as $step
                                    ): ?>

                                        <option
                                            value="<?= htmlspecialchars(
                                                $step
                                            ); ?>"
                                            <?= (
                                                $tracking_status
                                                ===
                                                $step
                                            )
                                                ? 'selected'
                                                : ''
                                            ?>
                                        >

                                            <?= htmlspecialchars(
                                                $step
                                            ); ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>



                            <div>

                                <label>
                                    Courier
                                </label>

                                <input
                                    type="text"
                                    name="courier"
                                    value="<?= htmlspecialchars(
                                        $order['courier']
                                        ?? ''
                                    ); ?>"
                                >

                            </div>



                            <div>

                                <label>
                                    Tracking Number
                                </label>

                                <input
                                    type="text"
                                    name="tracking_number"
                                    value="<?= htmlspecialchars(
                                        $order['tracking_number']
                                        ?? ''
                                    ); ?>"
                                >

                            </div>



                            <div>

                                <label>
                                    Current Location
                                </label>

                                <input
                                    type="text"
                                    name="current_location"
                                    value="<?= htmlspecialchars(
                                        $order['current_location']
                                        ?? ''
                                    ); ?>"
                                >

                            </div>



                            <div>

                                <label>
                                    Estimated Delivery
                                </label>

                                <input
                                    type="date"
                                    name="estimated_delivery"
                                    value="<?= htmlspecialchars(
                                        $order['estimated_delivery']
                                        ?? ''
                                    ); ?>"
                                >

                            </div>



                            <div>

                                <label>
                                    Delivery Partner
                                </label>


                                <select
                                    name="delivery_partner_id"
                                >

                                    <option value="">
                                        Select Rider
                                    </option>


                                    <?php

                                    mysqli_data_seek(
                                        $partners_result,
                                        0
                                    );

                                    while (
                                        $p =
                                        mysqli_fetch_assoc(
                                            $partners_result
                                        )
                                    ):

                                    ?>


                                        <option
                                            value="<?= (int)$p['id']; ?>"
                                            <?= (
                                                (int)($order['delivery_partner_id'] ?? 0)
                                                ===
                                                (int)$p['id']
                                            )
                                                ? 'selected'
                                                : ''
                                            ?>
                                        >

                                            <?= htmlspecialchars(
                                                $p['name']
                                            ); ?>

                                            <?php if (
                                                !empty(
                                                    $p['phone']
                                                )
                                            ): ?>

                                                -
                                                <?= htmlspecialchars(
                                                    $p['phone']
                                                ); ?>

                                            <?php endif; ?>

                                        </option>


                                    <?php endwhile; ?>


                                </select>

                            </div>


                        </div>


                        <label>
                            Tracking Note
                        </label>


                        <textarea
                            name="note"
                            rows="4"
                            placeholder="Example: Parcel reached Kathmandu hub..."
                        ></textarea>


                        <br><br>


                        <button
                            type="submit"
                            class="save-btn"
                        >

                            <i class="fas fa-save"></i>

                            Update Tracking

                        </button>


                    </form>

                </div>



                <!-- =========================================
                     BOTTOM BUTTONS
                ========================================== -->

                <div class="bottom-buttons">


                    <a
                        href="invoice.php?id=<?= $order['id']; ?>"
                        class="invoice-btn"
                    >

                        <i class="fas fa-file-invoice"></i>

                        Print Invoice

                    </a>


                    <a
                        href="orders.php"
                        class="back-btn"
                    >

                        <i class="fas fa-arrow-left"></i>

                        Back to Orders

                    </a>


                </div>


            </div>

        </div>

    </div>

</div>


<?php include "includes/footer.php"; ?>


</body>

</html>