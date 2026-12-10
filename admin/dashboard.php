<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$page = "dashboard";
$pageTitle = "Dashboard";

/* =========================================================
   HELPER FUNCTION
========================================================= */
function getTotal($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if ($result) {
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ?? 0;
    }

    return 0;
}

/* =========================================================
   DASHBOARD STATISTICS
========================================================= */

$product_count = getTotal(
    $conn,
    "SELECT COUNT(*) AS total FROM products"
);

$user_count = getTotal(
    $conn,
    "SELECT COUNT(*) AS total FROM users"
);

$order_count = getTotal(
    $conn,
    "SELECT COUNT(*) AS total FROM orders"
);

$cancellation_count = getTotal(
    $conn,
    "SELECT COUNT(*) AS total
     FROM order_cancellations
     WHERE status = 'Pending'"
);

$review_count = getTotal(
    $conn,
    "SELECT COUNT(*) AS total FROM reviews"
);

$subscriber_count = getTotal(
    $conn,
    "SELECT COUNT(*) AS total FROM newsletter_subscribers"
);

$message_count = getTotal(
    $conn,
    "SELECT COUNT(*) AS total FROM contact_messages"
);

$low_stock = getTotal(
    $conn,
    "SELECT COUNT(*) AS total
     FROM products
     WHERE stock > 0
     AND stock <= 5"
);

$revenue = getTotal(
    $conn,
    "SELECT IFNULL(SUM(total), 0) AS total
     FROM orders"
);

$admin_name = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>GlowCare Dashboard</title>

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- Admin CSS -->
    <link
        rel="stylesheet"
        href="css/admin.css"
    >

    <!-- Dashboard CSS -->
    <link
        rel="stylesheet"
        href="css/admin_dashboard.css"
    >

</head>

<body>

<div class="admin-container">

    <!-- =====================================================
         SIDEBAR
    ====================================================== -->
    <?php include "includes/sidebar.php"; ?>


    <!-- =====================================================
         MAIN AREA
    ====================================================== -->
    <div class="main">

        <!-- Header -->
        <?php include "includes/header.php"; ?>


        <!-- Content -->
        <div class="content">

            <div class="dashboard">

                <!-- =================================================
                     WELCOME HEADER
                ================================================== -->
                <div class="dashboard-header">

                    <div class="welcome-card">

                        <h2>
                            <span>👋</span>
                            Welcome back, <?= $admin_name; ?>
                        </h2>

                        <p>
                            Manage your GlowCare store from one place.
                        </p>

                    </div>

                    <div class="dashboard-header-icon">
                        <i class="bi bi-speedometer2"></i>
                    </div>

                </div>


                <!-- =================================================
                     DASHBOARD CARDS
                ================================================== -->
                <div class="dashboard-grid">


                    <!-- Products -->
                    <a
                        href="products.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-box-seam"></i>
                        </div>

                        <h3>Products</h3>

                        <h2>
                            <?= number_format((int)$product_count); ?>
                        </h2>

                        <p>Manage Products</p>

                    </a>


                    <!-- Inventory -->
                    <a
                        href="inventory.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-boxes"></i>
                        </div>

                        <h3>Inventory</h3>

                        <h2>
                            <?= number_format((int)$product_count); ?>
                        </h2>

                        <p>Manage Inventory</p>

                    </a>


                    <!-- Categories -->
                    <a
                        href="categories.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-grid-fill"></i>
                        </div>

                        <h3>Categories</h3>

                        <p class="card-action-text">
                            Manage Categories
                        </p>

                    </a>


                    <!-- Customers -->
                    <a
                        href="users.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>

                        <h3>Customers</h3>

                        <h2>
                            <?= number_format((int)$user_count); ?>
                        </h2>

                        <p>Registered Customers</p>

                    </a>


                    <!-- Orders -->
                    <a
                        href="orders.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-cart-check-fill"></i>
                        </div>

                        <h3>Orders</h3>

                        <h2>
                            <?= number_format((int)$order_count); ?>
                        </h2>

                        <p>Customer Orders</p>

                    </a>


                    <!-- Cancellation Requests -->
                    <a
                        href="cancellation_requests.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-x-circle-fill"></i>
                        </div>

                        <h3>Cancellation Requests</h3>

                        <h2>
                            <?= number_format((int)$cancellation_count); ?>
                        </h2>

                        <p>Pending Requests</p>

                    </a>


                    <!-- Staff & Delivery -->
                    <a
                        href="delivery_partners.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-truck"></i>
                        </div>

                        <h3>Staff &amp; Delivery</h3>

                        <p class="card-action-text">
                            Manage Staff
                        </p>

                    </a>


                    <!-- Reviews -->
                    <a
                        href="reviews.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-star-fill"></i>
                        </div>

                        <h3>Reviews</h3>

                        <h2>
                            <?= number_format((int)$review_count); ?>
                        </h2>

                        <p>Customer Reviews</p>

                    </a>


                    <!-- Newsletter -->
                    <a
                        href="newsletter.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-envelope-paper-fill"></i>
                        </div>

                        <h3>Newsletter</h3>

                        <h2>
                            <?= number_format((int)$subscriber_count); ?>
                        </h2>

                        <p>Subscribers</p>

                    </a>


                    <!-- Messages -->
                    <a
                        href="contact_messages.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-chat-left-text-fill"></i>
                        </div>

                        <h3>Messages</h3>

                        <h2>
                            <?= number_format((int)$message_count); ?>
                        </h2>

                        <p>Contact Messages</p>

                    </a>


                    <!-- Analytics -->
                    <a
                        href="analytics.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-bar-chart-fill"></i>
                        </div>

                        <h3>Analytics</h3>

                        <p class="card-action-text">
                            View Analytics
                        </p>

                    </a>


                    <!-- Bill Settings -->
                    <a
                        href="bill_settings.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-receipt-cutoff"></i>
                        </div>

                        <h3>Bill Settings</h3>

                        <p class="card-action-text">
                            Invoice Settings
                        </p>

                    </a>


                    <!-- Reports -->
                    <a
                        href="reports.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-file-earmark-bar-graph-fill"></i>
                        </div>

                        <h3>Reports</h3>

                        <p class="card-action-text">
                            View Reports
                        </p>

                    </a>


                    <!-- Settings -->
                    <a
                        href="settings.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-gear-fill"></i>
                        </div>

                        <h3>Settings</h3>

                        <p class="card-action-text">
                            Store Settings
                        </p>

                    </a>


                    <!-- Revenue -->
                    <a
                        href="revenue.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-cash-stack"></i>
                        </div>

                        <h3>Revenue</h3>

                        <h2>
                            NPR <?= number_format((float)$revenue, 2); ?>
                        </h2>

                        <p>Total Revenue</p>

                    </a>


                    <!-- Low Stock -->
                    <a
                        href="low_stock.php"
                        class="dashboard-card"
                    >

                        <div class="dashboard-icon">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>

                        <h3>Low Stock</h3>

                        <h2>
                            <?= number_format((int)$low_stock); ?>
                        </h2>

                        <p>Needs Restocking</p>

                    </a>

                </div>

            </div>

        </div>

    </div>

</div>

</body>
</html>