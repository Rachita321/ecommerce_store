<?php

session_start();

/* =========================================================
   DELIVERY PARTNER AUTHENTICATION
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

/* =========================================================
   STAFF INFORMATION
========================================================= */

$delivery_partner_id = (int) $_SESSION['staff_id'];

$staff_name = $_SESSION['staff_name'] ?? 'Delivery Partner';
$staff_image = '';

$staff_sql = "
    SELECT name, profile_image
    FROM staff
    WHERE id = ?
      AND role = 'delivery_partner'
    LIMIT 1
";

$staff_stmt = mysqli_prepare($conn, $staff_sql);

if ($staff_stmt) {

    mysqli_stmt_bind_param(
        $staff_stmt,
        "i",
        $delivery_partner_id
    );

    mysqli_stmt_execute($staff_stmt);

    $staff_result = mysqli_stmt_get_result($staff_stmt);

    if ($staff_row = mysqli_fetch_assoc($staff_result)) {

        $staff_name = $staff_row['name'] ?: $staff_name;
        $staff_image = trim($staff_row['profile_image'] ?? '');
    }

    mysqli_stmt_close($staff_stmt);
}

/* =========================================================
   PROFILE IMAGE
========================================================= */

$profile_image_path = '';

if ($staff_image !== '') {

    $profile_file = dirname(__DIR__, 2)
        . DIRECTORY_SEPARATOR
        . 'images'
        . DIRECTORY_SEPARATOR
        . basename($staff_image);

    if (is_file($profile_file)) {

        $profile_image_path =
            '../../images/' . basename($staff_image);
    }
}

/* =========================================================
   GET ASSIGNED ORDERS
========================================================= */

$sql = "
    SELECT
        id,
        order_number,
        fullname,
        phone,
        address,
        province,
        city,
        total,
        payment_method,
        payment_status,
        status,
        tracking_status,
        tracking_number,
        current_location,
        estimated_delivery,
        order_date
    FROM orders
    WHERE delivery_partner_id = ?
    ORDER BY id DESC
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
   STATISTICS
========================================================= */

$stats_sql = "
    SELECT
        COUNT(*) AS total_orders,

        SUM(
            tracking_status IN (
                'Order Placed',
                'Processing',
                'Out for Delivery'
            )
        ) AS pending_orders,

        SUM(
            tracking_status = 'Shipped'
        ) AS shipped_orders,

        SUM(
            tracking_status = 'Delivered'
        ) AS delivered_orders

    FROM orders
    WHERE delivery_partner_id = ?
";

$stats_stmt = mysqli_prepare(
    $conn,
    $stats_sql
);

if (!$stats_stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $stats_stmt,
    "i",
    $delivery_partner_id
);

mysqli_stmt_execute($stats_stmt);

$stats_result = mysqli_stmt_get_result(
    $stats_stmt
);

$stats = mysqli_fetch_assoc(
    $stats_result
);

$total_orders = (int) (
    $stats['total_orders'] ?? 0
);

$pending_orders = (int) (
    $stats['pending_orders'] ?? 0
);

$shipped_orders = (int) (
    $stats['shipped_orders'] ?? 0
);

$delivered_orders = (int) (
    $stats['delivered_orders'] ?? 0
);

mysqli_stmt_close($stats_stmt);

/* =========================================================
   PROFILE INITIAL
========================================================= */

$name_parts = preg_split(
    '/\s+/',
    trim($staff_name)
);

$profile_initial = strtoupper(
    substr($name_parts[0] ?? 'D', 0, 1)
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

    <title>Delivery Dashboard | GlowCare</title>

    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- Google Font -->
    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- Dashboard CSS -->
    <link
        rel="stylesheet"
        href="../css/dashboard.css"
    >

</head>

<body>

<!-- =====================================================
     TOP NAVBAR
===================================================== -->

<header class="topbar">

    <div class="topbar-inner">

        <!-- BRAND -->

        <a
            href="dashboard.php"
            class="brand"
        >

            <div class="brand-logo">
                <i class="bi bi-leaf-fill"></i>
            </div>

            <div class="brand-text">

                <strong>GlowCare</strong>

                <span>Delivery Portal</span>

            </div>

        </a>


        <!-- RIGHT SIDE -->

        <div class="topbar-right">

            <div class="welcome-mini">

                <span>Welcome back</span>

                <strong>
                    <?= htmlspecialchars($staff_name); ?>
                </strong>

            </div>


            <!-- PROFILE -->

            <a
                href="profile.php"
                class="profile-mini"
                title="My Profile"
            >

                <?php if ($profile_image_path !== ''): ?>

                    <img
                        src="<?= htmlspecialchars($profile_image_path); ?>"
                        alt="Profile"
                    >

                <?php else: ?>

                    <div class="profile-fallback">
                        <?= htmlspecialchars($profile_initial); ?>
                    </div>

                <?php endif; ?>

            </a>


            <!-- LOGOUT -->

            <a
                href="../logout.php"
                class="logout-btn"
                title="Logout"
            >

                <i class="bi bi-box-arrow-right"></i>

                <span>Logout</span>

            </a>

        </div>

    </div>

</header>


<!-- =====================================================
     MAIN
===================================================== -->

<main class="dashboard-container">


    <!-- =================================================
         WELCOME HERO
    ================================================= -->

    <section class="hero">

        <div class="hero-content">

            <div class="hero-icon">

                <i class="bi bi-truck"></i>

            </div>

            <div>

                <span class="hero-label">
                    DELIVERY PARTNER
                </span>

                <h1>
                    Delivery Dashboard
                </h1>

                <p>
                    Manage your assigned orders and keep deliveries moving smoothly.
                </p>

            </div>

        </div>


        <a
            href="delivery_history.php"
            class="hero-history-btn"
        >

            <i class="bi bi-clock-history"></i>

            Delivery History

        </a>

    </section>


    <!-- =================================================
         STATISTICS
    ================================================= -->

    <section class="stats-grid">


        <!-- TOTAL ORDERS -->

        <div class="stat-card total">

            <div class="stat-icon">

                <i class="bi bi-box-seam"></i>

            </div>

            <div class="stat-info">

                <span>My Orders</span>

                <strong>
                    <?= $total_orders; ?>
                </strong>

                <small>
                    Assigned to you
                </small>

            </div>

        </div>


        <!-- PENDING -->

        <div class="stat-card pending">

            <div class="stat-icon">

                <i class="bi bi-hourglass-split"></i>

            </div>

            <div class="stat-info">

                <span>Pending</span>

                <strong>
                    <?= $pending_orders; ?>
                </strong>

                <small>
                    Need attention
                </small>

            </div>

        </div>


        <!-- SHIPPED -->

        <div class="stat-card shipped">

            <div class="stat-icon">

                <i class="bi bi-truck"></i>

            </div>

            <div class="stat-info">

                <span>Shipped</span>

                <strong>
                    <?= $shipped_orders; ?>
                </strong>

                <small>
                    On the way
                </small>

            </div>

        </div>


        <!-- DELIVERED -->

        <div class="stat-card delivered">

            <div class="stat-icon">

                <i class="bi bi-check2-circle"></i>

            </div>

            <div class="stat-info">

                <span>Delivered</span>

                <strong>
                    <?= $delivered_orders; ?>
                </strong>

                <small>
                    Successfully completed
                </small>

            </div>

        </div>


    </section>


    <!-- =================================================
         QUICK ACTIONS
    ================================================= -->

    <section class="quick-section">

        <div class="section-heading">

            <div>

                <span class="section-kicker">
                    SHORTCUTS
                </span>

                <h2>
                    Quick Actions
                </h2>

            </div>

        </div>


        <div class="quick-grid">


            <!-- HISTORY -->

            <a
                href="delivery_history.php"
                class="quick-card"
            >

                <div class="quick-icon history">
                    <i class="bi bi-clock-history"></i>
                </div>

                <div class="quick-text">

                    <strong>
                        Delivery History
                    </strong>

                    <span>
                        View completed and cancelled deliveries
                    </span>

                </div>

                <i class="bi bi-arrow-up-right quick-arrow"></i>

            </a>


            <!-- PROFILE -->

            <a
                href="profile.php"
                class="quick-card"
            >

                <div class="quick-icon profile">
                    <i class="bi bi-person-circle"></i>
                </div>

                <div class="quick-text">

                    <strong>
                        My Profile
                    </strong>

                    <span>
                        View your delivery partner information
                    </span>

                </div>

                <i class="bi bi-arrow-up-right quick-arrow"></i>

            </a>


            <!-- EDIT -->

            <a
                href="edit_profile.php"
                class="quick-card"
            >

                <div class="quick-icon edit">
                    <i class="bi bi-person-gear"></i>
                </div>

                <div class="quick-text">

                    <strong>
                        Edit Profile
                    </strong>

                    <span>
                        Update your name, phone and photo
                    </span>

                </div>

                <i class="bi bi-arrow-up-right quick-arrow"></i>

            </a>


            <!-- PASSWORD -->

            <a
                href="change_password.php"
                class="quick-card"
            >

                <div class="quick-icon security">
                    <i class="bi bi-shield-lock"></i>
                </div>

                <div class="quick-text">

                    <strong>
                        Change Password
                    </strong>

                    <span>
                        Keep your delivery account secure
                    </span>

                </div>

                <i class="bi bi-arrow-up-right quick-arrow"></i>

            </a>


        </div>

    </section>


    <!-- =================================================
         ORDERS
    ================================================= -->

    <section class="orders-card">


        <!-- HEADER -->

        <div class="orders-header">

            <div class="orders-title">

                <div class="orders-title-icon">
                    <i class="bi bi-boxes"></i>
                </div>

                <div>

                    <span>
                        DELIVERY MANAGEMENT
                    </span>

                    <h2>
                        My Assigned Orders
                    </h2>

                </div>

            </div>


            <a
                href="delivery_history.php"
                class="view-history"
            >

                View History

                <i class="bi bi-arrow-right"></i>

            </a>

        </div>


        <!-- TABLE -->

        <div class="table-wrapper">


            <?php if (mysqli_num_rows($result) > 0): ?>

                <table class="orders-table">

                    <thead>

                        <tr>

                            <th>Order</th>

                            <th>Customer</th>

                            <th>Phone</th>

                            <th>Delivery Address</th>

                            <th>Total</th>

                            <th>Payment</th>

                            <th>Status</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php while (
                        $row = mysqli_fetch_assoc($result)
                    ): ?>


                        <?php

                        /* =====================================
                           TRACKING STATUS
                        ===================================== */

                        $tracking = trim(
                            $row['tracking_status'] ?? ''
                        );

                        if ($tracking === '') {

                            $tracking = trim(
                                $row['status'] ?? ''
                            );
                        }

                        if ($tracking === '') {

                            $tracking = 'Order Placed';
                        }


                        /* =====================================
                           BADGE CLASS
                        ===================================== */

                        $badge_class = 'placed';

                        switch ($tracking) {

                            case 'Processing':

                                $badge_class = 'processing';

                                break;

                            case 'Shipped':

                                $badge_class = 'shipped';

                                break;

                            case 'Out for Delivery':

                                $badge_class = 'out-delivery';

                                break;

                            case 'Delivered':

                                $badge_class = 'delivered';

                                break;

                            case 'Cancelled':

                                $badge_class = 'cancelled';

                                break;

                            case 'Failed':

                                $badge_class = 'cancelled';

                                break;
                        }

                        ?>


                        <tr>


                            <!-- ORDER -->

                            <td>

                                <div class="order-id">

                                    <span class="order-hash">
                                        #
                                    </span>

                                    <?= htmlspecialchars(
                                        $row['order_number']
                                        ?: $row['id']
                                    ); ?>

                                </div>

                            </td>


                            <!-- CUSTOMER -->

                            <td>

                                <div class="customer-cell">

                                    <div class="customer-avatar">

                                        <?= strtoupper(
                                            substr(
                                                trim(
                                                    $row['fullname'] ?? 'C'
                                                ),
                                                0,
                                                1
                                            )
                                        ); ?>

                                    </div>

                                    <span class="customer-name">

                                        <?= htmlspecialchars(
                                            $row['fullname'] ?? '-'
                                        ); ?>

                                    </span>

                                </div>

                            </td>


                            <!-- PHONE -->

                            <td>

                                <a
                                    href="tel:<?= htmlspecialchars($row['phone'] ?? ''); ?>"
                                    class="phone-link"
                                >

                                    <i class="bi bi-telephone"></i>

                                    <?= htmlspecialchars(
                                        $row['phone'] ?? '-'
                                    ); ?>

                                </a>

                            </td>


                            <!-- ADDRESS -->

                            <td>

                                <div class="address-cell">

                                    <i class="bi bi-geo-alt"></i>

                                    <div>

                                        <span>
                                            <?= htmlspecialchars(
                                                $row['address'] ?? '-'
                                            ); ?>
                                        </span>

                                        <?php if (
                                            !empty($row['city']) ||
                                            !empty($row['province'])
                                        ): ?>

                                            <small>

                                                <?= htmlspecialchars(
                                                    $row['city'] ?? ''
                                                ); ?>

                                                <?php if (
                                                    !empty($row['city']) &&
                                                    !empty($row['province'])
                                                ): ?>
                                                    ,
                                                <?php endif; ?>

                                                <?= htmlspecialchars(
                                                    $row['province'] ?? ''
                                                ); ?>

                                            </small>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </td>


                            <!-- TOTAL -->

                            <td>

                                <span class="amount">

                                    Rs.
                                    <?= number_format(
                                        (float) $row['total'],
                                        2
                                    ); ?>

                                </span>

                            </td>


                            <!-- PAYMENT -->

                            <td>

                                <?php if (
                                    strtolower(
                                        trim(
                                            $row['payment_status'] ?? ''
                                        )
                                    ) === 'paid'
                                ): ?>

                                    <span class="payment paid">

                                        <i class="bi bi-check-circle-fill"></i>

                                        Paid

                                    </span>

                                <?php else: ?>

                                    <span class="payment pending">

                                        <i class="bi bi-clock-fill"></i>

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
                                    class="status <?= htmlspecialchars(
                                        $badge_class
                                    ); ?>"
                                >

                                    <span class="status-dot"></span>

                                    <?= htmlspecialchars(
                                        $tracking
                                    ); ?>

                                </span>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <div class="action-buttons">


                                    <!-- DETAILS -->

                                    <a
                                        href="delivery_details.php?order_id=<?= (int) $row['id']; ?>"
                                        class="action details"
                                        title="View Order Details"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </a>


                                    <!-- UPDATE -->

                                    <?php if (
                                        $tracking !== 'Delivered' &&
                                        $tracking !== 'Cancelled' &&
                                        $tracking !== 'Failed'
                                    ): ?>

                                        <a
                                            href="update_status.php?order_id=<?= (int) $row['id']; ?>"
                                            class="action update"
                                            title="Update Delivery Status"
                                        >

                                            <i class="bi bi-pencil-square"></i>

                                        </a>

                                    <?php else: ?>

                                        <span
                                            class="action completed"
                                            title="Completed"
                                        >

                                            <i class="bi bi-check-lg"></i>

                                        </span>

                                    <?php endif; ?>


                                </div>

                            </td>


                        </tr>


                    <?php endwhile; ?>


                    </tbody>

                </table>


            <?php else: ?>


                <!-- EMPTY STATE -->

                <div class="empty-state">

                    <div class="empty-icon">

                        <i class="bi bi-truck"></i>

                    </div>

                    <h3>
                        No Orders Assigned
                    </h3>

                    <p>
                        You currently have no delivery orders assigned to you.
                    </p>

                </div>


            <?php endif; ?>


        </div>

    </section>


    <!-- =================================================
         FOOTER
    ================================================= -->

    <footer class="dashboard-footer">

        <i class="bi bi-leaf-fill"></i>

        GlowCare Delivery Portal

        <span>•</span>

        Delivering care, one order at a time.

    </footer>


</main>


</body>
</html>