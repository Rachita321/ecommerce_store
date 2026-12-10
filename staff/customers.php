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
   GET CUSTOMERS
========================================================= */

$sql = "
    SELECT
        id,
        name,
        email,
        phone,
        created_at
    FROM users
    ORDER BY id DESC
";

$result = mysqli_query($conn, $sql);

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
        Customers | GlowCare Staff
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

            border-bottom: 1px solid #e1e8e2;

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


        .back-dashboard {

            color: #2e7d32;

            text-decoration: none;

            font-weight: 600;

            font-size: 14px;
        }


        .back-dashboard:hover {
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

            max-width: 1250px;

            margin: 0 auto;

            padding: 35px 25px;
        }


        .page-header {

            margin-bottom: 25px;
        }


        .page-header h1 {

            margin: 0 0 8px;

            color: #1b5e20;

            font-size: 30px;
        }


        .page-header p {

            margin: 0;

            color: #78909c;

            font-size: 15px;
        }


        /* =================================================
           CUSTOMER CARD
        ================================================= */

        .customer-card {

            background: #ffffff;

            border: 1px solid #e1e8e2;

            border-radius: 14px;

            box-shadow:
                0 4px 15px
                rgba(0, 0, 0, 0.04);

            overflow: hidden;
        }


        .card-header {

            padding: 20px 24px;

            border-bottom: 1px solid #e1e8e2;

            display: flex;

            align-items: center;

            justify-content: space-between;
        }


        .card-header h2 {

            margin: 0;

            color: #1b5e20;

            font-size: 20px;
        }


        .customer-count {

            background: #e8f5e9;

            color: #2e7d32;

            padding: 7px 12px;

            border-radius: 20px;

            font-size: 13px;

            font-weight: 700;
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

            min-width: 750px;
        }


        th {

            background: #f1f8f2;

            color: #1b5e20;

            text-align: left;

            padding: 15px;

            font-size: 13px;

            white-space: nowrap;
        }


        td {

            padding: 15px;

            border-top: 1px solid #edf1ee;

            font-size: 14px;

            vertical-align: middle;
        }


        tr:hover td {

            background: #fafdfb;
        }


        .customer-id {

            color: #78909c;

            font-weight: 600;
        }


        .customer-name {

            font-weight: 700;

            color: #37474f;
        }


        .email {

            color: #607d8b;
        }


        .phone {

            color: #607d8b;
        }


        .date {

            color: #78909c;

            white-space: nowrap;
        }


        .view-btn {

            display: inline-flex;

            align-items: center;

            gap: 6px;

            padding: 8px 12px;

            border-radius: 7px;

            background: #e8f5e9;

            color: #2e7d32;

            text-decoration: none;

            font-size: 13px;

            font-weight: 700;
        }


        .view-btn:hover {

            background: #c8e6c9;
        }


        /* =================================================
           EMPTY
        ================================================= */

        .empty {

            text-align: center;

            padding: 55px 20px;

            color: #78909c;
        }


        .empty i {

            display: block;

            font-size: 45px;

            color: #a5b8aa;

            margin-bottom: 12px;
        }


        .empty strong {

            display: block;

            color: #607d8b;

            margin-bottom: 5px;

            font-size: 16px;
        }


        /* =================================================
           RESPONSIVE
        ================================================= */

        @media (max-width: 650px) {

            .topbar {

                padding: 15px;

                flex-direction: column;

                align-items: flex-start;

                gap: 12px;
            }


            .top-actions {

                width: 100%;

                justify-content: space-between;
            }


            .container {

                padding: 25px 15px;
            }


            .page-header h1 {

                font-size: 25px;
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
            href="dashboard.php"
            class="back-dashboard"
        >

            <i class="bi bi-arrow-left"></i>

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
     MAIN CONTENT
===================================================== -->

<div class="container">


    <div class="page-header">

        <h1>

            <i class="bi bi-people"></i>

            Customers

        </h1>

        <p>

            View registered GlowCare customers and their information.

        </p>

    </div>


    <div class="customer-card">


        <div class="card-header">

            <h2>
                Customer List
            </h2>


            <span class="customer-count">

                <?= $result ? mysqli_num_rows($result) : 0; ?>

                Customers

            </span>

        </div>


        <?php if ($result && mysqli_num_rows($result) > 0): ?>


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>
                                ID
                            </th>

                            <th>
                                Customer
                            </th>

                            <th>
                                Email
                            </th>

                            <th>
                                Phone
                            </th>

                            <th>
                                Registered
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php while ($customer = mysqli_fetch_assoc($result)): ?>

                        <tr>

                            <td class="customer-id">

                                #<?= (int) $customer['id']; ?>

                            </td>


                            <td>

                                <span class="customer-name">

                                    <?= htmlspecialchars(
                                        $customer['name'] ?? 'Unknown'
                                    ); ?>

                                </span>

                            </td>


                            <td class="email">

                                <?= htmlspecialchars(
                                    $customer['email'] ?? '-'
                                ); ?>

                            </td>


                            <td class="phone">

                                <?= htmlspecialchars(
                                    $customer['phone'] ?? '-'
                                ); ?>

                            </td>


                            <td class="date">

                                <?php

                                if (!empty($customer['created_at'])) {

                                    echo date(
                                        "M d, Y",
                                        strtotime(
                                            $customer['created_at']
                                        )
                                    );

                                } else {

                                    echo "Not available";

                                }

                                ?>

                            </td>


                            <td>

                                <a
                                    href="customer_details.php?id=<?= (int) $customer['id']; ?>"
                                    class="view-btn"
                                >

                                    <i class="bi bi-eye"></i>

                                    View

                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>

            </div>


        <?php else: ?>


            <div class="empty">

                <i class="bi bi-people"></i>

                <strong>
                    No customers found
                </strong>

                There are currently no registered customers.

            </div>


        <?php endif; ?>


    </div>


</div>


</body>

</html>
