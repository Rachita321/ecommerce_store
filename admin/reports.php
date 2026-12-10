<?php

/* =========================================================
   GLOWCARE ADMIN — REPORTS
   With Revenue per Customer
========================================================= */

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

$page      = "reports";
$pageTitle = "Reports";

require_once "../php/db.php";


/* =========================================================
   HELPERS
========================================================= */

function rpt_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rpt_money($amount): string
{
    return 'NPR ' . number_format(max(0, (float) $amount), 2);
}


/* =========================================================
   FILTERS
========================================================= */

$customerName  = trim($_GET['customer']  ?? '');
$fromDate      = trim($_GET['from_date'] ?? '');
$toDate        = trim($_GET['to_date']   ?? '');
$orderStatus   = trim($_GET['status']    ?? '');
$paymentStatus = trim($_GET['payment']   ?? '');


/* =========================================================
   BUILD WHERE CLAUSE
========================================================= */

$where  = [];
$params = [];
$types  = '';

if ($customerName !== '') {
    $where[]  = "(users.name LIKE ? OR orders.fullname LIKE ?)";
    $like     = '%' . $customerName . '%';
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}

if ($fromDate !== '') {
    $where[]  = "DATE(orders.order_date) >= ?";
    $params[] = $fromDate;
    $types   .= 's';
}

if ($toDate !== '') {
    $where[]  = "DATE(orders.order_date) <= ?";
    $params[] = $toDate;
    $types   .= 's';
}

if ($orderStatus !== '') {
    $where[]  = "orders.tracking_status = ?";
    $params[] = $orderStatus;
    $types   .= 's';
}

if ($paymentStatus !== '') {
    $where[]  = "orders.payment_status = ?";
    $params[] = $paymentStatus;
    $types   .= 's';
}

$whereSQL = '';
if (!empty($where)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $where);
}


/* =========================================================
   STATISTICS
   Uses tracking_status for status
========================================================= */

/* Total Sales */
$totalSales = 0;

$statsQuery = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total
     FROM orders
     WHERE payment_status = 'Paid'
       AND tracking_status NOT IN ('Cancelled', 'Refunded', 'Failed')"
);

if ($statsQuery) {
    $row = mysqli_fetch_assoc($statsQuery);
    $totalSales = (float) ($row['total'] ?? 0);
}


/* Total Orders */
$totalOrders = 0;

$statsQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE tracking_status NOT IN ('Cancelled', 'Refunded', 'Failed')"
);

if ($statsQuery) {
    $row = mysqli_fetch_assoc($statsQuery);
    $totalOrders = (int) ($row['total'] ?? 0);
}


/* Delivered */
$deliveredCount = 0;

$statsQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE tracking_status = 'Delivered'"
);

if ($statsQuery) {
    $row = mysqli_fetch_assoc($statsQuery);
    $deliveredCount = (int) ($row['total'] ?? 0);
}


/* Pending */
$pendingCount = 0;

$statsQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE tracking_status NOT IN ('Delivered', 'Cancelled', 'Refunded', 'Failed')"
);

if ($statsQuery) {
    $row = mysqli_fetch_assoc($statsQuery);
    $pendingCount = (int) ($row['total'] ?? 0);
}


/* =========================================================
   ORDER LIST
========================================================= */

$listSQL = "
    SELECT
        orders.id,
        orders.order_number,
        orders.order_date,
        orders.fullname,
        orders.total,
        orders.payment_status,
        orders.payment_method,
        orders.tracking_status,
        users.name AS customer_name

    FROM orders

    LEFT JOIN users ON orders.user_id = users.id

    $whereSQL

    ORDER BY orders.order_date DESC
    LIMIT 500
";

$listStmt = mysqli_prepare($conn, $listSQL);

if (!$listStmt) {
    die("Database error: " . mysqli_error($conn));
}

if ($types !== '') {
    mysqli_stmt_bind_param($listStmt, $types, ...$params);
}

mysqli_stmt_execute($listStmt);
$listResult = mysqli_stmt_get_result($listStmt);


/* =========================================================
   CUSTOMER SUMMARY — revenue per customer
========================================================= */

$customerSQL = "
    SELECT
        users.id            AS user_id,
        users.name          AS customer_name,
        users.email         AS customer_email,
        users.phone         AS customer_phone,

        COUNT(orders.id)    AS order_count,

        COALESCE(SUM(orders.total), 0) AS total_spent,

        COALESCE(
            SUM(
                CASE
                    WHEN orders.payment_status = 'Paid'
                    THEN orders.total
                    ELSE 0
                END
            ),
            0
        ) AS total_paid,

        COALESCE(
            SUM(
                CASE
                    WHEN orders.payment_status != 'Paid'
                    THEN orders.total
                    ELSE 0
                END
            ),
            0
        ) AS total_pending,

        MAX(orders.order_date) AS last_order_date

    FROM users

    INNER JOIN orders
        ON orders.user_id = users.id

    WHERE orders.tracking_status NOT IN (
        'Cancelled', 'Refunded', 'Failed'
    )

    GROUP BY
        users.id,
        users.name,
        users.email,
        users.phone

    ORDER BY total_spent DESC

    LIMIT 100
";

$customerResult = mysqli_query($conn, $customerSQL);

if (!$customerResult) {
    die("Customer summary query failed: " . mysqli_error($conn));
}

$customerRows = [];

$grandTotalSpent    = 0;
$grandTotalPaid     = 0;
$grandTotalPending  = 0;
$grandTotalOrders   = 0;
$grandCustomerCount = 0;

while ($row = mysqli_fetch_assoc($customerResult)) {

    $customerRows[] = $row;

    $grandTotalSpent   += (float) $row['total_spent'];
    $grandTotalPaid    += (float) $row['total_paid'];
    $grandTotalPending += (float) $row['total_pending'];
    $grandTotalOrders  += (int)   $row['order_count'];
    $grandCustomerCount++;
}


/* =========================================================
   STATUS OPTIONS
========================================================= */

$statusOptions = [
    'Order Placed',
    'Processing',
    'Shipped',
    'Out for Delivery',
    'Delivered',
    'Cancelled',
];

?>
<?php include "includes/header.php"; ?>

<link rel="stylesheet" href="css/reports.css">

<?php include "includes/sidebar.php"; ?>

<div class="main">

    <?php include "includes/topbar.php"; ?>

    <div class="content">

        <div class="reports-page">


            <!-- =================================================
                 STATS
            ================================================== -->

            <div class="reports-stats">

                <div class="report-stat">
                    <div class="report-stat-icon green">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div class="report-stat-body">
                        <span>Total Sales</span>
                        <strong><?= rpt_money($totalSales) ?></strong>
                    </div>
                </div>

                <div class="report-stat">
                    <div class="report-stat-icon blue">
                        <i class="bi bi-cart-check"></i>
                    </div>
                    <div class="report-stat-body">
                        <span>Total Orders</span>
                        <strong><?= number_format($totalOrders) ?></strong>
                    </div>
                </div>

                <div class="report-stat">
                    <div class="report-stat-icon green">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="report-stat-body">
                        <span>Delivered</span>
                        <strong><?= number_format($deliveredCount) ?></strong>
                    </div>
                </div>

                <div class="report-stat">
                    <div class="report-stat-icon amber">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="report-stat-body">
                        <span>Pending</span>
                        <strong><?= number_format($pendingCount) ?></strong>
                    </div>
                </div>

            </div>


            <!-- =================================================
                 FILTERS
            ================================================== -->

            <div class="reports-filter-card">

                <div class="reports-filter-header">
                    <i class="bi bi-search"></i>
                    <h2>Search &amp; Filter Reports</h2>
                </div>


                <form method="GET" action="reports.php">

                    <div class="reports-filter-grid">

                        <div class="filter-field">
                            <label for="customer">Customer Name</label>
                            <input
                                type="text"
                                id="customer"
                                name="customer"
                                placeholder="Enter customer name..."
                                value="<?= rpt_e($customerName) ?>"
                            >
                        </div>

                        <div class="filter-field">
                            <label for="from_date">From Date</label>
                            <input
                                type="date"
                                id="from_date"
                                name="from_date"
                                value="<?= rpt_e($fromDate) ?>"
                            >
                        </div>

                        <div class="filter-field">
                            <label for="to_date">To Date</label>
                            <input
                                type="date"
                                id="to_date"
                                name="to_date"
                                value="<?= rpt_e($toDate) ?>"
                            >
                        </div>

                        <div class="filter-field">
                            <label for="status">Order Status</label>
                            <select id="status" name="status">
                                <option value="">All Orders</option>

                                <?php foreach ($statusOptions as $opt): ?>
                                    <option
                                        value="<?= rpt_e($opt) ?>"
                                        <?= $orderStatus === $opt ? 'selected' : '' ?>
                                    >
                                        <?= rpt_e($opt) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="payment">Payment Status</label>
                            <select id="payment" name="payment">
                                <option value="">All Payments</option>
                                <option value="Paid"    <?= $paymentStatus === 'Paid'    ? 'selected' : '' ?>>Paid</option>
                                <option value="Pending" <?= $paymentStatus === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="Failed"  <?= $paymentStatus === 'Failed'  ? 'selected' : '' ?>>Failed</option>
                            </select>
                        </div>

                    </div>


                    <div class="reports-filter-actions">

                        <button type="submit" class="btn-primary">
                            <i class="bi bi-search"></i>
                            Search
                        </button>

                        <a href="reports.php" class="btn-secondary">
                            <i class="bi bi-x-circle"></i>
                            Clear
                        </a>

                        <a href="export_reports_excel.php?<?= http_build_query($_GET) ?>" class="btn-success">
                            <i class="bi bi-file-earmark-excel"></i>
                            Export Excel
                        </a>

                        <a href="export_reports_pdf.php?<?= http_build_query($_GET) ?>" class="btn-danger">
                            <i class="bi bi-file-earmark-pdf"></i>
                            Export PDF
                        </a>

                        <button type="button" class="btn-dark" onclick="window.print();">
                            <i class="bi bi-printer"></i>
                            Print Report
                        </button>

                    </div>

                </form>

            </div>


            <!-- =================================================
                 ORDER RESULTS TABLE
            ================================================== -->

            <div class="reports-table-card">

                <div class="reports-table-header">
                    <h2>Order Results</h2>

                    <div class="report-count-pill">
                        <?= $listResult ? mysqli_num_rows($listResult) : 0; ?> orders
                    </div>
                </div>


                <div class="reports-table-wrapper">

                    <table class="reports-table">

                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>


                        <tbody>

                        <?php if ($listResult && mysqli_num_rows($listResult) > 0): ?>

                            <?php while ($row = mysqli_fetch_assoc($listResult)): ?>

                                <?php

                                $payment = strtolower(
                                    trim((string) ($row['payment_status'] ?? ''))
                                );

                                $tracking = strtolower(
                                    trim((string) ($row['tracking_status'] ?? ''))
                                );

                                if ($payment === 'paid') {
                                    $payClass = 'paid';
                                } elseif ($payment === 'pending') {
                                    $payClass = 'pending';
                                } else {
                                    $payClass = 'default';
                                }

                                if ($tracking === 'delivered') {
                                    $statusClass = 'delivered';
                                } elseif ($tracking === 'cancelled') {
                                    $statusClass = 'cancelled';
                                } elseif ($tracking === 'order placed') {
                                    $statusClass = 'placed';
                                } elseif ($tracking === 'processing') {
                                    $statusClass = 'processing';
                                } elseif ($tracking === 'shipped') {
                                    $statusClass = 'shipped';
                                } elseif ($tracking === 'out for delivery') {
                                    $statusClass = 'delivery';
                                } else {
                                    $statusClass = 'default';
                                }

                                ?>

                                <tr>

                                    <td>
                                        <strong>
                                            #<?= rpt_e($row['order_number'] ?? '—') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= rpt_e(
                                            $row['customer_name']
                                            ?? $row['fullname']
                                            ?? 'Guest'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= rpt_e(
                                            date(
                                                'd M Y',
                                                strtotime($row['order_date'])
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="badge-pay <?= $payClass ?>">
                                            <?= rpt_e($row['payment_status'] ?? '—') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge-status <?= $statusClass ?>">
                                            <?= rpt_e($row['tracking_status'] ?? '—') ?>
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <strong>
                                            <?= rpt_money($row['total'] ?? 0) ?>
                                        </strong>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="reports-empty">
                                    <i class="bi bi-inbox"></i>
                                    <p>No orders match the selected filters.</p>
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>


            <!-- =================================================
                 REVENUE PER CUSTOMER
            ================================================== -->

            <div class="reports-table-card customer-summary-card">

                <div class="reports-table-header">

                    <div>
                        <h2>Revenue per Customer</h2>
                        <p>How much each customer has bought and paid</p>
                    </div>

                    <div class="report-count-pill">
                        <?= number_format($grandCustomerCount); ?>
                        customer<?= $grandCustomerCount === 1 ? '' : 's'; ?>
                    </div>

                </div>


                <!-- Summary totals -->
                <div class="customer-summary-totals">

                    <div class="summary-total-item">
                        <span>Total Spent</span>
                        <strong><?= rpt_money($grandTotalSpent) ?></strong>
                    </div>

                    <div class="summary-total-item success">
                        <span>Total Paid</span>
                        <strong><?= rpt_money($grandTotalPaid) ?></strong>
                    </div>

                    <div class="summary-total-item warning">
                        <span>Total Pending</span>
                        <strong><?= rpt_money($grandTotalPending) ?></strong>
                    </div>

                    <div class="summary-total-item">
                        <span>Total Orders</span>
                        <strong><?= number_format($grandTotalOrders) ?></strong>
                    </div>

                </div>


                <div class="reports-table-wrapper">

                    <table class="reports-table">

                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th class="text-end">Orders</th>
                                <th class="text-end">Total Spent</th>
                                <th class="text-end">Paid</th>
                                <th class="text-end">Pending</th>
                                <th>Last Order</th>
                            </tr>
                        </thead>


                        <tbody>

                        <?php if (!empty($customerRows)): ?>

                            <?php foreach ($customerRows as $cust): ?>

                                <?php
                                $paid    = (float) $cust['total_paid'];
                                $pending = (float) $cust['total_pending'];
                                ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= rpt_e($cust['customer_name'] ?? 'Guest') ?>
                                        </strong>
                                    </td>


                                    <td>
                                        <div class="customer-contact">

                                            <?php if (!empty($cust['customer_email'])): ?>
                                                <span class="contact-item">
                                                    <i class="bi bi-envelope"></i>
                                                    <?= rpt_e($cust['customer_email']) ?>
                                                </span>
                                            <?php endif; ?>

                                            <?php if (!empty($cust['customer_phone'])): ?>
                                                <span class="contact-item">
                                                    <i class="bi bi-telephone"></i>
                                                    <?= rpt_e($cust['customer_phone']) ?>
                                                </span>
                                            <?php endif; ?>

                                        </div>
                                    </td>


                                    <td class="text-end">
                                        <span class="order-count-badge">
                                            <?= (int) $cust['order_count'] ?>
                                        </span>
                                    </td>


                                    <td class="text-end">
                                        <strong>
                                            <?= rpt_money($cust['total_spent']) ?>
                                        </strong>
                                    </td>


                                    <td class="text-end">
                                        <span class="amount-paid">
                                            <?= rpt_money($paid) ?>
                                        </span>
                                    </td>


                                    <td class="text-end">
                                        <?php if ($pending > 0): ?>
                                            <span class="amount-pending">
                                                <?= rpt_money($pending) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="amount-zero">—</span>
                                        <?php endif; ?>
                                    </td>


                                    <td>
                                        <?php if (!empty($cust['last_order_date'])): ?>
                                            <?= rpt_e(
                                                date(
                                                    'd M Y',
                                                    strtotime($cust['last_order_date'])
                                                )
                                            ) ?>
                                        <?php else: ?>
                                            <span class="muted">—</span>
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="reports-empty">
                                    <i class="bi bi-people"></i>
                                    <p>No customer orders found.</p>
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