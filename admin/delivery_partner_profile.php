<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =====================================
   CHECK PARTNER ID
===================================== */

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {

    header("Location: delivery_partners.php");
    exit();
}

$id = (int)$_GET['id'];

if ($id <= 0) {

    header("Location: delivery_partners.php");
    exit();
}


/* =====================================
   GET DELIVERY PARTNER
===================================== */

$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM delivery_partners
     WHERE id = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {

    header("Location: delivery_partners.php");
    exit();
}

$p = mysqli_fetch_assoc($result);


/* =====================================
   ORDER STATISTICS
===================================== */

$total_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE delivery_partner = ?"
);

mysqli_stmt_bind_param(
    $total_stmt,
    "i",
    $id
);

mysqli_stmt_execute($total_stmt);

$total = mysqli_fetch_assoc(
    mysqli_stmt_get_result($total_stmt)
);


$completed_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE delivery_partner = ?
     AND tracking_status = 'Delivered'"
);

mysqli_stmt_bind_param(
    $completed_stmt,
    "i",
    $id
);

mysqli_stmt_execute($completed_stmt);

$completed = mysqli_fetch_assoc(
    mysqli_stmt_get_result($completed_stmt)
);


$active_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE delivery_partner = ?
     AND tracking_status NOT IN ('Delivered', 'Cancelled')"
);

mysqli_stmt_bind_param(
    $active_stmt,
    "i",
    $id
);

mysqli_stmt_execute($active_stmt);

$active = mysqli_fetch_assoc(
    mysqli_stmt_get_result($active_stmt)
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

<title>Delivery Partner Profile</title>

<link
    rel="stylesheet"
    href="css/admin.css"
>

<link
    rel="stylesheet"
    href="css/delivery_partner_profile.css"
>

</head>

<body>


<?php

$page = "delivery";

include "includes/sidebar.php";

?>


<div class="main-content">


    <!-- =================================
         ORDER STATISTICS
    ================================== -->

    <div class="stats">

        <div class="stat-card">

            <h2>
                <?= $total['total']; ?>
            </h2>

            <p>
                Total Orders
            </p>

        </div>


        <div class="stat-card">

            <h2>
                <?= $active['total']; ?>
            </h2>

            <p>
                Active Orders
            </p>

        </div>


        <div class="stat-card">

            <h2>
                <?= $completed['total']; ?>
            </h2>

            <p>
                Completed
            </p>

        </div>

    </div>


    <!-- =================================
         PARTNER PROFILE
    ================================== -->

    <div class="container">

        <h1>
            🚚 Delivery Partner Profile
        </h1>


        <div class="profile-card">


            <!-- PROFILE IMAGE -->

            <div class="left">

                <?php if (!empty($p['photo'])) { ?>

                    <img
                        src="../uploads/delivery_partners/<?= htmlspecialchars($p['photo']); ?>"
                        class="profile-photo"
                        alt="Delivery Partner">

                <?php } else { ?>

                    <img
                        src="../uploads/delivery_partners/default.png"
                        class="profile-photo"
                        alt="Default Profile">

                <?php } ?>

            </div>


            <!-- PARTNER INFORMATION -->

            <div class="right">

                <h2>
                    <?= htmlspecialchars($p['name']); ?>
                </h2>


                <p>
                    <strong>Phone:</strong>
                    <?= htmlspecialchars($p['phone']); ?>
                </p>


                <p>
                    <strong>Email:</strong>
                    <?= htmlspecialchars($p['email'] ?? ''); ?>
                </p>


                <p>
                    <strong>Vehicle:</strong>
                    <?= htmlspecialchars($p['vehicle']); ?>
                </p>


                <p>
                    <strong>Vehicle No:</strong>
                    <?= htmlspecialchars($p['vehicle_no']); ?>
                </p>


                <p>
                    <strong>Status:</strong>

                    <?php if ($p['status'] === "Available") { ?>

                        <span class="available">
                            🟢 Available
                        </span>

                    <?php } elseif ($p['status'] === "Delivering") { ?>

                        <span class="delivering">
                            🚚 Delivering
                        </span>

                    <?php } elseif ($p['status'] === "On Leave") { ?>

                        <span class="inactive">
                            🟡 On Leave
                        </span>

                    <?php } else { ?>

                        <span class="inactive">
                            ⚫ Inactive
                        </span>

                    <?php } ?>

                </p>


                <p>
                    <strong>Joined:</strong>
                    <?= htmlspecialchars($p['created_at']); ?>
                </p>


                <a
                    href="edit_delivery_partner.php?id=<?= $p['id']; ?>"
                    class="edit-btn"
                >
                    Edit Partner
                </a>

            </div>

        </div>


        <!-- =================================
             ASSIGNED ORDERS
        ================================== -->

        <h2>
            Assigned Orders
        </h2>


        <table>

            <tr>

                <th>Order ID</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Status</th>
                <th>Tracking</th>
                <th>Action</th>

            </tr>


            <?php

            $orders_stmt = mysqli_prepare(
                $conn,
                "SELECT
                    o.id,
                    u.name,
                    o.total,
                    o.status,
                    o.tracking_status
                 FROM orders o
                 JOIN users u
                    ON o.user_id = u.id
                 WHERE o.delivery_partner = ?
                 ORDER BY o.id DESC"
            );

            mysqli_stmt_bind_param(
                $orders_stmt,
                "i",
                $id
            );

            mysqli_stmt_execute($orders_stmt);

            $orders = mysqli_stmt_get_result($orders_stmt);


            if (mysqli_num_rows($orders) > 0) {

                while ($o = mysqli_fetch_assoc($orders)) {

            ?>

            <tr>

                <td>
                    <?= htmlspecialchars($o['id']); ?>
                </td>


                <td>
                    <?= htmlspecialchars($o['name']); ?>
                </td>


                <td>
                    Rs <?= number_format($o['total'], 2); ?>
                </td>


                <td>
                    <?= htmlspecialchars($o['status']); ?>
                </td>


                <td>
                    <?= htmlspecialchars($o['tracking_status']); ?>
                </td>


                <td>

                    <a
                        href="track_order_admin.php?id=<?= $o['id']; ?>"
                        class="track-btn"
                    >
                        Track Order
                    </a>

                </td>

            </tr>

            <?php

                }

            } else {

            ?>

            <tr>

                <td
                    colspan="6"
                    style="text-align:center;padding:25px;"
                >
                    No orders assigned to this delivery partner.
                </td>

            </tr>

            <?php } ?>

        </table>

    </div>

</div>

</body>

</html>