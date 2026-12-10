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

    /* Delivery partner goes to delivery dashboard */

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


/* =========================================================
   STAFF INFORMATION
========================================================= */

$staffName  = $_SESSION['staff_name'] ?? 'Staff';
$staffEmail = $_SESSION['staff_email'] ?? '';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Staff Dashboard | GlowCare</title>


    <!-- Bootstrap Icons -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- Staff CSS -->
    <link
        rel="stylesheet"
        href="css/staff.css"
    >

</head>


<body>


<!-- =========================================================
     STAFF HEADER
========================================================= -->

<header class="staff-header">

    <div class="staff-header-inner">


        <!-- LOGO -->

<a href="dashboard.php" class="brand">
    <div class="brand-logo">
        <img src="../../images/logo.png" alt="GlowCare">
    </div>

    <div class="brand-text">
        <strong>GlowCare</strong>
        <span>Delivery Portal</span>
    </div>
</a>


        <!-- RIGHT SIDE -->

        <div class="staff-header-right">

            <div class="staff-user">

                <div class="staff-user-icon">

                    <i class="bi bi-person"></i>

                </div>

                <div class="staff-user-info">

                    <span>Welcome back</span>

                    <strong>
                        <?= htmlspecialchars($staffName); ?>
                    </strong>

                </div>

            </div>


            <a
                href="logout.php"
                class="staff-logout"
                onclick="return confirm('Are you sure you want to logout?');"
            >

                <i class="bi bi-box-arrow-right"></i>

                Logout

            </a>

        </div>

    </div>

</header>



<!-- =========================================================
     STAFF NAVIGATION
========================================================= -->

<nav class="staff-nav">

    <div class="staff-nav-inner">


        <!-- DASHBOARD -->

        <a
            href="dashboard.php"
            class="active"
        >

            <i class="bi bi-speedometer2"></i>

            <span>Dashboard</span>

        </a>


        <!-- ORDERS -->

        <a href="orders.php">

            <i class="bi bi-box-seam"></i>

            <span>Orders</span>

        </a>


        <!-- STOCK -->

        <a href="stock.php">

            <i class="bi bi-boxes"></i>

            <span>Stock</span>

        </a>


        <!-- CANCELLATIONS -->

        <a href="cancellations.php">

            <i class="bi bi-x-circle"></i>

            <span>Cancellations</span>

        </a>


        <!-- MESSAGES -->

        <a href="messages.php">

            <i class="bi bi-chat-dots"></i>

            <span>Messages</span>

        </a>


    </div>

</nav>



<!-- =========================================================
     MAIN CONTENT
========================================================= -->

<main class="staff-main">


    <!-- =====================================================
         PAGE TITLE
    ====================================================== -->

    <div class="staff-page-title">

        <div>

            <span class="staff-kicker">
                STAFF MANAGEMENT
            </span>

            <h1>
                Staff Dashboard
            </h1>

            <p>
                Welcome to the GlowCare staff management panel.
                Manage orders, customers, deliveries, staff and stock
                from one place.
            </p>

        </div>

    </div>



    <!-- =====================================================
         DASHBOARD CARDS
    ====================================================== -->

    <div class="dashboard-cards">


        <!-- ORDERS -->

        <a
            href="orders.php"
            class="dashboard-card"
        >

            <div class="dashboard-card-icon">

                <i class="bi bi-box-seam"></i>

            </div>

            <div class="dashboard-card-content">

                <h3>
                    Orders
                </h3>

                <p>
                    Manage customer orders and monitor their progress.
                </p>

            </div>

            <div class="dashboard-card-arrow">

                <i class="bi bi-arrow-right"></i>

            </div>

        </a>



        <!-- CUSTOMERS -->

        <a
            href="customers.php"
            class="dashboard-card"
        >

            <div class="dashboard-card-icon">

                <i class="bi bi-people"></i>

            </div>

            <div class="dashboard-card-content">

                <h3>
                    Customers
                </h3>

                <p>
                    View customer information and account details.
                </p>

            </div>

            <div class="dashboard-card-arrow">

                <i class="bi bi-arrow-right"></i>

            </div>

        </a>



        <!-- DELIVERY -->

        <a
            href="delivery.php"
            class="dashboard-card"
        >

            <div class="dashboard-card-icon">

                <i class="bi bi-truck"></i>

            </div>

            <div class="dashboard-card-content">

                <h3>
                    Delivery
                </h3>

                <p>
                    Manage delivery operations and assigned deliveries.
                </p>

            </div>

            <div class="dashboard-card-arrow">

                <i class="bi bi-arrow-right"></i>

            </div>

        </a>



        <!-- STAFF -->

        <a
            href="staff.php"
            class="dashboard-card"
        >

            <div class="dashboard-card-icon">

                <i class="bi bi-person-badge"></i>

            </div>

            <div class="dashboard-card-content">

                <h3>
                    Staff
                </h3>

                <p>
                    View authorized GlowCare staff members.
                </p>

            </div>

            <div class="dashboard-card-arrow">

                <i class="bi bi-arrow-right"></i>

            </div>

        </a>



        <!-- STOCK -->

        <a
            href="stock.php"
            class="dashboard-card"
        >

            <div class="dashboard-card-icon">

                <i class="bi bi-boxes"></i>

            </div>

            <div class="dashboard-card-content">

                <h3>
                    Stock Management
                </h3>

                <p>
                    Check and update product inventory.
                </p>

            </div>

            <div class="dashboard-card-arrow">

                <i class="bi bi-arrow-right"></i>

            </div>

        </a>


    </div>



    <!-- =====================================================
         QUICK ACTIONS
    ====================================================== -->

    <section class="dashboard-section">


        <div class="dashboard-section-header">

            <div>

                <span class="section-kicker">
                    QUICK ACCESS
                </span>

                <h2>
                    Quick Actions
                </h2>

                <p>
                    Quickly access the most frequently used staff functions.
                </p>

            </div>

            <div class="section-header-icon">

                <i class="bi bi-grid"></i>

            </div>

        </div>



        <div class="quick-actions">


            <!-- ORDERS -->

            <a
                href="orders.php"
                class="quick-action"
            >

                <div class="quick-action-icon">

                    <i class="bi bi-box-seam"></i>

                </div>

                <div class="quick-action-content">

                    <strong>
                        Manage Orders
                    </strong>

                    <span>
                        View and manage customer orders
                    </span>

                </div>

                <i class="bi bi-chevron-right quick-action-arrow"></i>

            </a>



            <!-- DELIVERY -->

            <a
                href="delivery.php"
                class="quick-action"
            >

                <div class="quick-action-icon">

                    <i class="bi bi-truck"></i>

                </div>

                <div class="quick-action-content">

                    <strong>
                        Delivery
                    </strong>

                    <span>
                        Manage delivery operations
                    </span>

                </div>

                <i class="bi bi-chevron-right quick-action-arrow"></i>

            </a>



            <!-- CUSTOMERS -->

            <a
                href="customers.php"
                class="quick-action"
            >

                <div class="quick-action-icon">

                    <i class="bi bi-people"></i>

                </div>

                <div class="quick-action-content">

                    <strong>
                        Customers
                    </strong>

                    <span>
                        View customer information
                    </span>

                </div>

                <i class="bi bi-chevron-right quick-action-arrow"></i>

            </a>



            <!-- STOCK -->

            <a
                href="stock.php"
                class="quick-action"
            >

                <div class="quick-action-icon">

                    <i class="bi bi-boxes"></i>

                </div>

                <div class="quick-action-content">

                    <strong>
                        Stock Management
                    </strong>

                    <span>
                        Check and update product inventory
                    </span>

                </div>

                <i class="bi bi-chevron-right quick-action-arrow"></i>

            </a>


        </div>

    </section>



    <!-- =====================================================
         STAFF ACCESS INFORMATION
    ====================================================== -->

    <section class="staff-access-card">


        <div class="staff-access-icon">

            <i class="bi bi-shield-check"></i>

        </div>


        <div class="staff-access-content">

            <span class="section-kicker">
                ACCOUNT ACCESS
            </span>

            <h2>
                Staff Access
            </h2>

            <p>
                You are logged in as an authorized GlowCare staff member.
                Use the Staff Portal to manage the operations assigned
                to your role.
            </p>

        </div>


        <div class="staff-access-badge">

            <i class="bi bi-check-circle-fill"></i>

            Authorized Staff

        </div>


    </section>


</main>



</body>

</html>