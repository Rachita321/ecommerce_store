<?php

session_start();

/* =========================================================
   DELIVERY PARTNER AUTHENTICATION
========================================================= */

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login.php");
    exit();
}

if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'delivery_partner'
) {
    header("Location: ../dashboard.php");
    exit();
}

include "../../php/db.php";


/* =========================================================
   DELIVERY PARTNER INFORMATION
========================================================= */

$delivery_partner_id = (int) $_SESSION['staff_id'];

$staff_name = $_SESSION['staff_name'] ?? 'Delivery Partner';


/* =========================================================
   FILTER
========================================================= */

$filter = isset($_GET['filter'])
    ? trim($_GET['filter'])
    : 'all';

$allowed_filters = [
    'all',
    'delivered',
    'cancelled'
];

if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'all';
}


/* =========================================================
   BUILD STATUS CONDITION
========================================================= */

$status_condition = "";

if ($filter === 'delivered') {

    $status_condition = "
        AND (
            o.tracking_status = 'Delivered'
            OR o.status = 'Delivered'
        )
    ";

} elseif ($filter === 'cancelled') {

    $status_condition = "
        AND (
            o.tracking_status = 'Cancelled'
            OR o.status = 'Cancelled'
            OR o.tracking_status = 'Failed'
            OR o.status = 'Failed'
        )
    ";

} else {

    $status_condition = "
        AND (
            o.tracking_status IN ('Delivered', 'Cancelled', 'Failed')
            OR o.status IN ('Delivered', 'Cancelled', 'Failed')
        )
    ";
}


/* =========================================================
   GET DELIVERY HISTORY
========================================================= */

$sql = "
    SELECT
        o.id,
        o.order_number,
        o.fullname,
        o.phone,
        o.address,
        o.city,
        o.province,
        o.total,
        o.payment_method,
        o.payment_status,
        o.status,
        o.tracking_status,
        o.tracking_number,
        o.current_location,
        o.estimated_delivery,
        o.order_date,
        o.shipped_date,
        o.delivered_date

    FROM orders o

    WHERE o.delivery_partner_id = ?

    $status_condition

    ORDER BY
        COALESCE(o.delivered_date, o.order_date) DESC,
        o.id DESC
";


$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $delivery_partner_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


/* =========================================================
   HISTORY COUNTS
========================================================= */

$count_sql = "
    SELECT

        COUNT(*) AS total_history,

        SUM(
            tracking_status = 'Delivered'
            OR status = 'Delivered'
        ) AS delivered_count,

        SUM(
            tracking_status IN ('Cancelled', 'Failed')
            OR status IN ('Cancelled', 'Failed')
        ) AS cancelled_count

    FROM orders

    WHERE delivery_partner_id = ?

    AND (
        tracking_status IN (
            'Delivered',
            'Cancelled',
            'Failed'
        )
        OR status IN (
            'Delivered',
            'Cancelled',
            'Failed'
        )
    )
";

$count_stmt = mysqli_prepare($conn, $count_sql);

if (!$count_stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $count_stmt,
    "i",
    $delivery_partner_id
);

mysqli_stmt_execute($count_stmt);

$count_result = mysqli_stmt_get_result($count_stmt);

$count_data = mysqli_fetch_assoc($count_result);

$total_history = (int) (
    $count_data['total_history'] ?? 0
);

$delivered_count = (int) (
    $count_data['delivered_count'] ?? 0
);

$cancelled_count = (int) (
    $count_data['cancelled_count'] ?? 0
);

mysqli_stmt_close($count_stmt);


/* =========================================================
   HELPER FUNCTIONS
========================================================= */

function getHistoryStatus($row)
{
    $tracking = trim(
        $row['tracking_status'] ?? ''
    );

    $status = trim(
        $row['status'] ?? ''
    );

    if (
        $tracking === 'Cancelled' ||
        $status === 'Cancelled'
    ) {
        return 'Cancelled';
    }

    if (
        $tracking === 'Failed' ||
        $status === 'Failed'
    ) {
        return 'Failed';
    }

    if (
        $tracking === 'Delivered' ||
        $status === 'Delivered'
    ) {
        return 'Delivered';
    }

    return $tracking ?: $status ?: 'Completed';
}


function getHistoryDate($row)
{
    $status = getHistoryStatus($row);

    if (
        $status === 'Delivered' &&
        !empty($row['delivered_date'])
    ) {
        return $row['delivered_date'];
    }

    if (!empty($row['order_date'])) {
        return $row['order_date'];
    }

    return null;
}


function formatHistoryDate($date)
{
    if (empty($date)) {
        return '-';
    }

    $timestamp = strtotime($date);

    if (!$timestamp) {
        return htmlspecialchars($date);
    }

    return date(
        'M d, Y',
        $timestamp
    );
}


function formatHistoryTime($date)
{
    if (empty($date)) {
        return '';
    }

    $timestamp = strtotime($date);

    if (!$timestamp) {
        return '';
    }

    return date(
        'h:i A',
        $timestamp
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
        Delivery History | GlowCare
    </title>


    <!-- Bootstrap Icons -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- Delivery History CSS -->

    <link
        rel="stylesheet"
        href="../css/delivery_history.css"
    >

</head>


<body>


<!-- =====================================================
     TOPBAR
===================================================== -->

<div class="topbar">

    <div class="brand">

        <i class="bi bi-leaf"></i>

        <span>
            GlowCare
        </span>

    </div>


    <div class="user-area">

        <div class="user-icon">

            <i class="bi bi-truck"></i>

        </div>


        <div class="user-info">

            <span>
                Welcome back
            </span>

            <strong>
                <?= htmlspecialchars($staff_name); ?>
            </strong>

        </div>


        <a
            href="../logout.php"
            class="logout"
        >

            <i class="bi bi-box-arrow-right"></i>

            Logout

        </a>

    </div>

</div>


<!-- =====================================================
     MAIN
===================================================== -->

<div class="container">


    <!-- PAGE HEADER -->

    <div class="page-header">

        <div>

            <div class="back-link-wrapper">

                <a
                    href="dashboard.php"
                    class="back-link"
                >

                    <i class="bi bi-arrow-left"></i>

                    Back to Dashboard

                </a>

            </div>


            <h1>

                <i class="bi bi-clock-history"></i>

                Delivery History

            </h1>


            <p>

                View your completed and cancelled delivery orders.

            </p>

        </div>

    </div>


    <!-- =================================================
         STATISTICS
    ================================================== -->

    <div class="history-cards">


        <div class="history-card">

            <div class="history-icon">

                <i class="bi bi-clock-history"></i>

            </div>

            <div>

                <h2>
                    <?= $total_history; ?>
                </h2>

                <p>
                    Total History
                </p>

            </div>

        </div>


        <div class="history-card delivered-card">

            <div class="history-icon">

                <i class="bi bi-check-circle"></i>

            </div>

            <div>

                <h2>
                    <?= $delivered_count; ?>
                </h2>

                <p>
                    Delivered
                </p>

            </div>

        </div>


        <div class="history-card cancelled-card">

            <div class="history-icon">

                <i class="bi bi-x-circle"></i>

            </div>

            <div>

                <h2>
                    <?= $cancelled_count; ?>
                </h2>

                <p>
                    Cancelled / Failed
                </p>

            </div>

        </div>

    </div>


    <!-- =================================================
         FILTERS
    ================================================== -->

    <div class="filter-card">

        <div class="filter-title">

            <i class="bi bi-funnel"></i>

            Filter History

        </div>


        <div class="filter-buttons">

            <a
                href="delivery_history.php?filter=all"
                class="
                    filter-btn
                    <?= $filter === 'all' ? 'active' : ''; ?>
                "
            >

                <i class="bi bi-list-ul"></i>

                All

            </a>


            <a
                href="delivery_history.php?filter=delivered"
                class="
                    filter-btn
                    <?= $filter === 'delivered' ? 'active' : ''; ?>
                "
            >

                <i class="bi bi-check-circle"></i>

                Delivered

            </a>


            <a
                href="delivery_history.php?filter=cancelled"
                class="
                    filter-btn
                    <?= $filter === 'cancelled' ? 'active' : ''; ?>
                "
            >

                <i class="bi bi-x-circle"></i>

                Cancelled / Failed

            </a>

        </div>

    </div>


    <!-- =================================================
         HISTORY TABLE
    ================================================== -->

    <div class="history-card-container">


        <div class="history-title">

            <div>

                <h2>

                    <i class="bi bi-truck"></i>

                    Delivery Records

                </h2>

                <p>
                    Your completed delivery activity
                </p>

            </div>

        </div>


        <div class="table-wrapper">


            <?php if (mysqli_num_rows($result) > 0): ?>


                <table>

                    <thead>

                        <tr>

                            <th>
                                Order
                            </th>

                            <th>
                                Customer
                            </th>

                            <th>
                                Phone
                            </th>

                            <th>
                                Delivery Date
                            </th>

                            <th>
                                Total
                            </th>

                            <th>
                                Payment
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php while (
                        $row = mysqli_fetch_assoc($result)
                    ): ?>


                        <?php

                        $history_status =
                            getHistoryStatus($row);

                        $history_date =
                            getHistoryDate($row);


                        $status_class =
                            'delivered';

                        $status_icon =
                            'bi-check-circle';


                        if (
                            $history_status ===
                            'Cancelled'
                        ) {

                            $status_class =
                                'cancelled';

                            $status_icon =
                                'bi-x-circle';

                        } elseif (
                            $history_status ===
                            'Failed'
                        ) {

                            $status_class =
                                'failed';

                            $status_icon =
                                'bi-exclamation-circle';
                        }

                        ?>


                        <tr>


                            <!-- ORDER -->

                            <td>

                                <span
                                    class="order-number"
                                >

                                    #

                                    <?= htmlspecialchars(
                                        $row['order_number']
                                        ?: $row['id']
                                    ); ?>

                                </span>


                                <?php if (
                                    !empty(
                                        $row['tracking_number']
                                    )
                                ): ?>

                                    <small
                                        class="tracking-number"
                                    >

                                        Tracking:
                                        <?= htmlspecialchars(
                                            $row['tracking_number']
                                        ); ?>

                                    </small>

                                <?php endif; ?>

                            </td>


                            <!-- CUSTOMER -->

                            <td>

                                <span
                                    class="customer"
                                >

                                    <?= htmlspecialchars(
                                        $row['fullname']
                                    ); ?>

                                </span>


                                <small
                                    class="customer-address"
                                >

                                    <?= htmlspecialchars(
                                        $row['city']
                                        ?? ''
                                    ); ?>

                                </small>

                            </td>


                            <!-- PHONE -->

                            <td>

                                <span
                                    class="phone"
                                >

                                    <i class="bi bi-telephone"></i>

                                    <?= htmlspecialchars(
                                        $row['phone']
                                        ?? '-'
                                    ); ?>

                                </span>

                            </td>


                            <!-- DATE -->

                            <td>

                                <div class="date">

                                    <strong>

                                        <?= formatHistoryDate(
                                            $history_date
                                        ); ?>

                                    </strong>


                                    <?php if (
                                        !empty(
                                            $history_date
                                        )
                                    ): ?>

                                        <small>

                                            <?= formatHistoryTime(
                                                $history_date
                                            ); ?>

                                        </small>

                                    <?php endif; ?>

                                </div>

                            </td>


                            <!-- TOTAL -->

                            <td>

                                <span
                                    class="amount"
                                >

                                    Rs.
                                    <?= number_format(
                                        (float)$row['total'],
                                        2
                                    ); ?>

                                </span>

                            </td>


                            <!-- PAYMENT -->

                            <td>

                                <?php

                                $payment_status =
                                    strtolower(
                                        trim(
                                            $row['payment_status']
                                            ?? ''
                                        )
                                    );

                                ?>


                                <?php if (
                                    $payment_status ===
                                    'paid'
                                ): ?>

                                    <span class="paid">

                                        <i
                                            class="bi bi-check-circle"
                                        ></i>

                                        Paid

                                    </span>

                                <?php else: ?>

                                    <span class="payment-pending">

                                        <i
                                            class="bi bi-clock"
                                        ></i>

                                        <?= htmlspecialchars(
                                            $row['payment_status']
                                            ?: 'Pending'
                                        ); ?>

                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <span
                                    class="
                                        status-badge
                                        <?= $status_class; ?>
                                    "
                                >

                                    <i
                                        class="
                                            bi
                                            <?= $status_icon; ?>
                                        "
                                    ></i>

                                    <?= htmlspecialchars(
                                        $history_status
                                    ); ?>

                                </span>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <a
    href="delivery_details.php?order_id=<?= (int)$row['id']; ?>"
    class="view-btn"
>
    <i class="bi bi-eye"></i>
    View
</a>
                            </td>


                        </tr>


                    <?php endwhile; ?>


                    </tbody>

                </table>


            <?php else: ?>


                <div class="empty">

                    <div class="empty-icon">

                        <i class="bi bi-clock-history"></i>

                    </div>


                    <h3>
                        No Delivery History
                    </h3>


                    <p>

                        <?php if (
                            $filter === 'delivered'
                        ): ?>

                            You have no completed deliveries yet.

                        <?php elseif (
                            $filter === 'cancelled'
                        ): ?>

                            You have no cancelled or failed deliveries.

                        <?php else: ?>

                            Your completed and cancelled deliveries
                            will appear here.

                        <?php endif; ?>

                    </p>


                    <a
                        href="dashboard.php"
                        class="dashboard-btn"
                    >

                        <i class="bi bi-speedometer2"></i>

                        Back to Dashboard

                    </a>

                </div>


            <?php endif; ?>


        </div>

    </div>


</div>


</body>

</html>