<?php

session_start();

/* =========================================================
   GLOWCARE STAFF - DELIVERY MANAGEMENT
========================================================= */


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


/* =========================================================
   DATABASE
========================================================= */

require_once "../php/db.php";


/* =========================================================
   HELPER
========================================================= */

function e($value)
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   GET DELIVERY PARTNERS
========================================================= */

$sql = "
    SELECT
        s.id,
        s.name,
        s.email,
        s.phone,
        s.profile_image,
        s.status,

        COUNT(o.id) AS assigned_orders

    FROM staff s

    LEFT JOIN orders o
        ON o.delivery_partner_id = s.id
        AND LOWER(o.status) NOT IN ('delivered', 'cancelled')

    WHERE s.role = 'delivery_partner'

    GROUP BY
        s.id,
        s.name,
        s.email,
        s.phone,
        s.profile_image,
        s.status

    ORDER BY s.id DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die(
        "Database error: " .
        mysqli_error($conn)
    );
}


/* =========================================================
   TOTAL PARTNERS
========================================================= */

$total_partners = mysqli_num_rows($result);


/* =========================================================
   ACTIVE PARTNERS
========================================================= */

$active_partners = 0;

$active_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM staff
     WHERE role = 'delivery_partner'
     AND LOWER(status) = 'active'"
);

if ($active_result) {

    $active_row = mysqli_fetch_assoc($active_result);

    $active_partners = (int)($active_row['total'] ?? 0);
}


/* =========================================================
   TOTAL ASSIGNED DELIVERIES
========================================================= */

$total_deliveries = 0;

$delivery_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE delivery_partner_id IS NOT NULL
     AND LOWER(status) NOT IN ('delivered', 'cancelled')"
);

if ($delivery_result) {

    $delivery_row = mysqli_fetch_assoc($delivery_result);

    $total_deliveries = (int)($delivery_row['total'] ?? 0);
}


/* =========================================================
   UNASSIGNED ORDERS
========================================================= */

$unassigned_orders = 0;
$unassigned_result_list = false;

$unassigned_result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE delivery_partner_id IS NULL
     AND LOWER(status) NOT IN ('delivered', 'cancelled')"
);

if ($unassigned_result) {
    $unassigned_row = mysqli_fetch_assoc($unassigned_result);
    $unassigned_orders = (int)($unassigned_row['total'] ?? 0);
}

// Fetch the actual list of unassigned orders
if ($unassigned_orders > 0) {
    $unassigned_list_query = mysqli_query(
        $conn,
        "SELECT id, order_number, fullname, phone, total, city, created_at 
         FROM orders 
         WHERE delivery_partner_id IS NULL 
         AND LOWER(status) NOT IN ('delivered', 'cancelled')
         ORDER BY created_at ASC"
    );
    if ($unassigned_list_query) {
        $unassigned_result_list = $unassigned_list_query;
    }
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
        Delivery Management | GlowCare Staff
    </title>


    <!-- Bootstrap Icons -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <style>

        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background: #f5f8f5;

            color: #37474f;
        }


        /* =================================================
           TOPBAR
        ================================================= */

        .topbar {

            min-height: 72px;

            background: #ffffff;

            border-bottom:
                1px solid #e1e8e2;

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 0 30px;

            gap: 20px;
        }


        .brand {

            display: flex;

            align-items: center;

            gap: 10px;

            color: #1b5e20;

            font-size: 22px;

            font-weight: 700;
        }


        .brand i {

            font-size: 26px;
        }


        .top-actions {

            display: flex;

            align-items: center;

            gap: 20px;
        }


        .top-actions a {

            text-decoration: none;

            font-size: 14px;

            font-weight: 600;
        }


        .back {

            color: #2e7d32;
        }


        .back:hover {

            text-decoration: underline;
        }


        .logout {

            color: #c62828;
        }


        .logout:hover {

            text-decoration: underline;
        }


        /* =================================================
           MAIN
        ================================================= */

        .container {

            max-width: 1200px;

            margin: auto;

            padding: 35px 25px;
        }


        .page-title {

            margin-bottom: 25px;
        }


        .page-title h1 {

            margin: 0 0 8px;

            color: #1b5e20;

            font-size: 30px;
        }


        .page-title p {

            margin: 0;

            color: #78909c;

            font-size: 15px;
        }


        /* =================================================
           STAT CARDS
        ================================================= */

        .stats {

            display: grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap: 18px;

            margin-bottom: 25px;
        }


        .stat-card {

            background: #ffffff;

            border:
                1px solid #e1e8e2;

            border-radius: 14px;

            padding: 20px;

            display: flex;

            align-items: center;

            gap: 15px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.04);
        }


        .stat-icon {

            width: 50px;

            height: 50px;

            border-radius: 12px;

            background: #e8f5e9;

            color: #2e7d32;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 23px;

            flex-shrink: 0;
        }


        .stat-info span {

            display: block;

            color: #90a4ae;

            font-size: 12px;

            margin-bottom: 5px;
        }


        .stat-info strong {

            display: block;

            color: #1b5e20;

            font-size: 24px;
        }


        /* =================================================
           CARD
        ================================================= */

        .card {

            background: #ffffff;

            border:
                1px solid #e1e8e2;

            border-radius: 14px;

            padding: 25px;

            margin-bottom: 25px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.04);
        }


        .card-heading {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

            margin-bottom: 20px;
        }


        .card-heading h2 {

            margin: 0;

            color: #1b5e20;

            font-size: 20px;
        }


        .card-heading p {

            margin: 5px 0 0;

            color: #90a4ae;

            font-size: 13px;
        }


        /* =================================================
           PARTNER TABLE
        ================================================= */

        .table-wrapper {

            overflow-x: auto;
        }


        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 850px;
        }


        th {

            background: #f1f8f2;

            color: #1b5e20;

            text-align: left;

            padding: 14px;

            font-size: 13px;

            white-space: nowrap;
        }


        td {

            padding: 14px;

            border-top:
                1px solid #edf1ee;

            font-size: 14px;

            vertical-align: middle;
        }


        tr:hover td {

            background: #fafdfb;
        }


        /* =================================================
           PARTNER
        ================================================= */

        .partner {

            display: flex;

            align-items: center;

            gap: 12px;
        }


        .partner-image {

            width: 48px;

            height: 48px;

            border-radius: 50%;

            object-fit: cover;

            border:
                3px solid #e8f5e9;

            background: #e8f5e9;
        }


        .partner-name {

            font-weight: 700;

            color: #1b5e20;

            margin-bottom: 3px;
        }


        .partner-email {

            color: #90a4ae;

            font-size: 12px;
        }


        /* =================================================
           STATUS
        ================================================= */

        .status {

            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding: 6px 10px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 700;
        }


        .status.active {

            background: #e8f5e9;

            color: #2e7d32;
        }


        .status.inactive {

            background: #ffebee;

            color: #c62828;
        }


        .status-dot {

            width: 7px;

            height: 7px;

            border-radius: 50%;

            background: currentColor;
        }


        /* =================================================
           ORDERS
        ================================================= */

        .order-count {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            min-width: 34px;

            height: 30px;

            padding: 0 8px;

            border-radius: 8px;

            background: #e8f5e9;

            color: #2e7d32;

            font-weight: 700;
        }


        /* =================================================
           ACTIONS
        ================================================= */

        .actions {

            display: flex;

            gap: 7px;

            flex-wrap: wrap;
        }


        .btn {

            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding: 7px 11px;

            border-radius: 7px;

            text-decoration: none;

            border: none;

            font-size: 12px;

            font-weight: 700;

            cursor: pointer;
        }


        .btn-view {

            background: #e8f5e9;

            color: #2e7d32;
        }


        .btn-view:hover {

            background: #c8e6c9;
        }


        .btn-orders {

            background: #e3f2fd;

            color: #1565c0;
        }


        .btn-orders:hover {

            background: #bbdefb;
        }


        /* =================================================
           EMPTY
        ================================================= */

        .empty {

            text-align: center;

            padding: 50px 20px;

            color: #78909c;
        }


        .empty i {

            display: block;

            font-size: 45px;

            margin-bottom: 12px;

            color: #90a4ae;
        }


        /* =================================================
           RESPONSIVE
        ================================================= */

        @media (max-width: 950px) {

            .stats {

                grid-template-columns:
                    repeat(2, 1fr);
            }
        }


        @media (max-width: 700px) {

            .topbar {

                padding: 15px;

                flex-direction: column;

                align-items: flex-start;
            }


            .top-actions {

                width: 100%;

                justify-content: space-between;

                flex-wrap: wrap;
            }


            .container {

                padding: 25px 15px;
            }


            .stats {

                grid-template-columns: 1fr;
            }


            .page-title h1 {

                font-size: 25px;
            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     TOPBAR
====================================================== -->

<div class="topbar">


    <div class="brand">

        <i class="bi bi-truck"></i>

        GlowCare Staff

    </div>


    <div class="top-actions">

        <a
            href="dashboard.php"
            class="back"
        >

            <i class="bi bi-grid"></i>

            Dashboard

        </a>


        <a
            href="customers.php"
            class="back"
        >

            <i class="bi bi-people"></i>

            Customers

        </a>


        <a
            href="logout.php"
            class="logout"
        >

            <i class="bi bi-box-arrow-right"></i>

            Logout

        </a>

    </div>

</div>


<!-- =====================================================
     MAIN
====================================================== -->

<div class="container">


    <div class="page-title">

        <h1>

            <i class="bi bi-truck"></i>

            Delivery Management

        </h1>

        <p>
            Manage delivery partners and assigned deliveries.
        </p>

    </div>


    <!-- =================================================
         STATISTICS
    ================================================== -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-person-badge"></i>

            </div>

            <div class="stat-info">

                <span>
                    Delivery Partners
                </span>

                <strong>
                    <?= $total_partners; ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-person-check"></i>

            </div>

            <div class="stat-info">

                <span>
                    Active Partners
                </span>

                <strong>
                    <?= $active_partners; ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-box-seam"></i>

            </div>

            <div class="stat-info">

                <span>
                    Active Deliveries
                </span>

                <strong>
                    <?= $total_deliveries; ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">

                <i class="bi bi-exclamation-circle"></i>

            </div>

            <div class="stat-info">

                <span>
                    Unassigned Orders
                </span>

                <strong>
                    <?= $unassigned_orders; ?>
                </strong>

            </div>

        </div>

    </div>


    <!-- =================================================
         DELIVERY PARTNERS
    ================================================== -->

    <div class="card">


        <div class="card-heading">

            <div>

                <h2>

                    <i class="bi bi-people"></i>

                    Delivery Partners

                </h2>

                <p>
                    All registered GlowCare delivery partners.
                </p>

            </div>

        </div>


        <?php if (
            $result &&
            mysqli_num_rows($result) > 0
        ): ?>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Delivery Partner
                            </th>

                            <th>
                                Phone
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Assigned Orders
                            </th>

                            <th>
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php while (
                        $partner =
                        mysqli_fetch_assoc($result)
                    ): ?>


                        <?php

                        $partner_image =
                            basename(
                                trim(
                                    (string)(
                                        $partner['profile_image']
                                        ?? ''
                                    )
                                )
                            );


                        $image_path =
                            "../images/default-user.png";


                        if (
                            $partner_image !== '' &&
                            file_exists(
                                __DIR__ .
                                "/../uploads/staff/" .
                                $partner_image
                            )
                        ) {

                            $image_path =
                                "../uploads/staff/" .
                                rawurlencode(
                                    $partner_image
                                );
                        }


                        $partner_status =
                            strtolower(
                                trim(
                                    (string)(
                                        $partner['status']
                                        ?? 'active'
                                    )
                                )
                            );


                        $is_active =
                            $partner_status === 'active';

                        ?>


                        <tr>


                            <!-- PARTNER -->

                            <td>

                                <div class="partner">


                                    <img
                                        src="<?= e($image_path); ?>"
                                        class="partner-image"
                                        alt="<?= e($partner['name']); ?>"
                                        onerror="
                                            this.onerror=null;
                                            this.src='../images/default-user.png';
                                        "
                                    >


                                    <div>

                                        <div class="partner-name">

                                            <?= e($partner['name'] ?? 'Unknown'); ?>

                                        </div>


                                        <div class="partner-email">

                                            <?= e($partner['email'] ?? '-'); ?>

                                        </div>

                                    </div>

                                </div>

                            </td>


                            <!-- PHONE -->

                            <td>

                                <?= e($partner['phone'] ?? '-'); ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <span
                                    class="status
                                    <?= $is_active
                                        ? 'active'
                                        : 'inactive'
                                    ?>"
                                >

                                    <span
                                        class="status-dot"
                                    ></span>

                                    <?= $is_active
                                        ? 'Active'
                                        : 'Inactive'
                                    ?>

                                </span>

                            </td>


                            <!-- ORDERS -->

                            <td>

                                <span class="order-count">

                                    <?= (int)(
                                        $partner[
                                            'assigned_orders'
                                        ] ?? 0
                                    ); ?>

                                </span>

                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <div class="actions">


                                    <a
                                        href="delivery_partner.php?id=<?= (int)$partner['id']; ?>"
                                        class="btn btn-view"
                                    >

                                        <i class="bi bi-eye"></i>

                                        View

                                    </a>


                                    <a
                                        href="assigned_deliveries.php?partner=<?= (int)$partner['id']; ?>"
                                        class="btn btn-orders"
                                    >

                                        <i class="bi bi-box-seam"></i>

                                        Deliveries

                                    </a>


                                </div>

                            </td>


                        </tr>


                    <?php endwhile; ?>


                    </tbody>

                </table>

            </div>


        <?php else: ?>


            <div class="empty">

                <i class="bi bi-truck"></i>

                <p>
                    No delivery partners have been registered yet.
                </p>

            </div>


        <?php endif; ?>


    </div>


        <!-- =================================================
         UNASSIGNED ORDERS
    ================================================== -->

    <?php if ($unassigned_orders > 0): ?>

        <div class="card">

            <div class="card-heading">

                <div>

                    <h2>

                        <i class="bi bi-exclamation-triangle"></i>

                        Orders Awaiting Assignment

                    </h2>

                    <p>
                        These orders currently do not have a
                        delivery partner assigned.
                    </p>

                </div>


                <a
                    href="assign_delivery.php"
                    class="btn btn-orders"
                >

                    <i class="bi bi-person-plus"></i>

                    Assign Delivery

                </a>

            </div>

            <!-- NEW: Added Table Here -->
            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Location</th>
                            <th>Total</th>
                            <th>Date</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($unassigned_result_list && mysqli_num_rows($unassigned_result_list) > 0): ?>

                            <?php while ($order = mysqli_fetch_assoc($unassigned_result_list)): ?>

                                <tr>

                                    <td>

                                        <strong>#<?= e($order['order_number'] ?: $order['id']); ?></strong>

                                    </td>

                                    <td>

                                        <div><?= e($order['fullname']); ?></div>

                                        <small style="color:#90a4ae;"><i class="bi bi-telephone"></i> <?= e($order['phone']); ?></small>

                                    </td>

                                    <td>

                                        <?= e($order['city'] ?: 'N/A'); ?>

                                    </td>

                                    <td>

                                        Rs. <?= number_format((float)$order['total'], 2); ?>

                                    </td>

                                    <td>

                                        <?= date('M d, Y', strtotime($order['created_at'])); ?>

                                    </td>

                                    <td>

                                        <a href="assign_delivery.php?order_id=<?= (int)$order['id']; ?>" class="btn btn-orders">

                                            <i class="bi bi-person-plus"></i> Assign

                                        </a>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    <?php endif; ?>


</div>


</body>

</html>