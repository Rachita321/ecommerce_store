
<?php

session_start();

/* =========================================================
   USER LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {

    header('Location: login.php');
    exit();

}


/* =========================================================
   DATABASE
========================================================= */

require 'php/db.php';

$userId = (int) $_SESSION['user_id'];


/* =========================================================
   GET CUSTOMER ORDERS
========================================================= */

$stmt = mysqli_prepare(
    $conn,

    "SELECT

        o.*,

        /* =========================================
           DELIVERY PARTNER FROM STAFF TABLE
        ========================================== */

        dp.name AS partner_name,
        dp.status AS partner_status,
        dp.phone AS partner_phone,


        /* =========================================
           TOTAL ITEM QUANTITY
           Works for both simple products
           and product variants
        ========================================== */

        (
            SELECT COALESCE(
                SUM(oi.quantity),
                0
            )
            FROM order_items oi
            WHERE oi.order_id = o.id
        ) AS item_count,


        /* =========================================
           NUMBER OF DIFFERENT ORDER LINES
        ========================================== */

        (
            SELECT COUNT(*)
            FROM order_items oi
            WHERE oi.order_id = o.id
        ) AS product_count,


        /* =========================================
           CANCELLATION STATUS
        ========================================== */

        (
            SELECT oc.status
            FROM order_cancellations oc
            WHERE oc.order_id = o.id
            ORDER BY oc.id DESC
            LIMIT 1
        ) AS cancellation_status,


        /* =========================================
           CANCELLATION REASON
        ========================================== */

        (
            SELECT oc.reason
            FROM order_cancellations oc
            WHERE oc.order_id = o.id
            ORDER BY oc.id DESC
            LIMIT 1
        ) AS cancellation_reason,


        /* =========================================
           CANCELLATION REQUEST DATE
        ========================================== */

        (
            SELECT oc.requested_at
            FROM order_cancellations oc
            WHERE oc.order_id = o.id
            ORDER BY oc.id DESC
            LIMIT 1
        ) AS cancellation_requested_at


    FROM orders o


    /* =============================================
       DELIVERY PARTNER FROM STAFF TABLE
    ============================================== */

    LEFT JOIN staff dp
        ON o.delivery_partner = dp.id
        AND dp.role = 'delivery_partner'


    /* =============================================
       ONLY LOGGED-IN USER'S ORDERS
    ============================================== */

    WHERE o.user_id = ?


    ORDER BY o.id DESC"
);


if (!$stmt) {

    die(
        "Database Error: " .
        mysqli_error($conn)
    );

}


mysqli_stmt_bind_param(
    $stmt,
    'i',
    $userId
);


mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


/* =========================================================
   HELPER: ESCAPE HTML
========================================================= */

function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   HELPER: TEXT
========================================================= */

function orderText(
    $value,
    string $empty = 'Not available'
): string {

    $value = trim((string) $value);

    return $value === ''
        ? e($empty)
        : e($value);

}


/* =========================================================
   HELPER: DATE
========================================================= */

function orderDate($value): string
{

    $value = trim((string) $value);

    if ($value === '') {

        return 'Not available';

    }

    $timestamp = strtotime($value);

    if (!$timestamp) {

        return 'Not available';

    }

    return date(
        'F j, Y',
        $timestamp
    );

}


/* =========================================================
   STATUS CLASS
========================================================= */

function statusClass($status): string
{

    $status = strtolower(
        trim((string) $status)
    );

    return match ($status) {

        'order placed' =>
            'placed',

        'processing' =>
            'processing',

        'shipped' =>
            'shipped',

        'out for delivery' =>
            'delivery',

        'delivered' =>
            'delivered',

        'cancelled' =>
            'cancelled',

        default =>
            'default-status'

    };

}


/* =========================================================
   STATUS ICON
========================================================= */

function statusIcon($status): string
{

    $status = strtolower(
        trim((string) $status)
    );

    return match ($status) {

        'order placed' =>
            'bi-bag-check',

        'processing' =>
            'bi-box-seam',

        'shipped' =>
            'bi-truck',

        'out for delivery' =>
            'bi-scooter',

        'delivered' =>
            'bi-check-circle-fill',

        'cancelled' =>
            'bi-x-circle-fill',

        default =>
            'bi-info-circle'

    };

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
        My Orders | GlowCare
    </title>


    <!-- =====================================================
         BOOTSTRAP
    ====================================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- =====================================================
         BOOTSTRAP ICONS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- =====================================================
         GOOGLE FONTS
    ====================================================== -->

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet"
    >


    <!-- =====================================================
         GLOWCARE CSS
    ====================================================== -->

    <link
        rel="stylesheet"
        href="css/navbar.css"
    >

    <link
        rel="stylesheet"
        href="css/my_orders.css?v=11"
    >

    <link
        rel="stylesheet"
        href="css/footer.css"
    >

</head>


<body>


<?php include 'includes/header.php'; ?>


<!-- =========================================================
     MAIN ORDERS PAGE
========================================================= -->

<main class="my-orders-page">


    <!-- =====================================================
         PAGE HERO
    ====================================================== -->

    <section class="orders-hero">

        <div class="orders-hero-content">

            <span class="orders-eyebrow">
                GLOWCARE ACCOUNT
            </span>

            <h1>
                My Orders
            </h1>

            <p>
                View your purchases, track deliveries,
                and manage your orders in one place.
            </p>

        </div>


        <div class="orders-hero-icon">

            <i class="bi bi-box-seam"></i>

        </div>

    </section>


    <!-- =====================================================
         ORDER CONTENT
    ====================================================== -->

    <section class="orders-content">


        <?php if (mysqli_num_rows($result) > 0): ?>


            <!-- =================================================
                 TOP BAR
            ================================================== -->

            <div class="orders-topbar">

                <div>

                    <span class="orders-top-label">
                        ORDER HISTORY
                    </span>

                    <h2>
                        Your Recent Orders
                    </h2>

                </div>


                <a
                    href="products.php"
                    class="continue-shopping"
                >

                    <i class="bi bi-bag-plus"></i>

                    Continue Shopping

                </a>

            </div>


            <!-- =================================================
                 ORDERS LIST
            ================================================== -->

            <div class="orders-list">


                <?php while ($row = mysqli_fetch_assoc($result)): ?>


                    <?php

                    /* =========================================
                       TRACKING STATUS
                    ========================================== */

                    $trackingStatus = trim(
                        (string) (
                            $row['tracking_status'] ?? ''
                        )
                    );


                    if ($trackingStatus === '') {

                        $trackingStatus =
                            'Order Placed';

                    }


                    /* =========================================
                       CAN CANCEL?
                    ========================================== */

                    $canCancel =
                        ($trackingStatus === 'Order Placed');


                    /* =========================================
                       CANCELLATION
                    ========================================== */

                    $cancellationStatus = trim(
                        (string) (
                            $row['cancellation_status']
                            ?? ''
                        )
                    );


                    $cancellationReason = trim(
                        (string) (
                            $row['cancellation_reason']
                            ?? ''
                        )
                    );


                    $cancellationDate = trim(
                        (string) (
                            $row['cancellation_requested_at']
                            ?? ''
                        )
                    );


                    /* =========================================
                       STATUS
                    ========================================== */

                    $statusClass =
                        statusClass(
                            $trackingStatus
                        );


                    $statusIcon =
                        statusIcon(
                            $trackingStatus
                        );


                    /* =========================================
                       DELIVERY PARTNER
                    ========================================== */

                    $partnerName = trim(
                        (string) (
                            $row['partner_name'] ?? ''
                        )
                    );


                    $partnerStatus = trim(
                        (string) (
                            $row['partner_status'] ?? ''
                        )
                    );


                    $partnerPhone = trim(
                        (string) (
                            $row['partner_phone'] ?? ''
                        )
                    );


                    /* =========================================
                       ITEM COUNTS
                    ========================================== */

                    $totalQuantity = (int) (
                        $row['item_count'] ?? 0
                    );


                    $productCount = (int) (
                        $row['product_count'] ?? 0
                    );

                    ?>


                    <!-- =================================================
                         ORDER CARD
                    ================================================== -->

                    <article class="order-card">


                        <!-- =============================================
                             CARD TOP
                        ============================================== -->

                        <div class="order-card-top">


                            <div class="order-reference">

                                <span>
                                    ORDER NUMBER
                                </span>

                                <h3>
                                    #<?= e(
                                        $row['order_number']
                                    ) ?>
                                </h3>

                            </div>


                            <div class="order-created">

                                <i class="bi bi-calendar3"></i>

                                <?= orderDate(
                                    $row['created_at']
                                ) ?>

                            </div>

                        </div>


                        <!-- =============================================
                             STATUS BAR
                        ============================================== -->

                        <div class="order-status-bar">


                            <div
                                class="main-status <?= e($statusClass) ?>"
                            >

                                <span class="status-icon">

                                    <i
                                        class="bi <?= e($statusIcon) ?>"
                                    ></i>

                                </span>


                                <div>

                                    <small>
                                        CURRENT STATUS
                                    </small>

                                    <strong>
                                        <?= e(
                                            $trackingStatus
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="status-date">

                                <span>
                                    Order Date
                                </span>

                                <strong>
                                    <?= orderDate(
                                        $row['created_at']
                                    ) ?>
                                </strong>

                            </div>


                        </div>


                        <!-- =============================================
                             ORDER SUMMARY
                        ============================================== -->

                        <div class="order-summary-grid">


                            <!-- TOTAL -->

                            <div class="summary-box">

                                <div class="summary-icon">

                                    <i class="bi bi-wallet2"></i>

                                </div>

                                <div>

                                    <span>
                                        Order Total
                                    </span>

                                    <strong>
                                        Rs.
                                        <?= number_format(
                                            (float) $row['total'],
                                            2
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <!-- ITEMS -->

                            <div class="summary-box">

                                <div class="summary-icon">

                                    <i class="bi bi-bag"></i>

                                </div>

                                <div>

                                    <span>
                                        Items
                                    </span>

                                    <strong>
                                        <?= $totalQuantity ?>
                                        <?= $totalQuantity === 1
                                            ? 'Item'
                                            : 'Items' ?>
                                    </strong>

                                    <?php if (
                                        $productCount > 0
                                        &&
                                        $productCount !== $totalQuantity
                                    ): ?>

                                        <small
                                            class="order-product-count"
                                        >
                                            <?= $productCount ?>
                                            product
                                            <?= $productCount === 1
                                                ? ''
                                                : 'lines' ?>
                                        </small>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <!-- PAYMENT -->

                            <div class="summary-box">

                                <div class="summary-icon">

                                    <i class="bi bi-credit-card"></i>

                                </div>

                                <div>

                                    <span>
                                        Payment
                                    </span>

                                    <strong>
                                        <?= orderText(
                                            $row['payment_method'],
                                            'Not selected'
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                            <!-- PAYMENT STATUS -->

                            <div class="summary-box">

                                <div class="summary-icon">

                                    <i class="bi bi-shield-check"></i>

                                </div>

                                <div>

                                    <span>
                                        Payment Status
                                    </span>

                                    <strong>
                                        <?= orderText(
                                            $row['payment_status'],
                                            'Not available'
                                        ) ?>
                                    </strong>

                                </div>

                            </div>


                        </div>


                        <!-- =============================================
                             DELIVERY INFORMATION
                        ============================================== -->

                        <div class="delivery-section">


                            <div class="section-heading">

                                <div class="heading-icon">

                                    <i class="bi bi-truck"></i>

                                </div>

                                <div>

                                    <span>
                                        DELIVERY INFORMATION
                                    </span>

                                    <h4>
                                        Shipping & Tracking
                                    </h4>

                                </div>

                            </div>


                            <div class="delivery-grid">


                                <!-- TRACKING NUMBER -->

                                <div class="delivery-item">

                                    <span>
                                        Tracking Number
                                    </span>

                                    <strong>

                                        <?= orderText(
                                            $row['tracking_number'],
                                            'Not assigned'
                                        ) ?>

                                    </strong>

                                </div>


                                <!-- LOCATION -->

                                <div class="delivery-item">

                                    <span>
                                        Current Location
                                    </span>

                                    <strong>

                                        <?= orderText(
                                            $row['current_location'],
                                            'Not available yet'
                                        ) ?>

                                    </strong>

                                </div>


                                <!-- DELIVERY PARTNER -->

                                <div class="delivery-item partner-item">

                                    <span>
                                        Delivery Partner
                                    </span>


                                    <?php if ($partnerName !== ''): ?>

                                        <strong class="partner-name">

                                            <i class="bi bi-person-badge"></i>

                                            <?= e($partnerName) ?>

                                        </strong>


                                        <?php if ($partnerStatus !== ''): ?>

                                            <small
                                                class="partner-status <?= e(
                                                    strtolower(
                                                        preg_replace(
                                                            '/[^a-z0-9_-]/i',
                                                            '-',
                                                            $partnerStatus
                                                        )
                                                    )
                                                ) ?>"
                                            >

                                                <i class="bi bi-circle-fill"></i>

                                                <?= e($partnerStatus) ?>

                                            </small>

                                        <?php endif; ?>


                                        <?php if ($partnerPhone !== ''): ?>

                                            <small class="partner-phone">

                                                <i class="bi bi-telephone"></i>

                                                <?= e($partnerPhone) ?>

                                            </small>

                                        <?php endif; ?>


                                    <?php else: ?>

                                        <strong>
                                            Not assigned
                                        </strong>

                                    <?php endif; ?>

                                </div>


                                <!-- ESTIMATED DELIVERY -->

                                <div class="delivery-item">

                                    <span>
                                        Estimated Delivery
                                    </span>

                                    <strong>

                                        <?= orderDate(
                                            $row['estimated_delivery']
                                            ?? ''
                                        ) ?>

                                    </strong>

                                </div>


                            </div>

                        </div>


                        <!-- =============================================
                             CANCELLATION INFORMATION
                        ============================================== -->

                        <?php if (
                            $cancellationStatus !== ''
                        ): ?>


                            <?php

                            $cancellationClass =
                                strtolower(
                                    trim(
                                        $cancellationStatus
                                    )
                                );

                            ?>


                            <div
                                class="
                                    cancellation-section
                                    <?= e($cancellationClass) ?>
                                "
                            >


                                <div class="cancellation-header">


                                    <div class="cancellation-title">


                                        <span class="cancellation-icon">


                                            <?php if (
                                                $cancellationStatus
                                                === 'Pending'
                                            ): ?>

                                                <i
                                                    class="bi bi-hourglass-split"
                                                ></i>

                                            <?php elseif (
                                                $cancellationStatus
                                                === 'Approved'
                                            ): ?>

                                                <i
                                                    class="bi bi-check-circle-fill"
                                                ></i>

                                            <?php else: ?>

                                                <i
                                                    class="bi bi-x-circle-fill"
                                                ></i>

                                            <?php endif; ?>


                                        </span>


                                        <div>

                                            <span>
                                                CANCELLATION REQUEST
                                            </span>

                                            <h4>


                                                <?php if (
                                                    $cancellationStatus
                                                    === 'Pending'
                                                ): ?>

                                                    Cancellation Pending

                                                <?php elseif (
                                                    $cancellationStatus
                                                    === 'Approved'
                                                ): ?>

                                                    Cancellation Approved

                                                <?php else: ?>

                                                    Cancellation Rejected

                                                <?php endif; ?>


                                            </h4>

                                        </div>

                                    </div>


                                    <span class="cancellation-badge">

                                        <?= e(
                                            $cancellationStatus
                                        ) ?>

                                    </span>


                                </div>


                                <p class="cancellation-message">


                                    <?php if (
                                        $cancellationStatus
                                        === 'Pending'
                                    ): ?>

                                        Your cancellation request is
                                        currently waiting for GlowCare
                                        admin approval.

                                    <?php elseif (
                                        $cancellationStatus
                                        === 'Approved'
                                    ): ?>

                                        Your cancellation request has
                                        been approved by GlowCare.

                                    <?php else: ?>

                                        Your cancellation request was
                                        rejected by GlowCare.

                                    <?php endif; ?>


                                </p>


                                <?php if (
                                    $cancellationDate !== ''
                                ): ?>


                                    <div class="cancellation-date">

                                        <i class="bi bi-clock"></i>

                                        Requested:

                                        <?= e(
                                            $cancellationDate
                                        ) ?>

                                    </div>


                                <?php endif; ?>


                                <?php if (
                                    $cancellationReason !== ''
                                ): ?>


                                    <div class="cancellation-reason">

                                        <strong>
                                            Reason
                                        </strong>

                                        <p>
                                            <?= e(
                                                $cancellationReason
                                            ) ?>
                                        </p>

                                    </div>


                                <?php endif; ?>


                                <?php if (
                                    $cancellationStatus
                                    === 'Rejected'
                                    && $canCancel
                                ): ?>


                                    <button
                                        type="button"
                                        class="cancel-btn open-cancel-modal"
                                        data-order-id="<?= (int) $row['id'] ?>"
                                    >

                                        <i class="bi bi-arrow-repeat"></i>

                                        Request Cancellation Again

                                    </button>


                                <?php endif; ?>


                            </div>


                        <?php endif; ?>


                        <!-- =============================================
                             ORDER ACTIONS
                        ============================================== -->

                        <div class="order-actions">


                            <a
                                href="order_details.php?id=<?= (int) $row['id'] ?>"
                                class="details-btn"
                            >

                                <i class="bi bi-file-earmark-text"></i>

                                View Order Details

                            </a>


                            <?php if (
                                $cancellationStatus
                                === 'Pending'
                            ): ?>


                                <span class="cancel-disabled pending">

                                    <i
                                        class="bi bi-hourglass-split"
                                    ></i>

                                    Waiting for Approval

                                </span>


                            <?php elseif (
                                $cancellationStatus
                                === 'Approved'
                            ): ?>


                                <span class="cancel-disabled approved">

                                    <i
                                        class="bi bi-check-circle-fill"
                                    ></i>

                                    Order Cancelled

                                </span>


                            <?php elseif (
                                $cancellationStatus
                                === 'Rejected'
                                && !$canCancel
                            ): ?>


                                <span class="cancel-disabled rejected">

                                    <i
                                        class="bi bi-x-circle"
                                    ></i>

                                    Cancellation Rejected

                                </span>


                            <?php elseif ($canCancel): ?>


                                <button
                                    type="button"
                                    class="cancel-btn open-cancel-modal"
                                    data-order-id="<?= (int) $row['id'] ?>"
                                >

                                    <i class="bi bi-x-circle"></i>

                                    Request Cancellation

                                </button>


                            <?php elseif (
                                $trackingStatus
                                === 'Processing'
                            ): ?>


                                <span class="cancel-disabled">

                                    <i class="bi bi-lock-fill"></i>

                                    Cancellation Unavailable

                                </span>


                            <?php elseif (
                                $trackingStatus
                                === 'Shipped'
                            ): ?>


                                <span class="cancel-disabled">

                                    <i class="bi bi-truck"></i>

                                    Order Already Shipped

                                </span>


                            <?php elseif (
                                $trackingStatus
                                === 'Out for Delivery'
                            ): ?>


                                <span class="cancel-disabled">

                                    <i class="bi bi-scooter"></i>

                                    Out for Delivery

                                </span>


                            <?php elseif (
                                $trackingStatus
                                === 'Delivered'
                            ): ?>


                                <span class="cancel-disabled delivered">

                                    <i class="bi bi-check-circle"></i>

                                    Order Delivered

                                </span>


                            <?php elseif (
                                $trackingStatus
                                === 'Cancelled'
                            ): ?>


                                <span class="cancel-disabled rejected">

                                    <i
                                        class="bi bi-x-circle-fill"
                                    ></i>

                                    Order Cancelled

                                </span>


                            <?php endif; ?>


                        </div>


                    </article>


                <?php endwhile; ?>


            </div>


        <?php else: ?>


            <!-- =================================================
                 EMPTY ORDERS
            ================================================== -->

            <div class="empty-orders">


                <div class="empty-icon">

                    <i class="bi bi-bag-x"></i>

                </div>


                <span class="empty-label">
                    GLOWCARE ORDERS
                </span>


                <h2>
                    No Orders Yet
                </h2>


                <p>
                    You haven't placed any orders yet.
                    Explore our collection and discover
                    something you'll love.
                </p>


                <a
                    href="products.php"
                    class="shop-now-btn"
                >

                    <i class="bi bi-bag"></i>

                    Start Shopping

                </a>


            </div>


        <?php endif; ?>


    </section>

</main>


<?php include 'includes/footer.php'; ?>


<!-- =========================================================
     CANCELLATION MODAL
========================================================= -->

<div
    class="cancel-modal-overlay"
    id="cancelModal"
>


    <div
        class="cancel-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="cancelModalTitle"
    >


        <button
            type="button"
            class="cancel-modal-close"
            id="closeCancelModal"
            aria-label="Close"
        >

            <i class="bi bi-x-lg"></i>

        </button>


        <div class="cancel-modal-icon">

            <i class="bi bi-exclamation-circle"></i>

        </div>


        <span class="modal-label">
            ORDER CANCELLATION
        </span>


        <h2 id="cancelModalTitle">
            Request Order Cancellation?
        </h2>


        <p>
            Are you sure you want to request cancellation
            for this order?
        </p>


        <div class="cancel-modal-warning">

            <i class="bi bi-info-circle-fill"></i>

            <span>

                Your order will not be cancelled immediately.
                The request will first be reviewed by the
                GlowCare admin.

            </span>

        </div>


        <div class="cancel-modal-actions">


            <button
                type="button"
                class="cancel-keep-btn"
                id="keepOrderBtn"
            >

                Keep My Order

            </button>


            <a
                href="#"
                class="cancel-confirm-btn"
                id="confirmCancelBtn"
            >

                <i class="bi bi-x-circle"></i>

                Request Cancellation

            </a>


        </div>


    </div>

</div>


<!-- =========================================================
     BOOTSTRAP JS
========================================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>


<script>

/* =========================================================
   USER DROPDOWN
========================================================= */

const userBtn =
    document.getElementById('userBtn');

const userDropdown =
    document.getElementById('userDropdown');


if (userBtn && userDropdown) {

    userBtn.addEventListener(
        'click',
        function(event) {

            event.stopPropagation();

            userDropdown.classList.toggle('show');

        }
    );


    document.addEventListener(
        'click',
        function() {

            userDropdown.classList.remove('show');

        }
    );

}


/* =========================================================
   CANCELLATION MODAL
========================================================= */

const cancelModal =
    document.getElementById('cancelModal');

const closeCancelModal =
    document.getElementById('closeCancelModal');

const keepOrderBtn =
    document.getElementById('keepOrderBtn');

const confirmCancelBtn =
    document.getElementById('confirmCancelBtn');


/* =========================================================
   OPEN MODAL
========================================================= */

document.querySelectorAll(
    '.open-cancel-modal'
).forEach(function(button) {


    button.addEventListener(
        'click',
        function() {


            const orderId =
                this.getAttribute(
                    'data-order-id'
                );


            if (
                !cancelModal ||
                !confirmCancelBtn
            ) {

                return;

            }


            confirmCancelBtn.href =
                'cancel_order.php?id=' +
                encodeURIComponent(orderId);


            cancelModal.classList.add(
                'show'
            );


            document.body.classList.add(
                'modal-open-custom'
            );


        }
    );

});


/* =========================================================
   CLOSE MODAL
========================================================= */

function closeCancellationModal()
{

    if (!cancelModal) {

        return;

    }


    cancelModal.classList.remove(
        'show'
    );


    document.body.classList.remove(
        'modal-open-custom'
    );

}


/* =========================================================
   KEEP ORDER
========================================================= */

if (keepOrderBtn) {

    keepOrderBtn.addEventListener(
        'click',
        closeCancellationModal
    );

}


/* =========================================================
   CLOSE BUTTON
========================================================= */

if (closeCancelModal) {

    closeCancelModal.addEventListener(
        'click',
        closeCancellationModal
    );

}


/* =========================================================
   OUTSIDE CLICK
========================================================= */

if (cancelModal) {

    cancelModal.addEventListener(
        'click',
        function(event) {

            if (
                event.target === cancelModal
            ) {

                closeCancellationModal();

            }

        }
    );

}


/* =========================================================
   ESC KEY
========================================================= */

document.addEventListener(
    'keydown',
    function(event) {

        if (
            event.key === 'Escape' &&
            cancelModal &&
            cancelModal.classList.contains('show')
        ) {

            closeCancellationModal();

        }

    }
);

</script>


</body>

</html>
