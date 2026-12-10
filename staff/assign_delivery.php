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

require_once "../php/db.php";

/* =========================================================
   CSRF TOKEN
========================================================= */

if (empty($_SESSION['staff_csrf'])) {
    $_SESSION['staff_csrf'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['staff_csrf'];

$message = "";
$error = "";

/* =========================================================
   HANDLE ASSIGNMENT FORM SUBMISSION
   ========================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = $_POST['csrf_token'] ?? '';

    if ($posted_token === '' || !hash_equals($csrf_token, $posted_token)) {
        $error = "Invalid request. Please try again.";
    } else {
        $order_id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
        $partner_id = filter_input(INPUT_POST, 'delivery_partner_id', FILTER_VALIDATE_INT);

        if (!$order_id) {
            $error = "Invalid order selected.";
        } elseif (!$partner_id) {
            $error = "Please select a delivery partner.";
        } else {
            // Verify partner exists and is active
            $stmt = mysqli_prepare($conn, "SELECT name FROM staff WHERE id = ? AND role = 'delivery_partner' AND status = 'Active' LIMIT 1");
            mysqli_stmt_bind_param($stmt, "i", $partner_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $partner = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            if (!$partner) {
                $error = "Selected delivery partner is not active or does not exist.";
            } else {
                // Assign the partner to the order
                $partner_name = $partner['name'];
                $update_stmt = mysqli_prepare($conn, "UPDATE orders SET delivery_partner_id = ?, delivery_partner = ? WHERE id = ? LIMIT 1");
                mysqli_stmt_bind_param($update_stmt, "isi", $partner_id, $partner_name, $order_id);

                if (mysqli_stmt_execute($update_stmt)) {
                    $message = "Successfully assigned to " . htmlspecialchars($partner_name) . "!";
                } else {
                    $error = "Database error: Could not assign the delivery partner.";
                }
                mysqli_stmt_close($update_stmt);
            }
        }
    }
}

/* =========================================================
   FETCH UNASSIGNED ORDERS
   ========================================================== */

$orders_query = mysqli_query(
    $conn,
    "SELECT id, order_number, fullname, city, total, created_at 
     FROM orders 
     WHERE delivery_partner_id IS NULL 
     AND LOWER(status) NOT IN ('delivered', 'cancelled')
     ORDER BY created_at ASC"
);

/* =========================================================
   FETCH ACTIVE DELIVERY PARTNERS
   ========================================================== */

$partners_query = mysqli_query(
    $conn,
    "SELECT id, name, phone 
     FROM staff 
     WHERE role = 'delivery_partner' 
     AND status = 'Active' 
     ORDER BY name ASC"
);

$partners = [];
if ($partners_query) {
    while ($p = mysqli_fetch_assoc($partners_query)) {
        $partners[] = $p;
    }
}

// Get order ID from URL if a specific "Assign" button was clicked
$selected_order_id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Delivery | GlowCare Staff</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f5f8f5; color: #37474f; }
        
        .topbar { min-height: 72px; background: #ffffff; border-bottom: 1px solid #e1e8e2; display: flex; align-items: center; justify-content: space-between; padding: 0 30px; }
        .brand { display: flex; align-items: center; gap: 10px; color: #1b5e20; font-size: 22px; font-weight: 700; }
        .brand i { font-size: 26px; }
        .top-actions { display: flex; align-items: center; gap: 20px; }
        .top-actions a { text-decoration: none; font-size: 14px; font-weight: 600; }
        .back { color: #2e7d32; }
        .back:hover { text-decoration: underline; }
        .logout { color: #c62828; }
        .logout:hover { text-decoration: underline; }

        .container { max-width: 1100px; margin: auto; padding: 35px 25px; }
        .page-title { margin-bottom: 25px; }
        .page-title h1 { margin: 0 0 8px; color: #1b5e20; font-size: 30px; }
        .page-title p { margin: 0; color: #78909c; font-size: 15px; }

        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }
        .alert.success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .alert.error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }

        .card { background: #ffffff; border: 1px solid #e1e8e2; border-radius: 14px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.04); }
        
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th { background: #f1f8f2; color: #1b5e20; text-align: left; padding: 14px; font-size: 13px; white-space: nowrap; }
        td { padding: 14px; border-top: 1px solid #edf1ee; font-size: 14px; vertical-align: middle; }
        tr:hover td { background: #fafdfb; }

        .form-control { width: 100%; padding: 8px 12px; border: 1px solid #cfd8dc; border-radius: 6px; font-size: 13px; outline: none; background: #fff; }
        .form-control:focus { border-color: #43a047; }
        
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 7px; text-decoration: none; font-size: 13px; font-weight: 700; border: none; cursor: pointer; }
        .btn-green { background: #2e7d32; color: #ffffff; }
        .btn-green:hover { background: #1b5e20; }
        .btn-light { background: #eceff1; color: #455a64; text-decoration: none; }
        .btn-light:hover { background: #cfd8dc; }

        .empty { text-align: center; padding: 50px 20px; color: #78909c; }
        .empty i { display: block; font-size: 45px; margin-bottom: 12px; color: #90a4ae; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="brand"><i class="bi bi-truck"></i> GlowCare Staff</div>
    <div class="top-actions">
        <a href="delivery.php" class="back"><i class="bi bi-arrow-left"></i> Back to Delivery</a>
        <a href="logout.php" class="logout"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>
</div>

<div class="container">

    <div class="page-title">
        <h1><i class="bi bi-person-plus"></i> Assign Delivery Partner</h1>
        <p>Select an unassigned order and choose a delivery partner.</p>
    </div>

    <?php if ($message !== ""): ?>
        <div class="alert success"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <?php if ($orders_query && mysqli_num_rows($orders_query) > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>City</th>
                            <th>Total</th>
                            <th>Select Partner & Assign</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = mysqli_fetch_assoc($orders_query)): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($order['order_number'] ?: $order['id']); ?></strong></td>
                                <td><?= htmlspecialchars($order['fullname']); ?></td>
                                <td><?= htmlspecialchars($order['city'] ?: 'N/A'); ?></td>
                                <td>Rs. <?= number_format((float)$order['total'], 2); ?></td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 10px; align-items: center;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token); ?>">
                                        <input type="hidden" name="order_id" value="<?= (int)$order['id']; ?>">
                                        
                                        <select name="delivery_partner_id" class="form-control" required>
                                            <option value="">-- Choose Partner --</option>
                                            <?php foreach ($partners as $partner): ?>
                                                <option value="<?= (int)$partner['id']; ?>">
                                                    <?= htmlspecialchars($partner['name']); ?>
                                                    <?= !empty($partner['phone']) ? '(' . htmlspecialchars($partner['phone']) . ')' : ''; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit" class="btn btn-green">
                                            <i class="bi bi-check-lg"></i> Assign
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty">
                <i class="bi bi-check-circle"></i>
                <h3>All caught up!</h3>
                <p>There are currently no unassigned orders.</p>
                <a href="delivery.php" class="btn btn-light" style="margin-top: 15px;">Return to Delivery</a>
            </div>
        <?php endif; ?>
    </div>

</div>

</body>
</html>