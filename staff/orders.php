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
        header("Location: delivery/dashboard.php");
        exit();
    }
    header("Location: login.php");
    exit();
}

require "../php/db.php";

$staff_name = $_SESSION['staff_name'] ?? 'Staff';


/* =========================================================
   CSRF
========================================================= */

if (empty($_SESSION['staff_csrf'])) {
    $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['staff_csrf'];


$message = "";
$error   = "";


$allowed_statuses = [
    'Order Placed',
    'Processing',
    'Shipped',
    'Out for Delivery',
    'Delivered'
];


/* =========================================================
   POST ACTIONS
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $posted_token = $_POST['csrf_token'] ?? '';

    if (
        $posted_token === '' ||
        !hash_equals($csrf_token, $posted_token)
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $action = $_POST['action'] ?? '';

        /* =================================================
           UPDATE ORDER STATUS
        ================================================= */

        if ($action === 'update_status') {

            $order_id   = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
            $new_status = trim($_POST['tracking_status'] ?? '');

            if (!$order_id) {
                $error = "Invalid order.";
            } elseif (!in_array($new_status, $allowed_statuses, true)) {
                $error = "Invalid order status.";
            } else {

                $order_stmt = mysqli_prepare(
                    $conn,
                    "SELECT id, status, tracking_status, stock_deducted
                     FROM orders WHERE id = ? LIMIT 1"
                );

                if (!$order_stmt) {
                    $error = "Unable to process the order.";
                } else {

                    mysqli_stmt_bind_param($order_stmt, "i", $order_id);
                    mysqli_stmt_execute($order_stmt);

                    $order_result  = mysqli_stmt_get_result($order_stmt);
                    $current_order = mysqli_fetch_assoc($order_result);

                    mysqli_stmt_close($order_stmt);

                    if (!$current_order) {
                        $error = "Order not found.";
                    } else {

                        $current_status =
                            $current_order['tracking_status']
                            ?: $current_order['status']
                            ?: 'Order Placed';

                        if ($current_status === $new_status) {

                            $message = "Order is already marked as {$new_status}.";

                        } else {

                            $needs_stock_deduction =
                                (
                                    $new_status === 'Processing' &&
                                    (int)$current_order['stock_deducted'] === 0
                                );

                            if ($needs_stock_deduction) {

                                mysqli_begin_transaction($conn);

                                try {

                                    /* ---- LOCK ORDER ROW ---- */
                                    $lock = mysqli_prepare(
                                        $conn,
                                        "SELECT stock_deducted FROM orders WHERE id = ? FOR UPDATE"
                                    );
                                    if (!$lock) {
                                        throw new Exception("Unable to lock order.");
                                    }
                                    mysqli_stmt_bind_param($lock, "i", $order_id);
                                    mysqli_stmt_execute($lock);
                                    $lockRow = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
                                    mysqli_stmt_close($lock);

                                    if (!$lockRow || (int)$lockRow['stock_deducted'] === 1) {
                                        throw new Exception("Stock already deducted for this order.");
                                    }

                                    /* ---- LOAD ITEMS ---- */
                                    $items_stmt = mysqli_prepare(
                                        $conn,
                                        "SELECT oi.product_id, oi.quantity, p.name, p.stock
                                         FROM order_items oi
                                         INNER JOIN products p ON oi.product_id = p.id
                                         WHERE oi.order_id = ?
                                         FOR UPDATE"
                                    );

                                    if (!$items_stmt) {
                                        throw new Exception("Unable to load order items.");
                                    }

                                    mysqli_stmt_bind_param($items_stmt, "i", $order_id);

                                    if (!mysqli_stmt_execute($items_stmt)) {
                                        mysqli_stmt_close($items_stmt);
                                        throw new Exception("Unable to load order items.");
                                    }

                                    $items_result = mysqli_stmt_get_result($items_stmt);
                                    $items = [];
                                    while ($item = mysqli_fetch_assoc($items_result)) {
                                        $items[] = $item;
                                    }
                                    mysqli_stmt_close($items_stmt);

                                    if (empty($items)) {
                                        throw new Exception("No products were found for this order.");
                                    }

                                    /* ---- CHECK STOCK ---- */
                                    foreach ($items as $item) {
                                        $required  = (int)$item['quantity'];
                                        $available = (int)$item['stock'];

                                        if ($available < $required) {
                                            throw new Exception(
                                                $item['name'] .
                                                " has only " . $available .
                                                " item(s) available, but " . $required . " required."
                                            );
                                        }
                                    }

                                    /* ---- DEDUCT STOCK ---- */
                                    foreach ($items as $item) {

                                        $product_id = (int)$item['product_id'];
                                        $quantity   = (int)$item['quantity'];

                                        $stock_stmt = mysqli_prepare(
                                            $conn,
                                            "UPDATE products SET stock = stock - ?
                                             WHERE id = ? AND stock >= ?"
                                        );

                                        if (!$stock_stmt) {
                                            throw new Exception("Unable to prepare stock update.");
                                        }

                                        mysqli_stmt_bind_param(
                                            $stock_stmt,
                                            "iii",
                                            $quantity,
                                            $product_id,
                                            $quantity
                                        );

                                        if (
                                            !mysqli_stmt_execute($stock_stmt) ||
                                            mysqli_stmt_affected_rows($stock_stmt) !== 1
                                        ) {
                                            mysqli_stmt_close($stock_stmt);
                                            throw new Exception("Stock could not be updated.");
                                        }

                                        mysqli_stmt_close($stock_stmt);
                                    }

                                    /* ---- UPDATE ORDER ---- */
                                    $update_stmt = mysqli_prepare(
                                        $conn,
                                        "UPDATE orders
                                         SET status = ?, tracking_status = ?, stock_deducted = 1
                                         WHERE id = ? LIMIT 1"
                                    );

                                    if (!$update_stmt) {
                                        throw new Exception("Unable to update order.");
                                    }

                                    mysqli_stmt_bind_param(
                                        $update_stmt,
                                        "ssi",
                                        $new_status,
                                        $new_status,
                                        $order_id
                                    );

                                    if (!mysqli_stmt_execute($update_stmt)) {
                                        mysqli_stmt_close($update_stmt);
                                        throw new Exception("Order status could not be updated.");
                                    }

                                    mysqli_stmt_close($update_stmt);

                                    mysqli_commit($conn);

                                    $message = "Order status updated and stock deducted successfully.";

                                } catch (Exception $e) {
                                    mysqli_rollback($conn);
                                    $error = $e->getMessage();
                                }

                            } else {

                                /* ---- NORMAL STATUS UPDATE ---- */
                                $update_stmt = mysqli_prepare(
                                    $conn,
                                    "UPDATE orders
                                     SET status = ?, tracking_status = ?
                                     WHERE id = ? LIMIT 1"
                                );

                                if (!$update_stmt) {
                                    $error = "Unable to update order.";
                                } else {

                                    mysqli_stmt_bind_param(
                                        $update_stmt,
                                        "ssi",
                                        $new_status,
                                        $new_status,
                                        $order_id
                                    );

                                    if (mysqli_stmt_execute($update_stmt)) {
                                        $message = "Order status updated successfully.";
                                    } else {
                                        $error = "Failed to update order status.";
                                    }

                                    mysqli_stmt_close($update_stmt);
                                }
                            }
                        }
                    }
                }
            }
        }

        /* =================================================
           ASSIGN DELIVERY PARTNER
        ================================================= */

        elseif ($action === 'assign_delivery') {

            $order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
            $delivery_partner_id = filter_input(
                INPUT_POST,
                'delivery_partner_id',
                FILTER_VALIDATE_INT
            );

            if (!$order_id) {
                $error = "Invalid order.";
            } elseif (!$delivery_partner_id) {
                $error = "Please select a delivery partner.";
            } else {

                $partner_stmt = mysqli_prepare(
                    $conn,
                    "SELECT id, name, phone FROM staff
                     WHERE id = ? AND role = 'delivery_partner' AND status = 'Active'
                     LIMIT 1"
                );

                if (!$partner_stmt) {
                    $error = "Unable to verify delivery partner.";
                } else {

                    mysqli_stmt_bind_param($partner_stmt, "i", $delivery_partner_id);
                    mysqli_stmt_execute($partner_stmt);

                    $partner_result = mysqli_stmt_get_result($partner_stmt);
                    $partner        = mysqli_fetch_assoc($partner_result);

                    mysqli_stmt_close($partner_stmt);

                    if (!$partner) {
                        $error = "Selected delivery partner is not active or does not exist.";
                    } else {

                        $partner_name = $partner['name'];

                        $update_stmt = mysqli_prepare(
                            $conn,
                            "UPDATE orders
                             SET delivery_partner_id = ?, delivery_partner = ?
                             WHERE id = ? LIMIT 1"
                        );

                        if (!$update_stmt) {
                            $error = "Unable to assign delivery partner.";
                        } else {

                            mysqli_stmt_bind_param(
                                $update_stmt,
                                "isi",
                                $delivery_partner_id,
                                $partner_name,
                                $order_id
                            );

                            if (mysqli_stmt_execute($update_stmt)) {
                                $message = "Delivery partner assigned successfully.";
                            } else {
                                $error = "Failed to assign delivery partner.";
                            }

                            mysqli_stmt_close($update_stmt);
                        }
                    }
                }
            }
        }
    }
}


/* =========================================================
   SEARCH / FILTER
========================================================= */

$search        = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');


/* =========================================================
   GET DELIVERY PARTNERS
========================================================= */

$partners = [];

$partners_query = mysqli_query(
    $conn,
    "SELECT id, name, phone FROM staff
     WHERE role = 'delivery_partner' AND status = 'Active'
     ORDER BY name ASC"
);

if ($partners_query) {
    while ($partner = mysqli_fetch_assoc($partners_query)) {
        $partners[] = $partner;
    }
}


/* =========================================================
   ORDER QUERY (prepared)
========================================================= */

$sql = "
    SELECT
        o.id,
        o.order_number,
        o.fullname,
        o.phone,
        o.total,
        o.status,
        o.payment_method,
        o.payment_status,
        o.tracking_status,
        o.delivery_partner_id,
        o.delivery_partner,
        o.order_date,
        o.created_at,
        o.stock_deducted,
        s.name  AS assigned_partner_name,
        s.phone AS assigned_partner_phone
    FROM orders o
    LEFT JOIN staff s ON o.delivery_partner_id = s.id
    WHERE 1
";

$params = [];
$types  = '';

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE ? OR o.fullname LIKE ? OR o.phone LIKE ?)";
    $like     = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'sss';
}

if (
    $status_filter !== '' &&
    in_array($status_filter, $allowed_statuses, true)
) {
    $sql .= "
        AND (
            o.tracking_status = ?
            OR (
                (o.tracking_status IS NULL OR o.tracking_status = '')
                AND o.status = ?
            )
        )
    ";
    $params[] = $status_filter;
    $params[] = $status_filter;
    $types   .= 'ss';
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

$orders_result = false;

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
        $orders_result = mysqli_stmt_get_result($stmt);
    }
}


/* =========================================================
   ORDER COUNTS
========================================================= */

$count_query = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_orders,
        SUM(
            CASE
                WHEN COALESCE(NULLIF(tracking_status, ''), status)
                     IN ('Order Placed', 'Processing')
                THEN 1 ELSE 0
            END
        ) AS pending_orders,
        SUM(
            CASE
                WHEN COALESCE(NULLIF(tracking_status, ''), status)
                     IN ('Shipped', 'Out for Delivery')
                THEN 1 ELSE 0
            END
        ) AS shipped_orders,
        SUM(
            CASE
                WHEN COALESCE(NULLIF(tracking_status, ''), status) = 'Delivered'
                THEN 1 ELSE 0
            END
        ) AS delivered_orders
     FROM orders"
);

$counts = $count_query ? mysqli_fetch_assoc($count_query) : [];

$total_orders     = (int)($counts['total_orders']     ?? 0);
$pending_orders   = (int)($counts['pending_orders']   ?? 0);
$shipped_orders   = (int)($counts['shipped_orders']   ?? 0);
$delivered_orders = (int)($counts['delivered_orders'] ?? 0);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | GlowCare Staff</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/staff.css?v=1">
</head>

<body>

<header class="topbar">
    <div class="brand">
        <i class="bi bi-leaf-fill"></i>
        <span>GlowCare</span>
        <span class="staff-label">Staff Portal</span>
    </div>
    <div class="user-area">
        <div class="user-icon"><i class="bi bi-person"></i></div>
        <div class="user-info">
            <span>Welcome back</span>
            <strong><?= htmlspecialchars($staff_name); ?></strong>
        </div>
        <a href="logout.php" class="logout">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</header>

<nav class="navbar">
    <a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="orders.php" class="nav-link active"><i class="bi bi-box"></i> Orders</a>
    <a href="stock.php" class="nav-link"><i class="bi bi-boxes"></i> Stock</a>
    <a href="cancellations.php" class="nav-link"><i class="bi bi-x-circle"></i> Cancellations</a>
    <a href="messages.php" class="nav-link"><i class="bi bi-chat-dots"></i> Messages</a>
</nav>

<main class="container">

    <div class="page-label">ORDER MANAGEMENT</div>
    <h1>Manage Orders</h1>
    <p class="subtitle">
        View customer orders, update their progress, manage stock and assign delivery partners.
    </p>

    <?php if ($message !== ""): ?>
        <div class="message success">
            <i class="bi bi-check-circle-fill"></i>
            <?= htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="message error">
            <i class="bi bi-exclamation-circle-fill"></i>
            <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="summary">
        <a href="orders.php" class="summary-card">
            <div class="summary-icon"><i class="bi bi-box-seam"></i></div>
            <div>
                <span class="summary-number"><?= $total_orders; ?></span>
                <span class="summary-label">Total Orders</span>
            </div>
        </a>
        <a href="orders.php?status=Processing" class="summary-card">
            <div class="summary-icon"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <span class="summary-number"><?= $pending_orders; ?></span>
                <span class="summary-label">Pending Orders</span>
            </div>
        </a>
        <a href="orders.php?status=Shipped" class="summary-card">
            <div class="summary-icon"><i class="bi bi-truck"></i></div>
            <div>
                <span class="summary-number"><?= $shipped_orders; ?></span>
                <span class="summary-label">Shipped Orders</span>
            </div>
        </a>
        <a href="orders.php?status=Delivered" class="summary-card">
            <div class="summary-icon"><i class="bi bi-check-circle"></i></div>
            <div>
                <span class="summary-number"><?= $delivered_orders; ?></span>
                <span class="summary-label">Delivered Orders</span>
            </div>
        </a>
    </div>

    <div class="filter-box">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="search">Search Orders</label>
                <div class="search-input">
                    <i class="bi bi-search"></i>
                    <input type="text" id="search" name="search"
                           placeholder="Search by order number, customer name or phone..."
                           value="<?= htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="status">Order Status</label>
                <select name="status" id="status">
                    <option value="">All Statuses</option>
                    <?php foreach ($allowed_statuses as $status): ?>
                        <option value="<?= htmlspecialchars($status); ?>"
                            <?= $status_filter === $status ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($status); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="filter-btn">
                <i class="bi bi-funnel"></i> Filter
            </button>
            <?php if ($search !== '' || $status_filter !== ''): ?>
                <a href="orders.php" class="clear-btn">
                    <i class="bi bi-x-lg"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <section class="table-section">
        <div class="table-header">
            <div>
                <h2><i class="bi bi-box-seam"></i> Customer Orders</h2>
                <p>Update order progress, monitor stock and assign delivery partners.</p>
            </div>
            <div class="result-count">
                <?php echo $orders_result ? mysqli_num_rows($orders_result) : 0; ?> results
            </div>
        </div>

        <div class="table-scroll">
            <?php if ($orders_result && mysqli_num_rows($orders_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Stock</th>
                            <th>Order Date</th>
                            <th>Delivery Partner</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                        <?php
                        $status = $order['tracking_status']
                            ?: $order['status']
                            ?: 'Order Placed';

                        $status_class = 'status-placed';
                        switch ($status) {
                            case 'Processing':       $status_class = 'status-processing'; break;
                            case 'Shipped':          $status_class = 'status-shipped';    break;
                            case 'Out for Delivery': $status_class = 'status-out';        break;
                            case 'Delivered':        $status_class = 'status-delivered';  break;
                        }
                        ?>
                        <tr>
                            <td>
                                <div class="order-number">
                                    #<?= htmlspecialchars($order['order_number'] ?: $order['id']); ?>
                                </div>
                            </td>
                            <td>
                                <div class="customer-name">
                                    <?= htmlspecialchars($order['fullname'] ?: 'Unknown'); ?>
                                </div>
                                <div class="customer-phone">
                                    <i class="bi bi-telephone"></i>
                                    <?= htmlspecialchars($order['phone'] ?: '-'); ?>
                                </div>
                            </td>
                            <td>
                                <span class="total">
                                    Rs. <?= number_format((float)$order['total'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (strtolower($order['payment_status'] ?? '') === 'paid'): ?>
                                    <span class="payment payment-paid">
                                        <i class="bi bi-check-circle-fill"></i> Paid
                                    </span>
                                <?php else: ?>
                                    <span class="payment payment-pending">
                                        <i class="bi bi-clock-fill"></i>
                                        <?= htmlspecialchars($order['payment_status'] ?: 'Pending'); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="current-status">
                                    <span class="status <?= $status_class; ?>">
                                        <i class="bi bi-circle-fill"></i>
                                        <?= htmlspecialchars($status); ?>
                                    </span>
                                </div>
                                <form method="POST" class="status-form">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id"
                                           value="<?= (int)$order['id']; ?>">
                                    <select name="tracking_status" required>
                                        <?php foreach ($allowed_statuses as $option_status): ?>
                                            <option value="<?= htmlspecialchars($option_status); ?>"
                                                <?= $status === $option_status ? 'selected' : ''; ?>>
                                                <?= htmlspecialchars($option_status); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" title="Update order status">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <?php if ((int)$order['stock_deducted'] === 1): ?>
                                    <span class="stock-deducted">
                                        <i class="bi bi-check-circle-fill"></i> Deducted
                                    </span>
                                <?php else: ?>
                                    <span class="stock-pending">
                                        <i class="bi bi-clock-fill"></i> Pending
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="order-date">
                                    <?= !empty($order['order_date'])
                                        ? date('M d, Y', strtotime($order['order_date']))
                                        : '-'; ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($order['assigned_partner_name'])): ?>
                                    <div class="assigned">
                                        <i class="bi bi-person-check-fill"></i>
                                        <div>
                                            <strong>
                                                <?= htmlspecialchars($order['assigned_partner_name']); ?>
                                            </strong>
                                            <?php if (!empty($order['assigned_partner_phone'])): ?>
                                                <small>
                                                    <i class="bi bi-telephone"></i>
                                                    <?= htmlspecialchars($order['assigned_partner_phone']); ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="not-assigned">
                                        <i class="bi bi-exclamation-circle-fill"></i> Not Assigned
                                    </div>
                                <?php endif; ?>

                                <form method="POST" class="assign-form">
                                    <input type="hidden" name="csrf_token"
                                           value="<?= htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="action" value="assign_delivery">
                                    <input type="hidden" name="order_id"
                                           value="<?= (int)$order['id']; ?>">
                                    <select name="delivery_partner_id" required>
                                        <option value="">Select Partner</option>
                                        <?php foreach ($partners as $partner): ?>
                                            <option value="<?= (int)$partner['id']; ?>"
                                                <?= ((int)$order['delivery_partner_id'] === (int)$partner['id'])
                                                    ? 'selected' : ''; ?>>
                                                <?= htmlspecialchars($partner['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" title="Assign delivery partner">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty">
                    <i class="bi bi-inbox"></i>
                    <strong>No orders found</strong>
                    <p>There are no orders matching your search or filter.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

</body>
</html>