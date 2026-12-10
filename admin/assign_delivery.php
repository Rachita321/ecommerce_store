```php
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";


/* =========================================
   CHECK ORDER ID
========================================= */

if (
    !isset($_GET['order_id']) ||
    !is_numeric($_GET['order_id'])
) {
    header("Location: orders.php");
    exit();
}

$order_id = (int) $_GET['order_id'];


/* =========================================
   GET ORDER
========================================= */

$order_sql = "
    SELECT
        o.id,
        o.total,
        o.status,
        o.delivery_partner_id,
        u.name AS customer_name
    FROM orders o
    INNER JOIN users u
        ON o.user_id = u.id
    WHERE o.id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $order_sql);

if (!$stmt) {
    die("Database error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $order_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$order = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$order) {
    die("Order not found.");
}


/* =========================================
   ASSIGN DELIVERY PARTNER
========================================= */

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $partner_id = (int) ($_POST['delivery_partner_id'] ?? 0);


    /* -----------------------------------------
       VALIDATE PARTNER ID
    ----------------------------------------- */

    if ($partner_id <= 0) {

        $error = "Please select a delivery partner.";

    } else {


        /* -----------------------------------------
           CHECK DELIVERY PARTNER
        ----------------------------------------- */

        $check_sql = "
            SELECT id
            FROM staff
            WHERE id = ?
            AND role = 'delivery_partner'
            AND status = 'Active'
            LIMIT 1
        ";

        $check_stmt = mysqli_prepare(
            $conn,
            $check_sql
        );

        if (!$check_stmt) {

            $error =
                "Database error while checking delivery partner.";

        } else {

            mysqli_stmt_bind_param(
                $check_stmt,
                "i",
                $partner_id
            );

            mysqli_stmt_execute(
                $check_stmt
            );

            $check_result =
                mysqli_stmt_get_result(
                    $check_stmt
                );

            $partner =
                mysqli_fetch_assoc(
                    $check_result
                );

            mysqli_stmt_close(
                $check_stmt
            );


            /* -----------------------------------------
               PARTNER NOT FOUND
            ----------------------------------------- */

            if (!$partner) {

                $error =
                    "Selected delivery partner is not active.";

            } else {


                /* -----------------------------------------
                   ASSIGN PARTNER TO ORDER
                ----------------------------------------- */

                $update_sql = "
                    UPDATE orders
                    SET delivery_partner_id = ?
                    WHERE id = ?
                ";

                $update_stmt =
                    mysqli_prepare(
                        $conn,
                        $update_sql
                    );


                if (!$update_stmt) {

                    $error =
                        "Database error while assigning delivery partner.";

                } else {

                    mysqli_stmt_bind_param(
                        $update_stmt,
                        "ii",
                        $partner_id,
                        $order_id
                    );


                    /* -----------------------------------------
                       SAVE ASSIGNMENT
                    ----------------------------------------- */

                    if (
                        mysqli_stmt_execute(
                            $update_stmt
                        )
                    ) {

                        mysqli_stmt_close(
                            $update_stmt
                        );


                        /*
                         * Assignment successful.
                         *
                         * Redirect back to orders.php.
                         */

                        header(
                            "Location: orders.php?success=delivery_assigned"
                        );

                        exit();


                    } else {

                        $error =
                            "Failed to assign delivery partner: " .
                            mysqli_stmt_error($update_stmt);

                        mysqli_stmt_close(
                            $update_stmt
                        );
                    }
                }
            }
        }
    }
}


/* =========================================
   GET ACTIVE DELIVERY PARTNERS
========================================= */

$partners_sql = "
    SELECT
        id,
        name,
        phone
    FROM staff
    WHERE role = 'delivery_partner'
    AND status = 'Active'
    ORDER BY name ASC
";

$partners_result =
    mysqli_query(
        $conn,
        $partners_sql
    );


if (!$partners_result) {

    die(
        "Delivery partner query failed: " .
        mysqli_error($conn)
    );

}


/* =========================================
   ADMIN HEADER
========================================= */

$page = "orders";
$pageTitle = "Assign Delivery Partner";

include "includes/header.php";

?>


<link
    rel="stylesheet"
    href="css/admin.css"
>

<link
    rel="stylesheet"
    href="css/assign_delivery.css"
>


<?php include "includes/sidebar.php"; ?>


<div class="main">

    <?php include "includes/topbar.php"; ?>


    <div class="content">


        <div class="delivery-page">


            <!-- =========================================
                 PAGE HEADER
            ========================================== -->

            <div class="delivery-page-header">

                <h1>

                    <span class="delivery-title-icon">
                        <i class="bi bi-truck"></i>
                    </span>

                    Assign Delivery Partner

                </h1>


                <p>
                    Assign an active delivery partner to this order.
                </p>

            </div>


            <!-- =========================================
                 MAIN CARD
            ========================================== -->

            <div class="delivery-card">


                <!-- =====================================
                     SUCCESS MESSAGE
                ====================================== -->

                <?php if ($message !== ""): ?>

                    <div class="delivery-alert success">

                        <i class="bi bi-check-circle-fill"></i>

                        <span>
                            <?= htmlspecialchars($message); ?>
                        </span>

                    </div>

                <?php endif; ?>


                <!-- =====================================
                     ERROR MESSAGE
                ====================================== -->

                <?php if ($error !== ""): ?>

                    <div class="delivery-alert error">

                        <i class="bi bi-exclamation-circle-fill"></i>

                        <span>
                            <?= htmlspecialchars($error); ?>
                        </span>

                    </div>

                <?php endif; ?>


                <!-- =====================================
                     ORDER INFORMATION
                ====================================== -->

                <div class="order-summary">


                    <div class="order-summary-title">

                        <i class="bi bi-receipt"></i>

                        <span>
                            Order Information
                        </span>

                    </div>


                    <div class="order-details">


                        <!-- ORDER ID -->

                        <div class="order-detail">

                            <span class="order-detail-label">
                                Order ID
                            </span>

                            <span class="order-detail-value">

                                #<?= (int) $order['id']; ?>

                            </span>

                        </div>


                        <!-- CUSTOMER -->

                        <div class="order-detail">

                            <span class="order-detail-label">
                                Customer
                            </span>

                            <span class="order-detail-value">

                                <?= htmlspecialchars(
                                    $order['customer_name']
                                ); ?>

                            </span>

                        </div>


                        <!-- TOTAL -->

                        <div class="order-detail">

                            <span class="order-detail-label">
                                Order Total
                            </span>

                            <span class="order-detail-value total">

                                Rs.
                                <?= number_format(
                                    (float) $order['total'],
                                    2
                                ); ?>

                            </span>

                        </div>


                    </div>

                </div>


                <!-- =====================================
                     ASSIGN FORM
                ====================================== -->

                <form
                    method="POST"
                    class="delivery-form"
                >


                    <label
                        for="delivery_partner_id"
                        class="delivery-label"
                    >

                        <i class="bi bi-person-badge"></i>

                        Delivery Partner

                    </label>


                    <div class="delivery-select-wrapper">

                        <i class="bi bi-truck"></i>


                        <select
                            name="delivery_partner_id"
                            id="delivery_partner_id"
                            class="delivery-select"
                            required
                        >

                            <option value="">
                                Select Delivery Partner
                            </option>


                            <?php

                            $partnerCount = 0;

                            while (
                                $partner =
                                mysqli_fetch_assoc(
                                    $partners_result
                                )
                            ):

                                $partnerCount++;

                            ?>

                                <option
                                    value="<?= (int) $partner['id']; ?>"
                                    <?= (
                                        (int)
                                        $order[
                                            'delivery_partner_id'
                                        ]
                                        ===
                                        (int)
                                        $partner['id']
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>
                                >

                                    <?= htmlspecialchars(
                                        $partner['name']
                                    ); ?>


                                    <?php if (
                                        !empty(
                                            $partner['phone']
                                        )
                                    ): ?>

                                        -
                                        <?= htmlspecialchars(
                                            $partner['phone']
                                        ); ?>

                                    <?php endif; ?>

                                </option>

                            <?php endwhile; ?>


                        </select>

                    </div>


                    <!-- =================================
                         NO PARTNER
                    ================================== -->

                    <?php if ($partnerCount === 0): ?>

                        <div class="no-partner">

                            <i class="bi bi-info-circle"></i>

                            No active delivery partners are
                            currently available.

                        </div>

                    <?php endif; ?>


                    <!-- =================================
                         CURRENT ASSIGNMENT
                    ================================== -->

                    <?php if (
                        !empty(
                            $order['delivery_partner_id']
                        )
                    ): ?>

                        <div class="current-assignment">

                            <i class="bi bi-check-circle-fill"></i>

                            <span>
                                This order already has a delivery
                                partner assigned. Selecting another
                                partner will replace the current
                                assignment.
                            </span>

                        </div>

                    <?php endif; ?>


                    <!-- =================================
                         BUTTONS
                    ================================== -->

                    <div class="delivery-actions">


                        <!-- BACK -->

                        <a
                            href="orders.php"
                            class="back-btn"
                        >

                            <i class="bi bi-arrow-left"></i>

                            Back to Orders

                        </a>


                        <!-- ASSIGN -->

                        <button
                            type="submit"
                            class="assign-btn"
                            <?= $partnerCount === 0
                                ? 'disabled'
                                : ''
                            ?>
                        >

                            <i class="bi bi-truck"></i>

                            Assign Delivery Partner

                        </button>


                    </div>


                </form>


            </div>

        </div>


    </div>

</div>


<?php include "includes/footer.php"; ?>
```