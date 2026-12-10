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


/* =========================================================
   DATABASE
========================================================= */

include "../php/db.php";


/* =========================================================
   CUSTOMER ID
========================================================= */

$customer_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$customer_id) {
    header("Location: customers.php");
    exit();
}


/* =========================================================
   GET CUSTOMER
========================================================= */

$sql = "
    SELECT
        id,
        name,
        email,
        phone,
        profile_image,
        created_at
    FROM users
    WHERE id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $customer_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$customer = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


/* =========================================================
   CUSTOMER NOT FOUND
========================================================= */

if (!$customer) {
    die("Customer not found.");
}


/* =========================================================
   GET CUSTOMER ORDERS
========================================================= */

$order_sql = "
    SELECT
        id,
        order_number,
        total,
        status,
        payment_status,
        created_at
    FROM orders
    WHERE user_id = ?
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
    $customer_id
);

mysqli_stmt_execute($order_stmt);

$orders = mysqli_stmt_get_result($order_stmt);


/* =========================================================
   CUSTOMER PROFILE IMAGE
========================================================= */

/*
    The customer upload system saves images here:

    ecommerce_store/uploads/

    The database stores ONLY the filename.

    Example:

    database:
    user_17_1755172345.jpg

    actual file:
    ecommerce_store/uploads/user_17_1755172345.jpg

    Since this file is inside:

    ecommerce_store/staff/

    the browser path is:

    ../uploads/user_17_1755172345.jpg
*/


$profile_image = trim(
    (string)($customer['profile_image'] ?? '')
);


/*
    Default image.
*/
$profile_path = "../images/default-user.png";


if ($profile_image !== '') {

    /*
        Only allow the filename.

        This matches the way upload_profile.php
        stores the filename in the database.
    */
    $profile_filename = basename(
        $profile_image
    );


    /*
        Actual file on the server.
    */
    $profile_file =
        __DIR__ .
        "/../uploads/" .
        $profile_filename;


    /*
        Check that the uploaded image actually exists.
    */
    if (
        file_exists($profile_file) &&
        is_file($profile_file)
    ) {

        /*
            Browser URL from staff/customer_details.php
        */
        $profile_path =
            "../uploads/" .
            rawurlencode($profile_filename);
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
        Customer Details | GlowCare Staff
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

            font-family: Arial, sans-serif;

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
            font-size: 25px;
        }


        .top-actions {

            display: flex;

            align-items: center;

            gap: 18px;
        }


        .back {

            color: #2e7d32;

            text-decoration: none;

            font-weight: 600;

            font-size: 14px;
        }


        .back:hover {
            text-decoration: underline;
        }


        .logout {

            color: #c62828;

            text-decoration: none;

            font-weight: 600;

            font-size: 14px;
        }


        .logout:hover {
            text-decoration: underline;
        }


        /* =================================================
           CONTAINER
        ================================================= */

        .container {

            max-width: 1100px;

            margin: 0 auto;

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
           CARDS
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


        .card h2 {

            margin:
                0 0 20px;

            color: #1b5e20;

            font-size: 20px;
        }


        /* =================================================
           CUSTOMER PROFILE
        ================================================= */

        .profile {

            display: flex;

            align-items: center;

            gap: 25px;

            margin-bottom: 25px;
        }


        .profile-image {

            width: 110px;

            height: 110px;

            border-radius: 50%;

            object-fit: cover;

            border:
                4px solid #e8f5e9;

            background: #e8f5e9;

            display: block;
        }


        .profile-info h2 {

            margin: 0 0 8px;

            color: #1b5e20;

            font-size: 25px;
        }


        .profile-info p {

            margin: 5px 0;

            color: #607d8b;
        }


        /* =================================================
           INFORMATION
        ================================================= */

        .info-grid {

            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 15px;
        }


        .info-box {

            background: #f8fbf8;

            border:
                1px solid #e1e8e2;

            border-radius: 10px;

            padding: 15px;
        }


        .info-box span {

            display: block;

            font-size: 12px;

            color: #90a4ae;

            margin-bottom: 6px;
        }


        .info-box strong {

            color: #37474f;

            font-size: 15px;

            word-break: break-word;
        }


        /* =================================================
           ORDERS TABLE
        ================================================= */

        .table-wrapper {

            overflow-x: auto;
        }


        table {

            width: 100%;

            border-collapse: collapse;

            min-width: 700px;
        }


        th {

            background: #f1f8f2;

            color: #1b5e20;

            text-align: left;

            padding: 14px;

            font-size: 13px;
        }


        td {

            padding: 14px;

            border-top:
                1px solid #edf1ee;

            font-size: 14px;
        }


        tr:hover td {

            background: #fafdfb;
        }


        .order-number {

            font-weight: 700;

            color: #1b5e20;
        }


        .status {

            display: inline-block;

            padding: 6px 10px;

            border-radius: 20px;

            background: #e8f5e9;

            color: #2e7d32;

            font-size: 12px;

            font-weight: 700;
        }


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


        .empty {

            text-align: center;

            padding: 35px;

            color: #78909c;
        }


        .empty i {

            display: block;

            font-size: 40px;

            margin-bottom: 10px;

            color: #90a4ae;
        }


        /* =================================================
           RESPONSIVE
        ================================================= */

        @media (max-width: 700px) {

            .topbar {

                padding: 15px;

                flex-direction: column;

                align-items: flex-start;

                gap: 12px;
            }


            .top-actions {

                width: 100%;

                justify-content: space-between;

                flex-wrap: wrap;
            }


            .container {

                padding: 25px 15px;
            }


            .profile {

                flex-direction: column;

                align-items: flex-start;
            }


            .info-grid {

                grid-template-columns: 1fr;
            }

        }

    </style>

</head>


<body>


<!-- =====================================================
     TOPBAR
===================================================== -->

<div class="topbar">

    <div class="brand">

        <i class="bi bi-leaf"></i>

        GlowCare Staff

    </div>


    <div class="top-actions">

        <a
            href="customers.php"
            class="back"
        >

            <i class="bi bi-arrow-left"></i>

            Customers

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
===================================================== -->

<div class="container">


    <div class="page-title">

        <h1>

            <i class="bi bi-person-vcard"></i>

            Customer Details

        </h1>

        <p>
            View customer information and order history.
        </p>

    </div>


    <!-- =================================================
         CUSTOMER INFORMATION
    ================================================== -->

    <div class="card">


        <div class="profile">


            <!-- CUSTOMER PROFILE IMAGE -->

            <img
                src="<?= htmlspecialchars(
                    $profile_path,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                alt="<?= htmlspecialchars(
                    $customer['name'] ?? 'Customer'
                ); ?>'s profile picture"
                class="profile-image"
                onerror="this.onerror=null; this.src='../images/default-user.png';"
            >


            <div class="profile-info">

                <h2>

                    <?= htmlspecialchars(
                        $customer['name'] ?? 'Unknown'
                    ); ?>

                </h2>


                <p>

                    <i class="bi bi-envelope"></i>

                    <?= htmlspecialchars(
                        $customer['email'] ?? '-'
                    ); ?>

                </p>


                <p>

                    <i class="bi bi-telephone"></i>

                    <?= htmlspecialchars(
                        $customer['phone'] ?? '-'
                    ); ?>

                </p>

            </div>

        </div>


        <h2>

            <i class="bi bi-info-circle"></i>

            Customer Information

        </h2>


        <div class="info-grid">


            <div class="info-box">

                <span>
                    Customer ID
                </span>

                <strong>
                    #<?= (int)$customer['id']; ?>
                </strong>

            </div>


            <div class="info-box">

                <span>
                    Full Name
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $customer['name'] ?? '-'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Email
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $customer['email'] ?? '-'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Phone
                </span>

                <strong>

                    <?= htmlspecialchars(
                        $customer['phone'] ?? '-'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Registered
                </span>

                <strong>

                    <?php

                    if (!empty($customer['created_at'])) {

                        echo date(
                            "F d, Y",
                            strtotime(
                                $customer['created_at']
                            )
                        );

                    } else {

                        echo "Not available";

                    }

                    ?>

                </strong>

            </div>


        </div>

    </div>


    <!-- =================================================
         CUSTOMER ORDERS
    ================================================== -->

    <div class="card">

        <h2>

            <i class="bi bi-box-seam"></i>

            Customer Orders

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

                                <?= htmlspecialchars(
                                    $order['order_number']
                                    ?: $order['id']
                                ); ?>

                            </td>


                            <td>

                                <?php

                                if (
                                    !empty(
                                        $order['created_at']
                                    )
                                ) {

                                    echo date(
                                        "M d, Y",
                                        strtotime(
                                            $order['created_at']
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
                                    (float)$order['total'],
                                    2
                                ); ?>

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $order['payment_status']
                                    ?? '-'
                                ); ?>

                            </td>


                            <td>

                                <span class="status">

                                    <?= htmlspecialchars(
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
                    This customer has not placed any orders yet.
                </p>

            </div>


        <?php endif; ?>


    </div>


</div>


</body>

</html>