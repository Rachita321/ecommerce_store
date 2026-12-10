<?php

/* =========================================================
   GLOWCARE ADMIN — REVENUE DASHBOARD
========================================================= */

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page      = "revenue";
$pageTitle = "Revenue";

require_once "../php/db.php";


/* =========================================================
   HELPERS
========================================================= */

function rvn_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rvn_money($amount): string
{
    return 'NPR ' . number_format(max(0, (float) $amount), 2);
}


/* =========================================================
   REVENUE STATISTICS
========================================================= */

/* Total revenue (paid orders only) */
$totalRevenue = 0;

$q = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS revenue
     FROM orders
     WHERE payment_status = 'Paid'"
);

if ($q) {
    $row = mysqli_fetch_assoc($q);
    $totalRevenue = (float) ($row['revenue'] ?? 0);
}


/* Today's revenue */
$todayRevenue = 0;

$q = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS revenue
     FROM orders
     WHERE DATE(order_date) = CURDATE()
       AND payment_status = 'Paid'"
);

if ($q) {
    $row = mysqli_fetch_assoc($q);
    $todayRevenue = (float) ($row['revenue'] ?? 0);
}


/* Monthly revenue */
$monthRevenue = 0;

$q = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS revenue
     FROM orders
     WHERE MONTH(order_date) = MONTH(CURDATE())
       AND YEAR(order_date) = YEAR(CURDATE())
       AND payment_status = 'Paid'"
);

if ($q) {
    $row = mysqli_fetch_assoc($q);
    $monthRevenue = (float) ($row['revenue'] ?? 0);
}


/* Total orders */
$totalOrders = 0;

$q = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders");

if ($q) {
    $row = mysqli_fetch_assoc($q);
    $totalOrders = (int) ($row['total'] ?? 0);
}


/* Total paid orders */
$paidOrders = 0;

$q = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM orders WHERE payment_status = 'Paid'"
);

if ($q) {
    $row = mysqli_fetch_assoc($q);
    $paidOrders = (int) ($row['total'] ?? 0);
}


/* Pending payments */
$pendingOrders = 0;

$q = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM orders WHERE payment_status = 'Pending'"
);

if ($q) {
    $row = mysqli_fetch_assoc($q);
    $pendingOrders = (int) ($row['total'] ?? 0);
}


/* Average order value (paid orders only) */
$averageOrder = 0;

$q = mysqli_query(
    $conn,
    "SELECT COALESCE(AVG(total), 0) AS avg_order
     FROM orders
     WHERE payment_status = 'Paid'"
);

if ($q) {
    $row = mysqli_fetch_assoc($q);
    $averageOrder = (float) ($row['avg_order'] ?? 0);
}


/* =========================================================
   ORDERS LIST
========================================================= */

$orders = mysqli_query(
    $conn,
    "SELECT
        orders.*,
        users.name AS customer_name
     FROM orders
     LEFT JOIN users ON orders.user_id = users.id
     ORDER BY orders.order_date DESC
     LIMIT 50"
);

?>
<?php include "includes/header.php"; ?>

<link rel="stylesheet" href="css/revenue.css">

<?php include "includes/sidebar.php"; ?>

<div class="main">

    <?php include "includes/topbar.php"; ?>

    <div class="content">

        <div class="revenue-page">


            <!-- =================================================
                 STATS OVERVIEW
            ================================================== -->

            <div class="revenue-stats-grid">

                <!-- Today -->
                <div class="revenue-stat-card accent-green">
                    <div class="stat-icon">
                        <i class="bi bi-sun-fill"></i>
                    </div>
                    <div class="stat-content">
                        <span class="stat-label">Today's Revenue</span>
                        <h2 class="stat-value"><?= rvn_money($todayRevenue) ?></h2>
                        <span class="stat-note">
                            <?= $paidOrders > 0 ? 'Paid orders today' : 'No paid orders yet' ?>
                        </span>
                    </div>
                </div>


                <!-- Month -->
                <div class="revenue-stat-card accent-blue">
                    <div class="stat-icon">
                        <i class="bi bi-calendar-month-fill"></i>
                    </div>
                    <div class="stat-content">
                        <span class="stat-label">This Month</span>
                        <h2 class="stat-value"><?= rvn_money($monthRevenue) ?></h2>
                        <span class="stat-note">
                            <?= date('F Y') ?>
                        </span>
                    </div>
                </div>


                <!-- Total -->
                <div class="revenue-stat-card accent-purple">
                    <div class="stat-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div class="stat-content">
                        <span class="stat-label">Total Revenue</span>
                        <h2 class="stat-value"><?= rvn_money($totalRevenue) ?></h2>
                        <span class="stat-note">
                            From <?= $paidOrders ?> paid orders
                        </span>
                    </div>
                </div>


                <!-- Total Orders -->
                <div class="revenue-stat-card accent-amber">
                    <div class="stat-icon">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div class="stat-content">
                        <span class="stat-label">Total Orders</span>
                        <h2 class="stat-value"><?= number_format($totalOrders) ?></h2>
                        <span class="stat-note">
                            <?= $pendingOrders ?> pending payment
                        </span>
                    </div>
                </div>


                <!-- Average -->
                <div class="revenue-stat-card accent-red">
                    <div class="stat-icon">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div class="stat-content">
                        <span class="stat-label">Average Order</span>
                        <h2 class="stat-value"><?= rvn_money($averageOrder) ?></h2>
                        <span class="stat-note">
                            Per paid order
                        </span>
                    </div>
                </div>

            </div>


            <!-- =================================================
                 ORDERS TABLE
            ================================================== -->

            <div class="revenue-table-card">

                <div class="revenue-table-header">

                    <div>
                        <h2>Order Revenue</h2>
                        <p>Recent orders and their totals</p>
                    </div>

                    <div class="revenue-table-count">
                        <?= $totalOrders ?>
                        order<?= $totalOrders === 1 ? '' : 's'; ?>
                    </div>

                </div>


                <div class="revenue-table-wrapper">

                    <table class="revenue-table">

                        <thead>
                            <tr>
                                <th>Order No</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($orders && mysqli_num_rows($orders) > 0): ?>

                            <?php while ($row = mysqli_fetch_assoc($orders)): ?>

                                <?php

                                $payment = strtolower(
                                    trim((string) ($row['payment_status'] ?? ''))
                                );

                                $status = strtolower(
                                    trim((string) ($row['status'] ?? ''))
                                );

                                /* Payment badge class */
                                if ($payment === 'paid') {
                                    $payment_class = 'paid';
                                } elseif ($payment === 'pending') {
                                    $payment_class = 'pending';
                                } else {
                                    $payment_class = 'default';
                                }

                                /* Status badge class */
                                if ($status === 'delivered') {
                                    $status_class = 'delivered';
                                } elseif ($status === 'cancelled') {
                                    $status_class = 'cancelled';
                                } elseif ($status === 'order placed') {
                                    $status_class = 'placed';
                                } else {
                                    $status_class = 'default';
                                }

                                ?>

                                <tr>

                                    <td>
                                        <strong>
                                            #<?= rvn_e($row['order_number'] ?? '—') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= rvn_e(
                                            $row['customer_name']
                                            ?? 'Guest Customer'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($row['order_date'])): ?>
                                            <?= rvn_e(
                                                date(
                                                    'd M Y',
                                                    strtotime($row['order_date'])
                                                )
                                            ) ?>
                                        <?php else: ?>
                                            <span class="muted">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <span class="badge-payment <?= $payment_class ?>">
                                            <?= rvn_e($row['payment_status'] ?? '—') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge-status <?= $status_class ?>">
                                            <?= rvn_e($row['status'] ?? '—') ?>
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <strong>
                                            <?= rvn_money($row['total'] ?? 0) ?>
                                        </strong>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="revenue-empty">
                                    <i class="bi bi-inbox"></i>
                                    <p>No orders found.</p>
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


        </div>

    </div>

</div>

<?php include "includes/footer.php"; ?>