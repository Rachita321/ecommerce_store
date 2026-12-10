<?php

session_start();

/* =========================================================
   DELIVERY PARTNER LOGIN CHECK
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

$delivery_partner_id = (int) $_SESSION['staff_id'];

/* =========================================================
   CHECK ORDER ID
========================================================= */

if (
    !isset($_GET['order_id']) ||
    !is_numeric($_GET['order_id'])
) {
    header("Location: dashboard.php");
    exit();
}

$order_id = (int) $_GET['order_id'];

if ($order_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

/* =========================================================
   GET ORDER
   ONLY THIS DELIVERY PARTNER'S ORDER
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
        payment_method,
        payment_status,
        status,
        tracking_status,
        tracking_number,
        current_location,
        estimated_delivery,
        shipped_date,
        delivered_date
    FROM orders
    WHERE id = ?
      AND delivery_partner_id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $order_sql);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $order_id,
    $delivery_partner_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$order = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

/* =========================================================
   ORDER NOT FOUND
========================================================= */

if (!$order) {
    die("Order not found or this order is not assigned to you.");
}

/* =========================================================
   CURRENT STATUS
========================================================= */

$current_status = trim($order['tracking_status'] ?? '');

if ($current_status === '') {
    $current_status = trim($order['status'] ?? '');
}

if ($current_status === '') {
    $current_status = 'Order Placed';
}

/* =========================================================
   DELIVERY STATUS FLOW
========================================================= */

$status_flow = [
    'Order Placed',
    'Processing',
    'Shipped',
    'Out for Delivery',
    'Delivered'
];

/* =========================================================
   CURRENT STATUS INDEX
========================================================= */

$current_index = array_search(
    $current_status,
    $status_flow,
    true
);

/*
   If database contains an unexpected status,
   display the order as Order Placed for this page.
*/

if ($current_index === false) {
    $current_index = 0;
    $current_status = 'Order Placed';
}

/* =========================================================
   VARIABLES
========================================================= */

$error = "";

/* =========================================================
   FORM SUBMISSION
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $tracking_status = trim(
        $_POST['tracking_status'] ?? ''
    );

    $current_location = trim(
        $_POST['current_location'] ?? ''
    );

    $estimated_delivery = trim(
        $_POST['estimated_delivery'] ?? ''
    );

    $note = trim(
        $_POST['note'] ?? ''
    );

    /* =====================================================
       VALIDATE STATUS
    ===================================================== */

    if (!in_array($tracking_status, $status_flow, true)) {

        $error = "Invalid delivery status.";

    } else {

        $new_index = array_search(
            $tracking_status,
            $status_flow,
            true
        );

        /* =================================================
           PREVENT BACKWARD STATUS
        ================================================= */

        if ($new_index < $current_index) {

            $error =
                "You cannot move an order back to a previous status.";

        }

        /* =================================================
           PREVENT SKIPPING STATUS
        ================================================= */

        elseif ($new_index > ($current_index + 1)) {

            $error =
                "You can only move the order to the next delivery stage.";

        }

        /* =================================================
           PREVENT CHANGING DELIVERED ORDER
        ================================================= */

        elseif (
            $current_status === 'Delivered' &&
            $tracking_status !== 'Delivered'
        ) {

            $error =
                "A delivered order cannot be changed to another status.";

        }

        /* =================================================
           LOCATION VALIDATION
        ================================================= */

        elseif (
            $tracking_status !== 'Delivered' &&
            $current_location === ''
        ) {

            $error =
                "Please enter the current delivery location.";

        }

        /* =================================================
           LOCATION LENGTH
        ================================================= */

        elseif (strlen($current_location) > 255) {

            $error =
                "Current location cannot exceed 255 characters.";

        }

        /* =================================================
           NOTE LENGTH
        ================================================= */

        elseif (strlen($note) > 500) {

            $error =
                "Delivery note cannot exceed 500 characters.";

        }

        /* =================================================
           ESTIMATED DELIVERY VALIDATION
        ================================================= */

        elseif (
            (
                $tracking_status === 'Shipped' ||
                $tracking_status === 'Out for Delivery'
            ) &&
            $estimated_delivery === ''
        ) {

            $error =
                "Please enter the estimated delivery date.";

        }

        /* =================================================
           DATE VALIDATION
        ================================================= */

        elseif ($estimated_delivery !== '') {

            $date_object = DateTime::createFromFormat(
                'Y-m-d',
                $estimated_delivery
            );

            if (
                !$date_object ||
                $date_object->format('Y-m-d') !== $estimated_delivery
            ) {

                $error =
                    "Please enter a valid estimated delivery date.";
            }
        }

        /* =================================================
           UPDATE ORDER
        ================================================= */

        if ($error === '') {

            $now = date('Y-m-d H:i:s');

            /* =================================================
               KEEP EXISTING SHIPPED DATE
            ================================================= */

            $new_shipped_date =
                !empty($order['shipped_date'])
                ? $order['shipped_date']
                : null;

            /* =================================================
               KEEP EXISTING DELIVERED DATE
            ================================================= */

            $new_delivered_date =
                !empty($order['delivered_date'])
                ? $order['delivered_date']
                : null;

            /* =================================================
               SET SHIPPED DATE
            ================================================= */

            if (
                $tracking_status === 'Shipped' ||
                $tracking_status === 'Out for Delivery'
            ) {

                if (empty($new_shipped_date)) {
                    $new_shipped_date = $now;
                }
            }

            /* =================================================
               SET DELIVERED DATE
            ================================================= */

            if ($tracking_status === 'Delivered') {

                if (empty($new_delivered_date)) {
                    $new_delivered_date = $now;
                }
            }

            /* =================================================
               ESTIMATED DELIVERY
            ================================================= */

            if ($tracking_status === 'Delivered') {

                $estimated_delivery_value = null;

            } elseif ($estimated_delivery !== '') {

                $estimated_delivery_value =
                    $estimated_delivery;

            } else {

                $estimated_delivery_value =
                    !empty($order['estimated_delivery'])
                    ? $order['estimated_delivery']
                    : null;
            }

            /* =================================================
               DELIVERY LOCATION
            ================================================= */

            /*
               When delivered, keep the last known location if
               no new location is provided.
            */

            if (
                $tracking_status === 'Delivered' &&
                $current_location === ''
            ) {

                $current_location =
                    $order['current_location'] ?? '';
            }

            /* =================================================
               ORDER STATUS
            ================================================= */

            $status = $tracking_status;

            /* =================================================
               UPDATE ORDERS TABLE
            ================================================= */

            $update_sql = "
                UPDATE orders
                SET
                    tracking_status = ?,
                    status = ?,
                    current_location = ?,
                    estimated_delivery = ?,
                    shipped_date = ?,
                    delivered_date = ?
                WHERE id = ?
                  AND delivery_partner_id = ?
            ";

            $update_stmt = mysqli_prepare(
                $conn,
                $update_sql
            );

            if (!$update_stmt) {

                $error =
                    "Failed to prepare order update.";

            } else {

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "ssssssii",
                    $tracking_status,
                    $status,
                    $current_location,
                    $estimated_delivery_value,
                    $new_shipped_date,
                    $new_delivered_date,
                    $order_id,
                    $delivery_partner_id
                );

                if (
                    mysqli_stmt_execute(
                        $update_stmt
                    )
                ) {

                    /* =========================================
                       SAVE TRACKING HISTORY
                    ========================================= */

                    $history_sql = "
                        INSERT INTO tracking_history
                        (
                            order_id,
                            status,
                            location,
                            note
                        )
                        VALUES
                        (
                            ?,
                            ?,
                            ?,
                            ?
                        )
                    ";

                    $history_stmt = mysqli_prepare(
                        $conn,
                        $history_sql
                    );

                    if ($history_stmt) {

                        mysqli_stmt_bind_param(
                            $history_stmt,
                            "isss",
                            $order_id,
                            $tracking_status,
                            $current_location,
                            $note
                        );

                        mysqli_stmt_execute(
                            $history_stmt
                        );

                        mysqli_stmt_close(
                            $history_stmt
                        );
                    }

                    mysqli_stmt_close(
                        $update_stmt
                    );

                    /* =========================================
                       SUCCESS
                    ========================================= */

                    header(
                        "Location: dashboard.php?updated=1"
                    );

                    exit();

                } else {

                    $error =
                        "Failed to update order status: " .
                        mysqli_stmt_error(
                            $update_stmt
                        );
                }

                mysqli_stmt_close(
                    $update_stmt
                );
            }
        }
    }
}

/* =========================================================
   STATUS ICON HELPER
========================================================= */

function getStatusIcon($status)
{
    switch ($status) {

        case 'Order Placed':
            return 'bi-bag-check';

        case 'Processing':
            return 'bi-box-seam';

        case 'Shipped':
            return 'bi-truck';

        case 'Out for Delivery':
            return 'bi-bicycle';

        case 'Delivered':
            return 'bi-check-circle-fill';

        default:
            return 'bi-circle';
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

    <title>Update Delivery Status | GlowCare</title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <link
        rel="stylesheet"
        href="../css/update_status.css"
    >

</head>

<body>

<div class="page-container">

    <div class="status-card">

        <!-- =================================================
             HEADER
        ================================================== -->

        <div class="page-header">

            <div class="header-icon">
                <i class="bi bi-truck"></i>
            </div>

            <div>

                <h1>
                    Update Delivery Status
                </h1>

                <p>
                    Update the current delivery progress for this order.
                </p>

            </div>

        </div>


        <!-- =================================================
             ERROR MESSAGE
        ================================================== -->

        <?php if ($error !== ""): ?>

            <div class="alert alert-error">

                <i class="bi bi-exclamation-circle-fill"></i>

                <span>
                    <?= htmlspecialchars($error); ?>
                </span>

            </div>

        <?php endif; ?>


        <!-- =================================================
             ORDER INFORMATION
        ================================================== -->

        <div class="order-section">

            <div class="section-title">

                <i class="bi bi-receipt"></i>

                <span>
                    Order Information
                </span>

            </div>


            <div class="order-info">

                <div class="info-item">

                    <span class="info-label">
                        Order
                    </span>

                    <strong>
                        #
                        <?= htmlspecialchars(
                            $order['order_number']
                            ?: $order['id']
                        ); ?>
                    </strong>

                </div>


                <div class="info-item">

                    <span class="info-label">
                        Customer
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $order['fullname']
                        ); ?>
                    </strong>

                </div>


                <div class="info-item">

                    <span class="info-label">
                        Phone
                    </span>

                    <span>
                        <?= htmlspecialchars(
                            $order['phone'] ?? '-'
                        ); ?>
                    </span>

                </div>


                <div class="info-item">

                    <span class="info-label">
                        Address
                    </span>

                    <span>

                        <?= htmlspecialchars(
                            $order['address'] ?? '-'
                        ); ?>

                        <?php if (!empty($order['city'])): ?>

                            ,
                            <?= htmlspecialchars(
                                $order['city']
                            ); ?>

                        <?php endif; ?>

                        <?php if (!empty($order['province'])): ?>

                            ,
                            <?= htmlspecialchars(
                                $order['province']
                            ); ?>

                        <?php endif; ?>

                    </span>

                </div>


                <div class="info-item">

                    <span class="info-label">
                        Total
                    </span>

                    <strong class="total">

                        Rs.
                        <?= number_format(
                            (float)$order['total'],
                            2
                        ); ?>

                    </strong>

                </div>


                <div class="info-item">

                    <span class="info-label">
                        Payment
                    </span>

                    <span>
                        <?= htmlspecialchars(
                            $order['payment_method'] ?? '-'
                        ); ?>
                    </span>

                </div>

            </div>

        </div>


        <!-- =================================================
             CURRENT STATUS
        ================================================== -->

        <div class="current-status-box">

            <div>

                <span class="small-label">
                    Current Status
                </span>

                <strong>

                    <i
                        class="bi <?= getStatusIcon($current_status); ?>"
                    ></i>

                    <?= htmlspecialchars(
                        $current_status
                    ); ?>

                </strong>

            </div>

            <div class="status-number">

                Step
                <?= $current_index + 1; ?>
                /
                <?= count($status_flow); ?>

            </div>

        </div>


        <!-- =================================================
             STATUS PROGRESS
        ================================================== -->

        <div class="progress-section">

            <div class="progress-line">

                <?php foreach (
                    $status_flow as $index => $status
                ): ?>

                    <?php

                    if ($index < $current_index) {

                        $step_class = 'completed';

                    } elseif ($index === $current_index) {

                        $step_class = 'active';

                    } else {

                        $step_class = '';

                    }

                    ?>

                    <div
                        class="progress-step <?= $step_class; ?>"
                    >

                        <div class="step-circle">

                            <?php if ($index < $current_index): ?>

                                <i class="bi bi-check"></i>

                            <?php else: ?>

                                <?= $index + 1; ?>

                            <?php endif; ?>

                        </div>

                        <span>
                            <?= htmlspecialchars($status); ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- =================================================
             UPDATE FORM
        ================================================== -->

        <?php if ($current_status !== 'Delivered'): ?>

            <form
                method="POST"
                action=""
                class="status-form"
            >

                <!-- =========================================
                     DELIVERY STATUS
                ========================================== -->

                <div class="form-group">

                    <label for="tracking_status">

                        <i class="bi bi-arrow-repeat"></i>

                        Delivery Status

                    </label>

                    <select
                        name="tracking_status"
                        id="tracking_status"
                        required
                    >

                        <?php foreach (
                            $status_flow as $index => $status
                        ): ?>

                            <?php

                            /*
                             * Only current status and immediate
                             * next status are available.
                             */

                            $is_allowed =
                                $index === $current_index ||
                                $index === ($current_index + 1);

                            ?>

                            <option
                                value="<?= htmlspecialchars($status); ?>"
                                <?= $status === $current_status
                                    ? 'selected'
                                    : ''; ?>
                                <?= !$is_allowed
                                    ? 'disabled'
                                    : ''; ?>
                            >

                                <?= htmlspecialchars($status); ?>

                                <?php if (
                                    $index === ($current_index + 1)
                                ): ?>

                                    &nbsp;• Next Step

                                <?php endif; ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <small>
                        You can only move the order forward to the next delivery stage.
                    </small>

                </div>


                <!-- =========================================
                     CURRENT LOCATION
                ========================================== -->

                <div class="form-group">

                    <label for="current_location">

                        <i class="bi bi-geo-alt"></i>

                        Current Location

                    </label>

                    <input
                        type="text"
                        name="current_location"
                        id="current_location"
                        placeholder="Example: Lalitpur"
                        value="<?= htmlspecialchars(
                            $order['current_location'] ?? ''
                        ); ?>"
                        maxlength="255"
                        required
                    >

                </div>


                <!-- =========================================
                     ESTIMATED DELIVERY
                ========================================== -->

                <div class="form-group">

                    <label for="estimated_delivery">

                        <i class="bi bi-calendar-event"></i>

                        Estimated Delivery

                    </label>

                    <input
                        type="date"
                        name="estimated_delivery"
                        id="estimated_delivery"
                        value="<?= htmlspecialchars(
                            $order['estimated_delivery'] ?? ''
                        ); ?>"
                    >

                    <small>
                        Required for Shipped and Out for Delivery.
                    </small>

                </div>


                <!-- =========================================
                     DELIVERY NOTE
                ========================================== -->

                <div class="form-group">

                    <label for="note">

                        <i class="bi bi-chat-left-text"></i>

                        Delivery Note

                    </label>

                    <textarea
                        name="note"
                        id="note"
                        placeholder="Example: Package has been handed to the customer."
                        maxlength="500"
                    ></textarea>

                    <small>
                        This note will be saved in the tracking history.
                    </small>

                </div>


                <!-- =========================================
                     BUTTONS
                ========================================== -->

                <div class="form-actions">

                    <a
                        href="dashboard.php"
                        class="back-btn"
                    >

                        <i class="bi bi-arrow-left"></i>

                        Back

                    </a>


                    <button
                        type="submit"
                        class="update-btn"
                    >

                        <i class="bi bi-check-circle"></i>

                        Update Delivery Status

                    </button>

                </div>

            </form>

        <?php else: ?>

            <!-- =============================================
                 DELIVERED MESSAGE
            ============================================== -->

            <div class="delivered-box">

                <div class="delivered-icon">

                    <i class="bi bi-check-circle-fill"></i>

                </div>

                <h2>
                    Order Delivered
                </h2>

                <p>
                    This order has already been marked as delivered.
                    No further status changes are required.
                </p>

                <?php if (!empty($order['delivered_date'])): ?>

                    <span>

                        Delivered on:

                        <?= date(
                            'M d, Y h:i A',
                            strtotime(
                                $order['delivered_date']
                            )
                        ); ?>

                    </span>

                <?php endif; ?>

                <a
                    href="dashboard.php"
                    class="back-btn delivered-back"
                >

                    <i class="bi bi-arrow-left"></i>

                    Back to Delivery Dashboard

                </a>

            </div>

        <?php endif; ?>

    </div>

</div>


<!-- =========================================================
     FORM HELPER
========================================================= -->

<script>

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const statusSelect =
            document.getElementById(
                "tracking_status"
            );

        const estimatedDelivery =
            document.getElementById(
                "estimated_delivery"
            );

        if (
            !statusSelect ||
            !estimatedDelivery
        ) {
            return;
        }

        function updateEstimatedDelivery() {

            const status =
                statusSelect.value;

            if (
                status === "Shipped" ||
                status === "Out for Delivery"
            ) {

                estimatedDelivery.required = true;

            } else {

                estimatedDelivery.required = false;
            }
        }

        updateEstimatedDelivery();

        statusSelect.addEventListener(
            "change",
            updateEstimatedDelivery
        );

    }
);

</script>

</body>
</html>