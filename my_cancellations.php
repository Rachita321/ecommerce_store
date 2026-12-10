<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require 'php/db.php';

$userId = (int) $_SESSION['user_id'];


/* =========================================
   HELPER FUNCTIONS
========================================= */

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function formatDate($value): string
{
    $timestamp = strtotime((string) $value);

    return $timestamp
        ? date('F j, Y', $timestamp)
        : 'Not available';
}


/* =========================================
   GET CANCELLATION REQUESTS
========================================= */

$sql = "
    SELECT
        oc.id,
        oc.order_id,
        oc.reason,
        oc.status,
        oc.requested_at,

        o.order_number,
        o.total,
        o.created_at,
        o.payment_method,
        o.payment_status,
        o.tracking_status

    FROM order_cancellations oc

    INNER JOIN orders o
        ON oc.order_id = o.id

    WHERE o.user_id = ?

    ORDER BY oc.requested_at DESC
";


$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database Error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $userId
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


/* =========================================
   COUNT REQUEST STATUSES
========================================= */

$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

$requests = [];

while ($row = mysqli_fetch_assoc($result)) {

    $requests[] = $row;

    switch ($row['status']) {

        case 'Pending':
            $pendingCount++;
            break;

        case 'Approved':
            $approvedCount++;
            break;

        case 'Rejected':
            $rejectedCount++;
            break;
    }
}

$totalRequests = count($requests);

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>My Cancellations | GlowCare</title>


<!-- Bootstrap -->

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
    rel="stylesheet"
>


<!-- Bootstrap Icons -->

<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>


<!-- Font Awesome -->

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>


<!-- GlowCare CSS -->

<link
    rel="stylesheet"
    href="css/navbar.css"
>

<link
    rel="stylesheet"
    href="css/my_cancellations.css"
>

<link
    rel="stylesheet"
    href="css/footer.css"
>

</head>


<body>


<?php include 'includes/header.php'; ?>


<main class="cancellation-container">


    <!-- =========================================
         PAGE HEADER
    ========================================== -->

    <div class="cancellation-header">

        <div class="header-icon">

            <i class="bi bi-x-circle"></i>

        </div>

        <div>

            <h1>
                My Cancellations
            </h1>

            <p>
                View and track all your order cancellation requests.
            </p>

        </div>

    </div>


    <!-- =========================================
         SUMMARY CARDS
    ========================================== -->

    <div class="summary-grid">


        <!-- Total -->

        <div class="summary-card total-card">

            <div class="summary-icon">

                <i class="bi bi-list-check"></i>

            </div>

            <div>

                <span>
                    Total Requests
                </span>

                <strong>
                    <?= $totalRequests ?>
                </strong>

            </div>

        </div>


        <!-- Pending -->

        <div class="summary-card pending-card">

            <div class="summary-icon">

                <i class="bi bi-hourglass-split"></i>

            </div>

            <div>

                <span>
                    Pending
                </span>

                <strong>
                    <?= $pendingCount ?>
                </strong>

            </div>

        </div>


        <!-- Approved -->

        <div class="summary-card approved-card">

            <div class="summary-icon">

                <i class="bi bi-check-circle"></i>

            </div>

            <div>

                <span>
                    Approved
                </span>

                <strong>
                    <?= $approvedCount ?>
                </strong>

            </div>

        </div>


        <!-- Rejected -->

        <div class="summary-card rejected-card">

            <div class="summary-icon">

                <i class="bi bi-x-circle"></i>

            </div>

            <div>

                <span>
                    Rejected
                </span>

                <strong>
                    <?= $rejectedCount ?>
                </strong>

            </div>

        </div>


    </div>


    <!-- =========================================
         REQUESTS SECTION
    ========================================== -->

    <section class="requests-section">


        <div class="section-header">

            <div>

                <h2>

                    <i class="bi bi-clock-history"></i>

                    Cancellation Requests

                </h2>

                <p>
                    Your cancellation request history.
                </p>

            </div>

            <a
                href="my_orders.php"
                class="back-orders-btn"
            >

                <i class="bi bi-box-seam"></i>

                My Orders

            </a>

        </div>


        <!-- =====================================
             REQUEST LIST
        ====================================== -->

        <?php if ($totalRequests > 0): ?>


            <div class="cancellation-list">


                <?php foreach ($requests as $request): ?>


                    <?php

                    $status = trim(
                        (string) $request['status']
                    );

                    ?>


                    <article class="cancellation-card">


                        <!-- =================================
                             CARD TOP
                        ================================== -->

                        <div class="card-top">


                            <div class="order-info">

                                <span class="order-label">

                                    <i class="bi bi-box"></i>

                                    Order

                                </span>

                                <h3>

                                    #<?= e(
                                        $request['order_number']
                                    ) ?>

                                </h3>

                            </div>


                            <!-- Status -->

                            <?php if ($status === 'Pending'): ?>

                                <span class="cancel-status pending">

                                    <i class="bi bi-hourglass-split"></i>

                                    Pending

                                </span>


                            <?php elseif ($status === 'Approved'): ?>

                                <span class="cancel-status approved">

                                    <i class="bi bi-check-circle-fill"></i>

                                    Approved

                                </span>


                            <?php elseif ($status === 'Rejected'): ?>

                                <span class="cancel-status rejected">

                                    <i class="bi bi-x-circle-fill"></i>

                                    Rejected

                                </span>


                            <?php else: ?>

                                <span class="cancel-status">

                                    <?= e($status) ?>

                                </span>

                            <?php endif; ?>


                        </div>


                        <!-- =================================
                             ORDER DETAILS
                        ================================== -->

                        <div class="request-details">


                            <div class="detail-item">

                                <span>
                                    <i class="bi bi-calendar3"></i>
                                    Requested
                                </span>

                                <strong>

                                    <?= formatDate(
                                        $request['requested_at']
                                    ) ?>

                                </strong>

                            </div>


                            <div class="detail-item">

                                <span>
                                    <i class="bi bi-receipt"></i>
                                    Order Date
                                </span>

                                <strong>

                                    <?= formatDate(
                                        $request['created_at']
                                    ) ?>

                                </strong>

                            </div>


                            <div class="detail-item">

                                <span>
                                    <i class="bi bi-cash-stack"></i>
                                    Order Total
                                </span>

                                <strong>

                                    Rs.
                                    <?= number_format(
                                        (float) $request['total'],
                                        2
                                    ) ?>

                                </strong>

                            </div>


                            <div class="detail-item">

                                <span>
                                    <i class="bi bi-credit-card"></i>
                                    Payment
                                </span>

                                <strong>

                                    <?= e(
                                        $request['payment_method']
                                    ) ?>

                                </strong>

                            </div>


                        </div>


                        <!-- =================================
                             REASON
                        ================================== -->

                        <div class="reason-box">

                            <span>

                                <i class="bi bi-chat-left-text"></i>

                                Cancellation Reason

                            </span>

                            <p>

                                <?= e(
                                    $request['reason']
                                ) ?>

                            </p>

                        </div>


                        <!-- =================================
                             STATUS MESSAGE
                        ================================== -->

                        <?php if ($status === 'Pending'): ?>

                            <div class="status-message pending-message">

                                <i class="bi bi-info-circle-fill"></i>

                                <div>

                                    <strong>
                                        Cancellation request is under review.
                                    </strong>

                                    <p>
                                        GlowCare admin has not processed this
                                        request yet. Your order is still active.
                                    </p>

                                </div>

                            </div>


                        <?php elseif ($status === 'Approved'): ?>

                            <div class="status-message approved-message">

                                <i class="bi bi-check-circle-fill"></i>

                                <div>

                                    <strong>
                                        Your cancellation was approved.
                                    </strong>

                                    <p>
                                        Order
                                        <strong>
                                            #<?= e(
                                                $request['order_number']
                                            ) ?>
                                        </strong>
                                        has been cancelled successfully.
                                    </p>

                                </div>

                            </div>


                        <?php elseif ($status === 'Rejected'): ?>

                            <div class="status-message rejected-message">

                                <i class="bi bi-exclamation-circle-fill"></i>

                                <div>

                                    <strong>
                                        Your cancellation request was rejected.
                                    </strong>

                                    <p>
                                        Order
                                        <strong>
                                            #<?= e(
                                                $request['order_number']
                                            ) ?>
                                        </strong>
                                        was not cancelled.
                                    </p>

                                </div>

                            </div>

                        <?php endif; ?>


                        <!-- =================================
                             CARD ACTIONS
                        ================================== -->

                        <div class="card-actions">

                            <a
                                href="order_details.php?id=<?= (int) $request['order_id'] ?>"
                                class="view-order-btn"
                            >

                                <i class="bi bi-file-earmark-text"></i>

                                View Order

                            </a>


                            <?php if ($status === 'Approved'): ?>

                                <span class="cancelled-label">

                                    <i class="bi bi-check2-all"></i>

                                    Order Cancelled

                                </span>

                            <?php endif; ?>

                        </div>


                    </article>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <!-- =====================================
                 EMPTY STATE
            ====================================== -->

            <div class="empty-cancellations">


                <div class="empty-icon">

                    <i class="bi bi-inbox"></i>

                </div>


                <h3>
                    No Cancellation Requests
                </h3>


                <p>
                    You haven't submitted any order cancellation
                    requests yet.
                </p>


                <a
                    href="my_orders.php"
                    class="shop-orders-btn"
                >

                    <i class="bi bi-box-seam"></i>

                    View My Orders

                </a>


            </div>


        <?php endif; ?>


    </section>


</main>


<?php include 'includes/footer.php'; ?>


<!-- Bootstrap JS -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>