<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}

include "../php/db.php";

$page = "cancellations";
$pageTitle = "Cancellation Requests";


/* =========================================
   GET CANCELLATION REQUESTS
========================================= */

$sql = "
    SELECT
        oc.id,
        oc.order_id,
        oc.reason,
        oc.status,
        oc.refund_amount,
        oc.refund_status,
        oc.refunded_at,
        oc.requested_at,

        o.order_number,
        o.fullname,
        o.total,
        o.payment_method,
        o.payment_status,
        o.tracking_status

    FROM order_cancellations oc

    INNER JOIN orders o
        ON oc.order_id = o.id

    ORDER BY oc.requested_at DESC
";


$result = mysqli_query($conn, $sql);


if (!$result) {

    die(
        "Database Error: "
        . mysqli_error($conn)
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
    Cancellation Requests | GlowCare Admin
</title>


<!-- Admin CSS -->

<link
    rel="stylesheet"
    href="css/admin.css"
>


<!-- Cancellation CSS -->

<link
    rel="stylesheet"
    href="css/cancellation_requests.css"
>


<!-- Bootstrap Icons -->

<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>


</head>


<body>


<div class="admin-container">


<?php include "includes/sidebar.php"; ?>


<div class="main">


<?php include "includes/header.php"; ?>


<div class="content">


<div class="cancellation-page">


<!-- =========================================
     PAGE HEADER
========================================= -->

<div class="page-header">

    <h1>
        Cancellation Requests
    </h1>

    <p>
        Review customer cancellation requests
        and manage refunds.
    </p>

</div>



<!-- =========================================
     SUCCESS MESSAGE
========================================= -->

<?php if (isset($_GET['success'])): ?>

    <div class="alert success">

        <i class="bi bi-check-circle-fill"></i>


        <?php if (
            $_GET['success'] === 'approved'
        ): ?>

            Cancellation request approved successfully.

        <?php elseif (
            $_GET['success'] === 'rejected'
        ): ?>

            Cancellation request rejected successfully.

        <?php elseif (
            $_GET['success'] === 'refunded'
        ): ?>

            Refund has been processed successfully.

        <?php else: ?>

            Action completed successfully.

        <?php endif; ?>

    </div>

<?php endif; ?>



<!-- =========================================
     ERROR MESSAGE
========================================= -->

<?php if (isset($_GET['error'])): ?>

    <div class="alert error">

        <i class="bi bi-exclamation-circle-fill"></i>


        <?php

        switch ($_GET['error']) {

            case 'invalid_id':

                echo "Invalid cancellation request.";

                break;


            case 'not_found':

                echo "Cancellation request not found.";

                break;


            case 'already_processed':

                echo "This cancellation request has already been processed.";

                break;


            case 'update_failed':

                echo "Unable to process the cancellation request.";

                break;


            case 'refund_failed':

                echo "Unable to process the refund.";

                break;


            default:

                echo "Something went wrong.";

                break;

        }

        ?>

    </div>

<?php endif; ?>



<!-- =========================================
     TABLE CARD
========================================= -->

<div class="table-card">


<!-- =========================================
     TABLE HEADER
========================================= -->

<div class="table-header">

    <h2>

        <i class="bi bi-x-circle"></i>

        Cancellation Requests

    </h2>


    <span>

        <?= mysqli_num_rows($result) ?>

        Request(s)

    </span>

</div>



<!-- =========================================
     TABLE
========================================= -->

<div class="table-responsive">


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
        Total
    </th>


    <th>
        Payment
    </th>


    <th>
        Reason
    </th>


    <th>
        Tracking
    </th>


    <th>
        Cancellation
    </th>


    <th>
        Refund
    </th>


    <th>
        Date
    </th>


    <th>
        Action
    </th>

</tr>

</thead>


<tbody>


<?php if (
    mysqli_num_rows($result) > 0
): ?>


<?php while (
    $row = mysqli_fetch_assoc($result)
): ?>


<tr>


<!-- =========================================
     ORDER
========================================= -->

<td>

    <span class="order-number">

        <?= htmlspecialchars(
            $row['order_number']
        ) ?>

    </span>

</td>



<!-- =========================================
     CUSTOMER
========================================= -->

<td>

    <span class="customer-name">

        <?= htmlspecialchars(
            $row['fullname']
        ) ?>

    </span>

</td>



<!-- =========================================
     TOTAL
========================================= -->

<td>

    <strong class="order-total">

        Rs.
        <?= number_format(
            (float) $row['total'],
            2
        ) ?>

    </strong>

</td>



<!-- =========================================
     PAYMENT
========================================= -->

<td>

<?php

$paymentMethod = strtolower(
    trim(
        (string) $row['payment_method']
    )
);


$paymentStatus = strtolower(
    trim(
        (string) $row['payment_status']
    )
);

?>


<?php if (
    $paymentMethod === 'cod'
): ?>


    <span class="payment-cod">

        <i class="bi bi-cash"></i>

        Cash on Delivery

    </span>


    <small class="payment-status unpaid">

        <?= htmlspecialchars(
            $row['payment_status']
        ) ?>

    </small>


<?php else: ?>


    <span class="payment-online">

        <i class="bi bi-credit-card"></i>

        <?= htmlspecialchars(
            $row['payment_method']
        ) ?>

    </span>


    <?php if (
        $paymentStatus === 'paid'
    ): ?>

        <small class="payment-status paid">

            <i class="bi bi-check-circle-fill"></i>

            Paid

        </small>


    <?php else: ?>


        <small class="payment-status unpaid">

            <?= htmlspecialchars(
                $row['payment_status']
            ) ?>

        </small>


    <?php endif; ?>


<?php endif; ?>

</td>



<!-- =========================================
     REASON
========================================= -->

<td>

    <span class="reason">

        <?= htmlspecialchars(
            $row['reason']
        ) ?>

    </span>

</td>



<!-- =========================================
     TRACKING STATUS
========================================= -->

<td>

    <span class="tracking-status">

        <?= htmlspecialchars(
            $row['tracking_status']
            ?: 'Order Placed'
        ) ?>

    </span>

</td>



<!-- =========================================
     CANCELLATION STATUS
========================================= -->

<td>


<?php if (
    $row['status'] === 'Pending'
): ?>


    <span class="status pending">

        <i class="bi bi-hourglass-split"></i>

        Pending

    </span>


<?php elseif (
    $row['status'] === 'Approved'
): ?>


    <span class="status approved">

        <i class="bi bi-check-circle-fill"></i>

        Approved

    </span>


<?php elseif (
    $row['status'] === 'Rejected'
): ?>


    <span class="status rejected">

        <i class="bi bi-x-circle-fill"></i>

        Rejected

    </span>


<?php else: ?>


    <span class="status">

        <?= htmlspecialchars(
            $row['status']
        ) ?>

    </span>


<?php endif; ?>


</td>



<!-- =========================================
     REFUND
========================================= -->

<td>


<?php

$refundAmount = (float) (
    $row['refund_amount'] ?? 0
);

$refundStatus = trim(
    (string) (
        $row['refund_status']
        ?? 'Not Required'
    )
);

?>


<?php if (
    $refundStatus === 'Not Required'
): ?>


    <div class="refund-box not-required">

        <span class="refund-label">

            No Refund

        </span>


        <small>

            Not required

        </small>

    </div>


<?php elseif (
    $refundStatus === 'Pending'
): ?>


    <div class="refund-box pending-refund">

        <strong>

            Rs.
            <?= number_format(
                $refundAmount,
                2
            ) ?>

        </strong>


        <span>

            <i class="bi bi-clock"></i>

            Refund Pending

        </span>

    </div>


<?php elseif (
    $refundStatus === 'Processing'
): ?>


    <div class="refund-box processing-refund">

        <strong>

            Rs.
            <?= number_format(
                $refundAmount,
                2
            ) ?>

        </strong>


        <span>

            <i class="bi bi-arrow-repeat"></i>

            Processing

        </span>

    </div>


<?php elseif (
    $refundStatus === 'Refunded'
): ?>


    <div class="refund-box refunded">

        <strong>

            Rs.
            <?= number_format(
                $refundAmount,
                2
            ) ?>

        </strong>


        <span>

            <i class="bi bi-check-circle-fill"></i>

            Refunded

        </span>


        <?php if (
            !empty($row['refunded_at'])
        ): ?>

            <small>

                <?= date(
                    'd M Y, h:i A',
                    strtotime(
                        $row['refunded_at']
                    )
                ) ?>

            </small>

        <?php endif; ?>

    </div>


<?php else: ?>


    <span class="refund-status">

        <?= htmlspecialchars(
            $refundStatus
        ) ?>

    </span>


<?php endif; ?>


</td>



<!-- =========================================
     DATE
========================================= -->

<td>

    <span class="request-date">

        <?= date(
            'd M Y',
            strtotime(
                $row['requested_at']
            )
        ) ?>

    </span>


    <small class="request-time">

        <?= date(
            'h:i A',
            strtotime(
                $row['requested_at']
            )
        ) ?>

    </small>

</td>



<!-- =========================================
     ACTION
========================================= -->

<td>


<?php if (
    $row['status'] === 'Pending'
): ?>


    <div class="action-buttons">


        <!-- APPROVE -->

        <a
            href="approve_cancel.php?id=<?= (int) $row['id'] ?>"
            class="approve-btn"
            onclick="
                return confirm(
                    'Approve this cancellation request?'
                );
            "
        >

            <i class="bi bi-check-circle"></i>

            Approve

        </a>


        <!-- REJECT -->

        <a
            href="reject_cancel.php?id=<?= (int) $row['id'] ?>"
            class="reject-btn"
            onclick="
                return confirm(
                    'Reject this cancellation request?'
                );
            "
        >

            <i class="bi bi-x-circle"></i>

            Reject

        </a>


    </div>


<?php elseif (
    $row['status'] === 'Approved'
    &&
    $refundStatus === 'Pending'
): ?>


    <!-- =====================================
         PROCESS REFUND
    ====================================== -->

    <a
        href="process_refund.php?id=<?= (int) $row['id'] ?>"
        class="refund-btn"
        onclick="
            return confirm(
                'Process refund of Rs. <?= number_format($refundAmount, 2) ?> for order <?= htmlspecialchars($row['order_number'], ENT_QUOTES) ?>?'
            );
        "
    >

        <i class="bi bi-wallet2"></i>

        Process Refund

    </a>


<?php elseif (
    $row['status'] === 'Approved'
    &&
    $refundStatus === 'Processing'
): ?>


    <a
        href="complete_refund.php?id=<?= (int) $row['id'] ?>"
        class="complete-refund-btn"
        onclick="
            return confirm(
                'Mark this refund as completed?'
            );
        "
    >

        <i class="bi bi-check-circle"></i>

        Complete Refund

    </a>


<?php elseif (
    $row['status'] === 'Approved'
    &&
    $refundStatus === 'Refunded'
): ?>


    <span class="processed-refund">

        <i class="bi bi-check-circle-fill"></i>

        Refund Completed

    </span>


<?php elseif (
    $row['status'] === 'Approved'
    &&
    $refundStatus === 'Not Required'
): ?>


    <span class="processed">

        <i class="bi bi-check-circle"></i>

        No Refund Required

    </span>


<?php elseif (
    $row['status'] === 'Rejected'
): ?>


    <span class="processed rejected-text">

        <i class="bi bi-x-circle"></i>

        Request Rejected

    </span>


<?php else: ?>


    <span class="processed">

        Processed

    </span>


<?php endif; ?>


</td>


</tr>


<?php endwhile; ?>


<?php else: ?>


<!-- =========================================
     EMPTY STATE
========================================= -->

<tr>

<td
    colspan="10"
    class="empty-state"
>


    <i class="bi bi-inbox"></i>


    <h3>

        No Cancellation Requests

    </h3>


    <p>

        There are currently no cancellation requests.

    </p>


</td>

</tr>


<?php endif; ?>


</tbody>


</table>


</div>


</div>


</div>


</div>


</div>


</div>


</body>

</html>