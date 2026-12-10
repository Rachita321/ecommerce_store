<?php

session_start();

/* =========================================================
   STAFF LOGIN CHECK
========================================================= */

if (!isset($_SESSION['staff_id'])) {
    header("Location: login.php");
    exit();
}

/* =========================================================
   ONLY NORMAL STAFF
========================================================= */

if (
    !isset($_SESSION['staff_role']) ||
    $_SESSION['staff_role'] !== 'staff'
) {
    if (
        isset($_SESSION['staff_role']) &&
        $_SESSION['staff_role'] === 'delivery_partner'
    ) {
        header("Location: ../delivery/dashboard.php");
        exit();
    }
    header("Location: login.php");
    exit();
}

require "../php/db.php";


/* =========================================================
   CSRF TOKEN
========================================================= */

if (empty($_SESSION['staff_csrf'])) {
    $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['staff_csrf'];


/* =========================================================
   STAFF INFORMATION
========================================================= */

$staffName = $_SESSION['staff_name'] ?? 'Staff';


/* =========================================================
   SEARCH / FILTER
========================================================= */

$search       = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['', 'Pending', 'Approved', 'Rejected'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}


/* =========================================================
   BUILD WHERE (prepared statement)
========================================================= */

$params = [];
$types  = '';
$where  = [];

if ($search !== '') {
    $where[]  = "(oc.customer_name LIKE ? OR oc.email LIKE ? OR oc.reason LIKE ? OR o.order_number LIKE ?)";
    $like     = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ssss';
}

if ($statusFilter !== '') {
    $where[]  = "oc.status = ?";
    $params[] = $statusFilter;
    $types   .= 's';
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";


/* =========================================================
   CANCELLATION QUERY
========================================================= */

$sql = "
    SELECT
        oc.id,
        oc.order_id,
        oc.customer_name,
        oc.email,
        oc.reason,
        oc.status,
        oc.refund_amount,
        oc.refund_status,
        oc.refunded_at,
        oc.requested_at,
        o.order_number,
        o.total AS order_total,
        o.status AS order_status,
        o.payment_method,
        o.payment_status,
        o.order_date
    FROM order_cancellations oc
    LEFT JOIN orders o ON oc.order_id = o.id
    $whereSQL
    ORDER BY
        CASE
            WHEN oc.status = 'Pending'  THEN 1
            WHEN oc.status = 'Approved' THEN 2
            WHEN oc.status = 'Rejected' THEN 3
            ELSE 4
        END,
        oc.requested_at DESC
";

$stmt = mysqli_prepare($conn, $sql);

$result = false;

if ($stmt) {

    if (!empty($params)) {
        $bind = [$types];
        foreach ($params as $k => &$v) {
            $bind[] = &$v;
        }
        call_user_func_array([$stmt, 'bind_param'], $bind);
        unset($v);
    }

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
    }
}


/* =========================================================
   SUMMARY COUNTS
========================================================= */

$pendingCount  = 0;
$approvedCount = 0;
$rejectedCount = 0;
$totalCount    = 0;

$countQuery = mysqli_query(
    $conn,
    "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Pending'  THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) AS rejected
    FROM order_cancellations
    "
);

if ($countQuery) {
    $countRow      = mysqli_fetch_assoc($countQuery);
    $totalCount    = (int) ($countRow['total']    ?? 0);
    $pendingCount  = (int) ($countRow['pending']  ?? 0);
    $approvedCount = (int) ($countRow['approved'] ?? 0);
    $rejectedCount = (int) ($countRow['rejected'] ?? 0);
}


/* =========================================================
   FLASH MESSAGE
========================================================= */

$message     = $_SESSION['cancellation_message']      ?? '';
$messageType = $_SESSION['cancellation_message_type'] ?? '';

unset($_SESSION['cancellation_message']);
unset($_SESSION['cancellation_message_type']);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancellations | GlowCare Staff</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/staff.css">
</head>

<body>

<header class="staff-header">
    <div class="staff-header-inner">
        <a href="dashboard.php" class="staff-logo">
            🌿 GlowCare
            <span>Staff Portal</span>
        </a>
        <div class="staff-header-right">
            <span class="staff-welcome">
                <i class="bi bi-person-circle"></i>
                <?= htmlspecialchars($staffName); ?>
            </span>
            <a href="logout.php" class="staff-logout"
               onclick="return confirm('Are you sure you want to logout?');">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>
        </div>
    </div>
</header>

<nav class="staff-nav">
    <div class="staff-nav-inner">
        <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a href="orders.php"><i class="bi bi-box-seam"></i> Orders</a>
        <a href="stock.php"><i class="bi bi-boxes"></i> Stock</a>
        <a href="cancellations.php" class="active"><i class="bi bi-x-circle"></i> Cancellations</a>
        <a href="messages.php"><i class="bi bi-chat-dots"></i> Messages</a>
    </div>
</nav>

<main class="staff-main">

    <div class="staff-page-title">
        <div>
            <span class="staff-kicker">ORDER MANAGEMENT</span>
            <h1>Cancellation Requests</h1>
            <p>Review and manage customer order cancellation requests.</p>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="staff-alert <?= $messageType === 'success' ? 'success' : 'error'; ?>">
            <?php if ($messageType === 'success'): ?>
                <i class="bi bi-check-circle-fill"></i>
            <?php else: ?>
                <i class="bi bi-exclamation-circle-fill"></i>
            <?php endif; ?>
            <?= htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="stock-summary">
        <div class="stock-summary-card">
            <div class="stock-summary-icon"><i class="bi bi-list-check"></i></div>
            <div><span>Total Requests</span><strong><?= $totalCount; ?></strong></div>
        </div>
        <div class="stock-summary-card warning">
            <div class="stock-summary-icon"><i class="bi bi-hourglass-split"></i></div>
            <div><span>Pending</span><strong><?= $pendingCount; ?></strong></div>
        </div>
        <div class="stock-summary-card success">
            <div class="stock-summary-icon"><i class="bi bi-check-circle"></i></div>
            <div><span>Approved</span><strong><?= $approvedCount; ?></strong></div>
        </div>
        <div class="stock-summary-card danger">
            <div class="stock-summary-icon"><i class="bi bi-x-circle"></i></div>
            <div><span>Rejected</span><strong><?= $rejectedCount; ?></strong></div>
        </div>
    </div>

    <div class="stock-toolbar">
        <form method="GET" action="cancellations.php" class="stock-filter-form">
            <div class="stock-search">
                <i class="bi bi-search"></i>
                <input type="text" name="search"
                       value="<?= htmlspecialchars($search); ?>"
                       placeholder="Search order, customer or email...">
            </div>
            <select name="status" class="stock-select">
                <option value="">All Status</option>
                <option value="Pending"  <?= $statusFilter === 'Pending'  ? 'selected' : ''; ?>>Pending</option>
                <option value="Approved" <?= $statusFilter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                <option value="Rejected" <?= $statusFilter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
            <button type="submit" class="stock-filter-btn">
                <i class="bi bi-funnel"></i> Filter
            </button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="cancellations.php" class="stock-clear-btn">
                    <i class="bi bi-x-circle"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="stock-table-card">
        <div class="stock-table-header">
            <div>
                <h2>Cancellation Requests</h2>
                <p>Review customer requests and take appropriate action.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="stock-table cancellation-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Reason</th>
                        <th>Refund</th>
                        <th>Requested</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php
                        $status    = $row['status'] ?? 'Pending';
                        $orderNumber = !empty($row['order_number'])
                            ? $row['order_number']
                            : 'Order #' . $row['order_id'];

                        $reason = trim($row['reason'] ?? '');
                        if ($reason === '') $reason = 'No reason provided';
                        ?>
                        <tr>
                            <td>
                                <div class="cancellation-order">
                                    <strong><?= htmlspecialchars($orderNumber); ?></strong>
                                    <small>Order ID: #<?= (int) $row['order_id']; ?></small>
                                </div>
                            </td>
                            <td>
                                <div class="cancellation-customer">
                                    <strong><?= htmlspecialchars($row['customer_name']); ?></strong>
                                    <small><?= htmlspecialchars($row['email']); ?></small>
                                </div>
                            </td>
                            <td>
                                <div class="cancellation-reason">
                                    <?= htmlspecialchars($reason); ?>
                                </div>
                            </td>
                            <td>
                                <strong>Rs <?= number_format((float) $row['refund_amount'], 2); ?></strong>
                                <small class="refund-status">
                                    <?= htmlspecialchars($row['refund_status'] ?? 'Not Required'); ?>
                                </small>
                            </td>
                            <td>
                                <div class="cancellation-date">
                                    <?= date('M d, Y', strtotime($row['requested_at'])); ?>
                                    <small><?= date('h:i A', strtotime($row['requested_at'])); ?></small>
                                </div>
                            </td>
                            <td>
                                <?php if ($status === 'Pending'): ?>
                                    <span class="cancellation-status pending">
                                        <i class="bi bi-hourglass-split"></i> Pending
                                    </span>
                                <?php elseif ($status === 'Approved'): ?>
                                    <span class="cancellation-status approved">
                                        <i class="bi bi-check-circle-fill"></i> Approved
                                    </span>
                                <?php else: ?>
                                    <span class="cancellation-status rejected">
                                        <i class="bi bi-x-circle-fill"></i> Rejected
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="cancellation-actions">
                                    <a href="order_details.php?id=<?= (int) $row['order_id']; ?>"
                                       class="cancel-action view" title="View Order">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <?php if ($status === 'Pending'): ?>
                                        <form action="process_cancellation.php" method="POST"
                                              onsubmit="return confirm('Approve this cancellation request?');">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($csrf_token); ?>">
                                            <input type="hidden" name="cancellation_id"
                                                   value="<?= (int) $row['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="cancel-action approve"
                                                    title="Approve Cancellation">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>

                                        <form action="process_cancellation.php" method="POST"
                                              onsubmit="return confirm('Reject this cancellation request?');">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= htmlspecialchars($csrf_token); ?>">
                                            <input type="hidden" name="cancellation_id"
                                                   value="<?= (int) $row['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="cancel-action reject"
                                                    title="Reject Cancellation">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="stock-empty">
                            <i class="bi bi-inbox"></i>
                            <h3>No Cancellation Requests</h3>
                            <p>No cancellation requests match your current filter.</p>
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>