<?php

session_start();

/* =========================================================
   GLOWCARE STAFF - DELIVERY PARTNER DETAILS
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
   GET PARTNER ID
========================================================= */

$partner_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$partner_id) {
    header("Location: delivery.php");
    exit();
}


/* =========================================================
   GET DELIVERY PARTNER
========================================================= */

$sql = "
    SELECT
        id,
        name,
        email,
        phone,
        profile_image,
        status,
        created_at
    FROM staff
    WHERE id = ?
      AND role = 'delivery_partner'
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $partner_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$partner = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================================
   PARTNER NOT FOUND
========================================================= */

if (!$partner) {
    die("Delivery partner not found.");
}


/* =========================================================
   PROFILE IMAGE
========================================================= */

$profile_image = basename(
    trim(
        (string)($partner['profile_image'] ?? '')
    )
);

$profile_path = "../images/default-user.png";

if ($profile_image !== '') {

    $server_path =
        __DIR__ .
        "/../uploads/" .
        $profile_image;

    if (
        file_exists($server_path) &&
        is_file($server_path)
    ) {

        $profile_path =
            "../uploads/" .
            rawurlencode($profile_image);
    }
}


/* =========================================================
   STATUS
========================================================= */

$status = strtolower(
    trim(
        (string)(
            $partner['status']
            ?? 'active'
        )
    )
);

$is_active = $status === 'active';


/* =========================================================
   GET ASSIGNED ORDERS
========================================================= */

$order_sql = "
    SELECT
        id,
        order_number,
        fullname,
        phone,
        address,
        city,
        province,
        total,
        status,
        payment_status,
        tracking_number,
        created_at
    FROM orders
    WHERE delivery_partner_id = ?
    ORDER BY id DESC
";

$order_stmt = mysqli_prepare(
    $conn,
    $order_sql
);

if (!$order_stmt) {
    die("Order database error.");
}

mysqli_stmt_bind_param(
    $order_stmt,
    "i",
    $partner_id
);

mysqli_stmt_execute($order_stmt);

$orders = mysqli_stmt_get_result(
    $order_stmt
);


/* =========================================================
   COUNT ACTIVE DELIVERIES
========================================================= */

$count_sql = "
    SELECT COUNT(*) AS total
    FROM orders
    WHERE delivery_partner_id = ?
      AND LOWER(status)
          NOT IN ('delivered', 'cancelled')
";

$count_stmt = mysqli_prepare(
    $conn,
    $count_sql
);

$active_deliveries = 0;

if ($count_stmt) {

    mysqli_stmt_bind_param(
        $count_stmt,
        "i",
        $partner_id
    );

    mysqli_stmt_execute(
        $count_stmt
    );

    $count_result =
        mysqli_stmt_get_result(
            $count_stmt
        );

    $count_row =
        mysqli_fetch_assoc(
            $count_result
        );

    $active_deliveries =
        (int)(
            $count_row['total'] ?? 0
        );

    mysqli_stmt_close($count_stmt);
}


/* =========================================================
   TOTAL ORDERS
========================================================= */

$total_orders = 0;

if ($orders) {
    $total_orders =
        mysqli_num_rows($orders);
}


/* =========================================================
   DELIVERED ORDERS
========================================================= */

$delivered_sql = "
    SELECT COUNT(*) AS total
    FROM orders
    WHERE delivery_partner_id = ?
      AND LOWER(status) = 'delivered'
";

$delivered_stmt = mysqli_prepare(
    $conn,
    $delivered_sql
);

$delivered_orders = 0;

if ($delivered_stmt) {

    mysqli_stmt_bind_param(
        $delivered_stmt,
        "i",
        $partner_id
    );

    mysqli_stmt_execute(
        $delivered_stmt
    );

    $delivered_result =
        mysqli_stmt_get_result(
            $delivered_stmt
        );

    $delivered_row =
        mysqli_fetch_assoc(
            $delivered_result
        );

    $delivered_orders =
        (int)(
            $delivered_row['total'] ?? 0
        );

    mysqli_stmt_close(
        $delivered_stmt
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
        Delivery Partner | GlowCare Staff
    </title>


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


        .logout {
            color: #c62828;
        }


        .top-actions a:hover {
            text-decoration: underline;
        }


        /* =================================================
           CONTAINER
        ================================================= */

        .container {

            max-width: 1150px;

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
           PROFILE CARD
        ================================================= */

        .profile-card {

            background: #ffffff;

            border:
                1px solid #e1e8e2;

            border-radius: 16px;

            padding: 28px;

            margin-bottom: 25px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.04);

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 25px;
        }


        .profile-left {

            display: flex;

            align-items: center;

            gap: 22px;
        }


        .profile-image {

            width: 110px;

            height: 110px;

            border-radius: 50%;

            object-fit: cover;

            border:
                4px solid #e8f5e9;

            background: #e8f5e9;
        }


        .profile-info h2 {

            margin: 0 0 7px;

            color: #1b5e20;

            font-size: 26px;
        }


        .profile-info p {

            margin: 6px 0;

            color: #607d8b;

            font-size: 14px;
        }


        .profile-info i {

            width: 20px;

            color: #2e7d32;
        }


        /* =================================================
           STATUS
        ================================================= */

        .partner-status {

            display: inline-flex;

            align-items: center;

            gap: 7px;

            padding: 8px 14px;

            border-radius: 25px;

            font-size: 13px;

            font-weight: 700;
        }


        .partner-status.active {

            background: #e8f5e9;

            color: #2e7d32;
        }


        .partner-status.inactive {

            background: #ffebee;

            color: #c62828;
        }


        .status-dot {

            width: 8px;

            height: 8px;

            border-radius: 50%;

            background: currentColor;
        }


        /* =================================================
           STATS
        ================================================= */

        .stats {

            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 18px;

            margin-bottom: 25px;
        }


        .stat {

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

            font-size: 22px;
        }


        .stat span {

            display: block;

            color: #90a4ae;

            font-size: 12px;

            margin-bottom: 5px;
        }


        .stat strong {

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

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.04);
        }


        .card h2 {

            margin: 0 0 20px;

            color: #1b5e20;

            font-size: 20px;
        }


        /* =================================================
           TABLE
        ================================================= */

        .table-wrapper {

            overflow-x: auto;
        }


        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 900px;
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


        .order-number {

            color: #1b5e20;

            font-weight: 700;
        }


        /* =================================================
           ORDER STATUS
        ================================================= */

        .order-status {

            display: inline-block;

            padding: 6px 10px;

            border-radius: 20px;

            background: #e8f5e9;

            color: #2e7d32;

            font-size: 12px;

            font-weight: 700;
        }


        /* =================================================
           VIEW BUTTON
        ================================================= */

        .view-order {

            display: inline-flex;

            align-items: center;

            gap: 5px;

            padding: 7px 11px;

            background: #e8f5e9;

            color: #2e7d32;

            text-decoration: none;

            border-radius: 7px;

            font-size: 12px;

            font-weight: 700;
        }


        .view-order:hover {

            background: #c8e6c9;
        }


        /* =================================================
           EMPTY
        ================================================= */

        .empty {

            text-align: center;

            padding: 45px 20px;

            color: #78909c;
        }


        .empty i {

            display: block;

            font-size: 45px;

            color: #90a4ae;

            margin-bottom: 12px;
        }


        /* =================================================
           RESPONSIVE
        ================================================= */

        @media (max-width: 800px) {

            .profile-card {

                align-items: flex-start;

                flex-direction: column;
            }


            .stats {

                grid-template-columns: 1fr;
            }

        }


        @media (max-width: 600px) {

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


            .profile-left {

                flex-direction: column;

                align-items: flex-start;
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
            href="delivery.php"
            class="back"
        >

            <i class="bi bi-arrow-left"></i>

            Delivery

        </a>


        <a
            href="dashboard.php"
            class="back"
        >

            <i class="bi bi-grid"></i>

            Dashboard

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

            <i class="bi bi-person-badge"></i>

            Delivery Partner Details

        </h1>

        <p>
            View delivery partner information and assigned orders.
        </p>

    </div>


    <!-- =================================================
         PROFILE
    ================================================== -->

    <div class="profile-card">


        <div class="profile-left">


            <img
                src="<?= e($profile_path); ?>"
                alt="<?= e(
                    $partner['name']
                    ?? 'Delivery Partner'
                ); ?>"
                class="profile-image"
                onerror="
                    this.onerror=null;
                    this.src='../images/default-user.png';
                "
            >


            <div class="profile-info">

                <h2>

                    <?= e(
                        $partner['name']
                        ?? 'Unknown'
                    ); ?>

                </h2>


                <p>

                    <i class="bi bi-envelope"></i>

                    <?= e(
                        $partner['email']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <i class="bi bi-telephone"></i>

                    <?= e(
                        $partner['phone']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <i class="bi bi-calendar3"></i>

                    Joined

                    <?php

                    if (
                        !empty(
                            $partner['created_at']
                        )
                    ) {

                        echo e(
                            date(
                                "F d, Y",
                                strtotime(
                                    $partner['created_at']
                                )
                            )
                        );

                    } else {

                        echo "Not available";

                    }

                    ?>

                </p>

            </div>

        </div>


        <div>

            <span
                class="partner-status
                <?= $is_active
                    ? 'active'
                    : 'inactive'
                ?>"
            >

                <span class="status-dot"></span>

                <?= $is_active
                    ? 'Active'
                    : 'Inactive'
                ?>

            </span>

        </div>

    </div>


    <!-- =================================================
         STATISTICS
    ================================================== -->

    <div class="stats">


        <div class="stat">

            <div class="stat-icon">

                <i class="bi bi-box-seam"></i>

            </div>

            <div>

                <span>
                    Total Assigned Orders
                </span>

                <strong>
                    <?= $total_orders; ?>
                </strong>

            </div>

        </div>


        <div class="stat">

            <div class="stat-icon">

                <i class="bi bi-truck"></i>

            </div>

            <div>

                <span>
                    Active Deliveries
                </span>

                <strong>
                    <?= $active_deliveries; ?>
                </strong>

            </div>

        </div>


        <div class="stat">

            <div class="stat-icon">

                <i class="bi bi-check-circle"></i>

            </div>

            <div>

                <span>
                    Delivered Orders
                </span>

                <strong>
                    <?= $delivered_orders; ?>
                </strong>

            </div>

        </div>

    </div>


    <!-- =================================================
         ORDERS
    ================================================== -->

    <div class="card">


        <h2>

            <i class="bi bi-box-seam"></i>

            Assigned Orders

        </h2>


        <?php if (
            $orders &&
            mysqli_num_rows($orders) > 0
        ): ?>


            <div class="table-wrapper">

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
                                Date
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
                        $order =
                        mysqli_fetch_assoc($orders)
                    ): ?>


                        <tr>


                            <td class="order-number">

                                #

                                <?= e(
                                    $order['order_number']
                                    ?: $order['id']
                                ); ?>

                            </td>


                            <td>

                                <?= e(
                                    $order['fullname']
                                    ?? '-'
                                ); ?>

                            </td>


                            <td>

                                <?php

                                if (
                                    !empty(
                                        $order['created_at']
                                    )
                                ) {

                                    echo e(
                                        date(
                                            "M d, Y",
                                            strtotime(
                                                $order['created_at']
                                            )
                                        )
                                    );

                                } else {

                                    echo "-";

                                }

                                ?>

                            </td>


                            <td>

                                Rs.

                                <?= number_format(
                                    (float)(
                                        $order['total']
                                        ?? 0
                                    ),
                                    2
                                ); ?>

                            </td>


                            <td>

                                <?= e(
                                    $order['payment_status']
                                    ?? '-'
                                ); ?>

                            </td>


                            <td>

                                <span class="order-status">

                                    <?= e(
                                        $order['status']
                                        ?? 'Pending'
                                    ); ?>

                                </span>

                            </td>


                            <td>

                                <a
                                    href="order_details.php?id=<?= (int)$order['id']; ?>"
                                    class="view-order"
                                >

                                    <i class="bi bi-eye"></i>

                                    View Order

                                </a>

                            </td>


                        </tr>


                    <?php endwhile; ?>


                    </tbody>

                </table>

            </div>


        <?php else: ?>


            <div class="empty">

                <i class="bi bi-box-seam"></i>

                <p>
                    No orders are currently assigned
                    to this delivery partner.
                </p>

            </div>


        <?php endif; ?>


    </div>


</div>


</body>

</html>