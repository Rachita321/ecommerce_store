<?php

session_start();

/* =========================================================
   DELIVERY PARTNER LOGIN CHECK
========================================================= */

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login.php");
    exit();
}

/* =========================================================
   DELIVERY PARTNER ONLY
========================================================= */

if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'delivery_partner'
) {
    header("Location: ../dashboard.php");
    exit();
}

/* =========================================================
   DATABASE
========================================================= */

include "../../php/db.php";

$delivery_partner_id = (int)$_SESSION['staff_id'];

/* =========================================================
   CHECK ORDER ID
========================================================= */

if (
    !isset($_GET['order_id']) ||
    !is_numeric($_GET['order_id'])
) {
    header("Location: delivery_history.php");
    exit();
}

$order_id = (int)$_GET['order_id'];

if ($order_id <= 0) {
    header("Location: delivery_history.php");
    exit();
}

/* =========================================================
   GET ORDER
   ONLY THIS DELIVERY PARTNER'S ORDER
========================================================= */

$order_sql = "
    SELECT
        id,
        order_number,
        fullname,
        phone,
        address,
        city,
        province,
        total,
        payment_method,
        payment_status,
        status,
        tracking_status,
        tracking_number,
        current_location,
        estimated_delivery,
        order_date,
        shipped_date,
        delivered_date
    FROM orders
    WHERE id = ?
      AND delivery_partner_id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $order_sql);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $order_id,
    $delivery_partner_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$order = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

/* =========================================================
   ORDER NOT FOUND
========================================================= */

if (!$order) {
    die("Order not found or this order is not assigned to you.");
}

/* =========================================================
   GET TRACKING HISTORY
========================================================= */

$history = [];

$history_sql = "
    SELECT
        id,
        status,
        location,
        note,
        created_at
    FROM tracking_history
    WHERE order_id = ?
    ORDER BY created_at DESC, id DESC
";

$history_stmt = mysqli_prepare($conn, $history_sql);

if ($history_stmt) {

    mysqli_stmt_bind_param(
        $history_stmt,
        "i",
        $order_id
    );

    mysqli_stmt_execute($history_stmt);

    $history_result = mysqli_stmt_get_result(
        $history_stmt
    );

    while ($history_row = mysqli_fetch_assoc($history_result)) {
        $history[] = $history_row;
    }

    mysqli_stmt_close($history_stmt);
}

/* =========================================================
   STATUS HELPERS
========================================================= */

function getStatusClass($status)
{
    switch ($status) {

        case 'Order Placed':
            return 'placed';

        case 'Processing':
            return 'processing';

        case 'Shipped':
            return 'shipped';

        case 'Out for Delivery':
            return 'out-delivery';

        case 'Delivered':
            return 'delivered';

        case 'Cancelled':
            return 'cancelled';

        case 'Failed':
            return 'failed';

        default:
            return 'default';
    }
}


function getStatusIcon($status)
{
    switch ($status) {

        case 'Order Placed':
            return 'bi-bag-check';

        case 'Processing':
            return 'bi-box-seam';

        case 'Shipped':
            return 'bi-truck';

        case 'Out for Delivery':
            return 'bi-bicycle';

        case 'Delivered':
            return 'bi-check-circle-fill';

        case 'Cancelled':
            return 'bi-x-circle-fill';

        case 'Failed':
            return 'bi-exclamation-circle-fill';

        default:
            return 'bi-circle';
    }
}


/* =========================================================
   FORMAT DATE
========================================================= */

function formatDateTime($date)
{
    if (empty($date)) {
        return '-';
    }

    $timestamp = strtotime($date);

    if (!$timestamp) {
        return '-';
    }

    return date('M d, Y h:i A', $timestamp);
}


/* =========================================================
   CURRENT STATUS
========================================================= */

$current_status = trim(
    $order['tracking_status'] ?? ''
);

if ($current_status === '') {
    $current_status = trim(
        $order['status'] ?? ''
    );
}

if ($current_status === '') {
    $current_status = 'Order Placed';
}

$status_class = getStatusClass($current_status);
$status_icon = getStatusIcon($current_status);


/* =========================================================
   PAYMENT STATUS
========================================================= */

$payment_status = strtolower(
    trim($order['payment_status'] ?? '')
);

if ($payment_status === 'paid') {
    $payment_class = 'paid';
    $payment_text = 'Paid';
} else {
    $payment_class = 'pending';
    $payment_text = !empty($order['payment_status'])
        ? $order['payment_status']
        : 'Pending';
}


/* =========================================================
   FULL ADDRESS
========================================================= */

$full_address = [];

if (!empty($order['address'])) {
    $full_address[] = $order['address'];
}

if (!empty($order['city'])) {
    $full_address[] = $order['city'];
}

if (!empty($order['province'])) {
    $full_address[] = $order['province'];
}

$display_address = !empty($full_address)
    ? implode(', ', $full_address)
    : '-';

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
        Delivery Details | GlowCare
    </title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <link
        rel="stylesheet"
        href="../css/delivery_details.css"
    >

</head>

<body>

<div class="page-container">

    <!-- =====================================================
         TOP HEADER
    ====================================================== -->

    <div class="top-header">

        <a
            href="delivery_history.php"
            class="back-link"
        >

            <i class="bi bi-arrow-left"></i>

            Delivery History

        </a>

        <div class="brand">

            <i class="bi bi-leaf-fill"></i>

            <span>
                GlowCare
            </span>

        </div>

    </div>


    <!-- =====================================================
         PAGE HEADER
    ====================================================== -->

    <div class="page-header">

        <div>

            <span class="page-label">
                DELIVERY INFORMATION
            </span>

            <h1>
                Delivery Details
            </h1>

            <p>
                View complete order and delivery tracking information.
            </p>

        </div>

        <div class="order-number-box">

            <span>
                Order
            </span>

            <strong>
                #
                <?= htmlspecialchars(
                    $order['order_number'] ?: $order['id']
                ); ?>
            </strong>

        </div>

    </div>


    <!-- =====================================================
         CURRENT STATUS
    ====================================================== -->

    <div class="status-banner <?= htmlspecialchars($status_class); ?>">

        <div class="status-banner-icon">

            <i class="bi <?= htmlspecialchars($status_icon); ?>"></i>

        </div>

        <div class="status-banner-content">

            <span>
                Current Delivery Status
            </span>

            <strong>
                <?= htmlspecialchars($current_status); ?>
            </strong>

        </div>

    </div>


    <!-- =====================================================
         MAIN GRID
    ====================================================== -->

    <div class="details-grid">


        <!-- =================================================
             CUSTOMER INFORMATION
        ================================================== -->

        <div class="details-card">

            <div class="card-title">

                <i class="bi bi-person"></i>

                <h2>
                    Customer Information
                </h2>

            </div>

            <div class="info-list">

                <div class="info-row">

                    <span>
                        <i class="bi bi-person-fill"></i>
                        Customer
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $order['fullname'] ?? '-'
                        ); ?>
                    </strong>

                </div>


                <div class="info-row">

                    <span>
                        <i class="bi bi-telephone-fill"></i>
                        Phone
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $order['phone'] ?? '-'
                        ); ?>
                    </strong>

                </div>


                <div class="info-row address-row">

                    <span>
                        <i class="bi bi-geo-alt-fill"></i>
                        Delivery Address
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $display_address
                        ); ?>
                    </strong>

                </div>

            </div>

        </div>


        <!-- =================================================
             PAYMENT INFORMATION
        ================================================== -->

        <div class="details-card">

            <div class="card-title">

                <i class="bi bi-credit-card"></i>

                <h2>
                    Payment Information
                </h2>

            </div>

            <div class="info-list">

                <div class="info-row">

                    <span>
                        Payment Method
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $order['payment_method'] ?? '-'
                        ); ?>
                    </strong>

                </div>


                <div class="info-row">

                    <span>
                        Payment Status
                    </span>

                    <span
                        class="payment-badge <?= htmlspecialchars($payment_class); ?>"
                    >
                        <i
                            class="bi <?= $payment_class === 'paid'
                                ? 'bi-check-circle-fill'
                                : 'bi-clock-fill'; ?>"
                        ></i>

                        <?= htmlspecialchars($payment_text); ?>

                    </span>

                </div>


                <div class="info-row">

                    <span>
                        Order Total
                    </span>

                    <strong class="order-total">

                        Rs.
                        <?= number_format(
                            (float)$order['total'],
                            2
                        ); ?>

                    </strong>

                </div>

            </div>

        </div>


        <!-- =================================================
             DELIVERY INFORMATION
        ================================================== -->

        <div class="details-card">

            <div class="card-title">

                <i class="bi bi-truck"></i>

                <h2>
                    Delivery Information
                </h2>

            </div>

            <div class="info-list">

                <div class="info-row">

                    <span>
                        Tracking Number
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $order['tracking_number'] ?? '-'
                        ); ?>
                    </strong>

                </div>


                <div class="info-row">

                    <span>
                        Current Location
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $order['current_location'] ?? '-'
                        ); ?>
                    </strong>

                </div>


                <div class="info-row">

                    <span>
                        Estimated Delivery
                    </span>

                    <strong>

                        <?php if (!empty($order['estimated_delivery'])): ?>

                            <?= date(
                                'M d, Y',
                                strtotime(
                                    $order['estimated_delivery']
                                )
                            ); ?>

                        <?php else: ?>

                            -

                        <?php endif; ?>

                    </strong>

                </div>

            </div>

        </div>


        <!-- =================================================
             ORDER DATES
        ================================================== -->

        <div class="details-card">

            <div class="card-title">

                <i class="bi bi-calendar-event"></i>

                <h2>
                    Order Dates
                </h2>

            </div>

            <div class="info-list">

                <div class="info-row">

                    <span>
                        Order Date
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            formatDateTime(
                                $order['order_date'] ?? null
                            )
                        ); ?>
                    </strong>

                </div>


                <div class="info-row">

                    <span>
                        Shipped Date
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            formatDateTime(
                                $order['shipped_date'] ?? null
                            )
                        ); ?>
                    </strong>

                </div>


                <div class="info-row">

                    <span>
                        Delivered Date
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            formatDateTime(
                                $order['delivered_date'] ?? null
                            )
                        ); ?>
                    </strong>

                </div>

            </div>

        </div>

    </div>


    <!-- =====================================================
         TRACKING HISTORY
    ====================================================== -->

    <div class="tracking-card">

        <div class="card-title">

            <i class="bi bi-clock-history"></i>

            <h2>
                Delivery Tracking History
            </h2>

        </div>


        <?php if (!empty($history)): ?>

            <div class="timeline">

                <?php foreach ($history as $history_row): ?>

                    <?php

                    $history_status =
                        trim(
                            $history_row['status'] ?? ''
                        );

                    $history_class =
                        getStatusClass(
                            $history_status
                        );

                    $history_icon =
                        getStatusIcon(
                            $history_status
                        );

                    ?>

                    <div class="timeline-item">

                        <div
                            class="timeline-icon <?= htmlspecialchars($history_class); ?>"
                        >

                            <i
                                class="bi <?= htmlspecialchars($history_icon); ?>"
                            ></i>

                        </div>


                        <div class="timeline-content">

                            <div class="timeline-top">

                                <div>

                                    <h3>
                                        <?= htmlspecialchars(
                                            $history_status ?: 'Status Updated'
                                        ); ?>
                                    </h3>

                                    <?php if (!empty($history_row['location'])): ?>

                                        <span class="timeline-location">

                                            <i class="bi bi-geo-alt"></i>

                                            <?= htmlspecialchars(
                                                $history_row['location']
                                            ); ?>

                                        </span>

                                    <?php endif; ?>

                                </div>

                                <time>

                                    <?= htmlspecialchars(
                                        formatDateTime(
                                            $history_row['created_at'] ?? null
                                        )
                                    ); ?>

                                </time>

                            </div>


                            <?php if (!empty($history_row['note'])): ?>

                                <p class="timeline-note">

                                    <i class="bi bi-chat-left-text"></i>

                                    <?= nl2br(
                                        htmlspecialchars(
                                            $history_row['note']
                                        )
                                    ); ?>

                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-history">

                <div class="empty-icon">

                    <i class="bi bi-clock-history"></i>

                </div>

                <h3>
                    No Tracking History
                </h3>

                <p>
                    No delivery tracking updates have been recorded for this order yet.
                </p>

            </div>

        <?php endif; ?>

    </div>


    <!-- =====================================================
         BOTTOM ACTIONS
    ====================================================== -->

    <div class="bottom-actions">

        <a
            href="delivery_history.php"
            class="secondary-btn"
        >

            <i class="bi bi-arrow-left"></i>

            Back to Delivery History

        </a>


        <?php if (
            $current_status !== 'Delivered' &&
            $current_status !== 'Cancelled' &&
            $current_status !== 'Failed'
        ): ?>

            <a
                href="update_status.php?order_id=<?= (int)$order['id']; ?>"
                class="primary-btn"
            >

                <i class="bi bi-pencil-square"></i>

                Update Delivery Status

            </a>

        <?php endif; ?>

    </div>

</div>

</body>

</html>