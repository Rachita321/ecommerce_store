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
   ORDER ID
========================================================= */

$order_id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$order_id) {
    header("Location: customers.php");
    exit();
}


/* =========================================================
   HELPER
========================================================= */

function escapeValue($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function formatDateValue($value, $withTime = false): string
{
    if (empty($value)) {
        return "Not available";
    }

    $timestamp = strtotime((string)$value);

    if ($timestamp === false) {
        return "Not available";
    }

    return date(
        $withTime
            ? "F d, Y g:i A"
            : "F d, Y",
        $timestamp
    );
}


/* =========================================================
   GET ORDER
========================================================= */

$order_sql = "
    SELECT
        o.*,

        u.name AS customer_name,
        u.email AS customer_email,
        u.phone AS customer_phone,
        u.profile_image AS customer_profile_image,

        s.name AS delivery_partner_name,
        s.email AS delivery_partner_email,
        s.phone AS delivery_partner_phone,
        s.profile_image AS delivery_partner_image,
        s.status AS delivery_partner_status

    FROM orders o

    LEFT JOIN users u
        ON o.user_id = u.id

    LEFT JOIN staff s
        ON o.delivery_partner_id = s.id
        AND s.role = 'delivery_partner'

    WHERE o.id = ?

    LIMIT 1
";


$order_stmt = mysqli_prepare(
    $conn,
    $order_sql
);

if (!$order_stmt) {
    die(
        "Database error: " .
        mysqli_error($conn)
    );
}


mysqli_stmt_bind_param(
    $order_stmt,
    "i",
    $order_id
);


if (!mysqli_stmt_execute($order_stmt)) {
    die(
        "Database error: " .
        mysqli_stmt_error($order_stmt)
    );
}


$order_result = mysqli_stmt_get_result(
    $order_stmt
);

$order = mysqli_fetch_assoc(
    $order_result
);

mysqli_stmt_close($order_stmt);


/* =========================================================
   ORDER NOT FOUND
========================================================= */

if (!$order) {
    die("Order not found.");
}


/* =========================================================
   CUSTOMER PROFILE IMAGE
========================================================= */

$customer_photo = basename(
    trim(
        (string)(
            $order['customer_profile_image'] ?? ''
        )
    )
);

$customer_image = "../images/default-user.png";

if ($customer_photo !== '') {

    $customer_file =
        __DIR__ .
        "/../uploads/" .
        $customer_photo;

    if (
        file_exists($customer_file) &&
        is_file($customer_file)
    ) {

        $customer_image =
            "../uploads/" .
            rawurlencode($customer_photo);
    }
}


/* =========================================================
   DELIVERY PARTNER IMAGE
========================================================= */

$partner_photo = basename(
    trim(
        (string)(
            $order['delivery_partner_image'] ?? ''
        )
    )
);

$partner_image = "../images/default-user.png";

if ($partner_photo !== '') {

    /*
       Change this path only if your staff upload
       folder is different.
    */

    $partner_file =
        __DIR__ .
        "/../uploads/staff/" .
        $partner_photo;

    if (
        file_exists($partner_file) &&
        is_file($partner_file)
    ) {

        $partner_image =
            "../uploads/staff/" .
            rawurlencode($partner_photo);
    }
}


/* =========================================================
   GET ORDER ITEMS
========================================================= */

$items_sql = "
    SELECT
        oi.id,
        oi.quantity,
        oi.price,

        p.name,
        p.image

    FROM order_items oi

    LEFT JOIN products p
        ON oi.product_id = p.id

    WHERE oi.order_id = ?

    ORDER BY oi.id ASC
";


$items_stmt = mysqli_prepare(
    $conn,
    $items_sql
);

if (!$items_stmt) {
    die(
        "Order items database error: " .
        mysqli_error($conn)
    );
}


mysqli_stmt_bind_param(
    $items_stmt,
    "i",
    $order_id
);

mysqli_stmt_execute(
    $items_stmt
);

$items = mysqli_stmt_get_result(
    $items_stmt
);


/* =========================================================
   GET TRACKING HISTORY
========================================================= */

$tracking_sql = "
    SELECT
        status,
        location,
        note,
        created_at

    FROM tracking_history

    WHERE order_id = ?

    ORDER BY created_at ASC
";


$tracking_stmt = mysqli_prepare(
    $conn,
    $tracking_sql
);

$tracking = false;

if ($tracking_stmt) {

    mysqli_stmt_bind_param(
        $tracking_stmt,
        "i",
        $order_id
    );

    mysqli_stmt_execute(
        $tracking_stmt
    );

    $tracking = mysqli_stmt_get_result(
        $tracking_stmt
    );
}


/* =========================================================
   STATUS
========================================================= */

$current_status = trim(
    (string)(
        $order['tracking_status']
        ?? $order['status']
        ?? 'Pending'
    )
);


/* =========================================================
   ORDER DATE
========================================================= */

$order_date =
    $order['order_date']
    ?? $order['created_at']
    ?? null;


/* =========================================================
   DELIVERY PARTNER
========================================================= */

$has_delivery_partner =
    !empty(
        $order['delivery_partner_name']
    );


/* =========================================================
   CUSTOMER ID
========================================================= */

$customer_id =
    (int)(
        $order['user_id'] ?? 0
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

<title>
    Order Details | GlowCare Staff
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


.back:hover,
.logout:hover {
    text-decoration: underline;
}


/* =================================================
   CONTAINER
================================================= */

.container {

    max-width: 1150px;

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


.card-title {

    display: flex;

    align-items: center;

    gap: 10px;

    margin:
        0 0 20px;

    color: #1b5e20;

    font-size: 20px;
}


.card-title i {
    font-size: 21px;
}


/* =================================================
   CUSTOMER
================================================= */

.customer-header {

    display: flex;

    align-items: center;

    gap: 20px;

    margin-bottom: 25px;
}


.customer-image {

    width: 95px;

    height: 95px;

    border-radius: 50%;

    object-fit: cover;

    border:
        4px solid #e8f5e9;

    background: #e8f5e9;
}


.customer-info h2 {

    margin:
        0 0 7px;

    color: #1b5e20;

    font-size: 24px;
}


.customer-info p {

    margin: 5px 0;

    color: #607d8b;
}


/* =================================================
   GRID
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

    color: #90a4ae;

    font-size: 12px;

    margin-bottom: 6px;
}


.info-box strong {

    color: #37474f;

    font-size: 15px;

    word-break: break-word;
}


/* =================================================
   STATUS
================================================= */

.status {

    display: inline-block;

    padding: 7px 12px;

    border-radius: 20px;

    background: #e8f5e9;

    color: #2e7d32;

    font-size: 12px;

    font-weight: 700;
}


/* =================================================
   DELIVERY PARTNER
================================================= */

.partner {

    display: flex;

    align-items: center;

    gap: 20px;

    background: #f8fbf8;

    border:
        1px solid #e1e8e2;

    border-radius: 12px;

    padding: 20px;
}


.partner-image {

    width: 85px;

    height: 85px;

    border-radius: 50%;

    object-fit: cover;

    border:
        3px solid #c8e6c9;

    background: #e8f5e9;
}


.partner-info h3 {

    margin:
        0 0 8px;

    color: #1b5e20;

    font-size: 21px;
}


.partner-info p {

    margin: 5px 0;

    color: #607d8b;
}


.no-partner {

    padding: 20px;

    background: #fff8e1;

    color: #795548;

    border-radius: 10px;

    border:
        1px solid #ffecb3;
}


/* =================================================
   TRACKING
================================================= */

.timeline {

    position: relative;

    padding-left: 30px;
}


.timeline::before {

    content: "";

    position: absolute;

    left: 8px;

    top: 5px;

    bottom: 5px;

    width: 2px;

    background: #c8e6c9;
}


.timeline-item {

    position: relative;

    margin-bottom: 25px;
}


.timeline-dot {

    position: absolute;

    left: -28px;

    top: 4px;

    width: 14px;

    height: 14px;

    border-radius: 50%;

    background: #2e7d32;

    border:
        3px solid #e8f5e9;
}


.timeline-content {

    background: #f8fbf8;

    border:
        1px solid #e1e8e2;

    border-radius: 10px;

    padding: 15px;
}


.timeline-content h3 {

    margin:
        0 0 8px;

    color: #1b5e20;

    font-size: 16px;
}


.timeline-content p {

    margin: 5px 0;

    color: #607d8b;

    font-size: 14px;
}


.timeline-content small {

    color: #90a4ae;
}


.tracking-note {

    background: #ffffff;

    padding: 8px;

    border-radius: 6px;
}


/* =================================================
   PRODUCTS
================================================= */

.product-list {

    display: flex;

    flex-direction: column;

    gap: 12px;
}


.product {

    display: flex;

    align-items: center;

    gap: 18px;

    padding: 15px;

    border:
        1px solid #e1e8e2;

    border-radius: 10px;

    background: #fafdfb;
}


.product-image {

    width: 75px;

    height: 75px;

    border-radius: 10px;

    object-fit: cover;

    background: #e8f5e9;

    border:
        1px solid #dce9de;
}


.product-info {

    flex: 1;
}


.product-info h3 {

    margin:
        0 0 8px;

    color: #1b5e20;

    font-size: 17px;
}


.product-details {

    display: flex;

    gap: 25px;

    flex-wrap: wrap;

    color: #607d8b;

    font-size: 14px;
}


.product-details strong {

    color: #37474f;
}


/* =================================================
   TOTAL
================================================= */

.total-box {

    display: flex;

    justify-content: space-between;

    align-items: center;

    background: #e8f5e9;

    border:
        1px solid #c8e6c9;

    border-radius: 12px;

    padding: 20px 25px;

    margin-bottom: 25px;
}


.total-box span {

    color: #2e7d32;

    font-weight: 700;

    font-size: 16px;
}


.total-box strong {

    color: #1b5e20;

    font-size: 24px;
}


/* =================================================
   BUTTONS
================================================= */

.actions {

    display: flex;

    gap: 12px;

    flex-wrap: wrap;

    margin-bottom: 25px;
}


.btn {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    padding: 11px 16px;

    border-radius: 8px;

    text-decoration: none;

    font-size: 14px;

    font-weight: 700;

    transition: 0.2s;
}


.btn-green {

    background: #2e7d32;

    color: #ffffff;
}


.btn-green:hover {
    background: #1b5e20;
}


.btn-light {

    background: #e8f5e9;

    color: #2e7d32;
}


.btn-light:hover {
    background: #c8e6c9;
}


.btn-dark {

    background: #37474f;

    color: #ffffff;
}


.btn-dark:hover {
    background: #263238;
}


/* =================================================
   EMPTY
================================================= */

.empty {

    text-align: center;

    padding: 30px;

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

        flex-wrap: wrap;

        gap: 12px;
    }


    .container {

        padding: 25px 15px;
    }


    .info-grid {

        grid-template-columns: 1fr;
    }


    .customer-header,
    .partner {

        align-items: flex-start;

        flex-direction: column;
    }


    .product {

        align-items: flex-start;
    }


    .product-details {

        flex-direction: column;

        gap: 5px;
    }


    .total-box {

        gap: 10px;

        align-items: flex-start;

        flex-direction: column;
    }

}

</style>

</head>


<body>


<!-- =================================================
     TOPBAR
================================================== -->

<div class="topbar">


    <div class="brand">

        <i class="bi bi-leaf"></i>

        GlowCare Staff

    </div>


    <div class="top-actions">

        <a
            href="customer_details.php?id=<?= $customer_id; ?>"
            class="back"
        >

            <i class="bi bi-arrow-left"></i>

            Customer Details

        </a>


        <a
            href="customers.php"
            class="back"
        >

            <i class="bi bi-people"></i>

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


<!-- =================================================
     MAIN
================================================== -->

<div class="container">


    <!-- PAGE TITLE -->

    <div class="page-title">

        <h1>

            <i class="bi bi-box-seam"></i>

            Order Details

        </h1>

        <p>
            View complete order, customer, delivery,
            tracking and product information.
        </p>

    </div>


    <!-- =================================================
         ACTIONS
    ================================================== -->

    <div class="actions">

        <a
            href="customer_details.php?id=<?= $customer_id; ?>"
            class="btn btn-light"
        >

            <i class="bi bi-arrow-left"></i>

            Back to Customer

        </a>


        <a
            href="orders.php"
            class="btn btn-dark"
        >

            <i class="bi bi-box-seam"></i>

            All Orders

        </a>

    </div>


    <!-- =================================================
         CUSTOMER INFORMATION
    ================================================== -->

    <div class="card">


        <h2 class="card-title">

            <i class="bi bi-person-circle"></i>

            Customer Information

        </h2>


        <div class="customer-header">


            <img
                src="<?= escapeValue($customer_image); ?>"
                alt="<?= escapeValue(
                    $order['customer_name']
                    ?? 'Customer'
                ); ?>'s profile picture"
                class="customer-image"
                onerror="
                    this.onerror=null;
                    this.src='../images/default-user.png';
                "
            >


            <div class="customer-info">

                <h2>

                    <?= escapeValue(
                        $order['customer_name']
                        ?? 'Unknown Customer'
                    ); ?>

                </h2>


                <p>

                    <i class="bi bi-envelope"></i>

                    <?= escapeValue(
                        $order['customer_email']
                        ?? '-'
                    ); ?>

                </p>


                <p>

                    <i class="bi bi-telephone"></i>

                    <?= escapeValue(
                        $order['customer_phone']
                        ?? '-'
                    ); ?>

                </p>

            </div>

        </div>


        <div class="info-grid">


            <div class="info-box">

                <span>
                    Customer ID
                </span>

                <strong>

                    #<?= $customer_id; ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Order Number
                </span>

                <strong>

                    #

                    <?= escapeValue(
                        $order['order_number']
                        ?: $order['id']
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Phone
                </span>

                <strong>

                    <?= escapeValue(
                        $order['phone']
                        ?? $order['customer_phone']
                        ?? '-'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Email
                </span>

                <strong>

                    <?= escapeValue(
                        $order['customer_email']
                        ?? '-'
                    ); ?>

                </strong>

            </div>

        </div>

    </div>


    <!-- =================================================
         ORDER INFORMATION
    ================================================== -->

    <div class="card">


        <h2 class="card-title">

            <i class="bi bi-receipt"></i>

            Order Information

        </h2>


        <div class="info-grid">


            <div class="info-box">

                <span>
                    Order ID
                </span>

                <strong>
                    #<?= (int)$order['id']; ?>
                </strong>

            </div>


            <div class="info-box">

                <span>
                    Order Number
                </span>

                <strong>

                    #

                    <?= escapeValue(
                        $order['order_number']
                        ?: $order['id']
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Order Date
                </span>

                <strong>

                    <?= formatDateValue(
                        $order_date
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Status
                </span>

                <strong>

                    <span class="status">

                        <?= escapeValue(
                            $current_status
                        ); ?>

                    </span>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Payment Method
                </span>

                <strong>

                    <?= escapeValue(
                        $order['payment_method']
                        ?? 'Not selected'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Payment Status
                </span>

                <strong>

                    <?= escapeValue(
                        $order['payment_status']
                        ?? 'Not selected'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Tracking Number
                </span>

                <strong>

                    <?= escapeValue(
                        $order['tracking_number']
                        ?? 'Not assigned'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Current Location
                </span>

                <strong>

                    <?= escapeValue(
                        $order['current_location']
                        ?? 'Not available'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Estimated Delivery
                </span>

                <strong>

                    <?= formatDateValue(
                        $order['estimated_delivery']
                        ?? ''
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Total
                </span>

                <strong>

                    Rs.

                    <?= number_format(
                        (float)(
                            $order['total']
                            ?? 0
                        ),
                        2
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Address
                </span>

                <strong>

                    <?= escapeValue(
                        $order['address']
                        ?? 'Not available'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    City
                </span>

                <strong>

                    <?= escapeValue(
                        $order['city']
                        ?? 'Not available'
                    ); ?>

                </strong>

            </div>


            <div class="info-box">

                <span>
                    Province
                </span>

                <strong>

                    <?= escapeValue(
                        $order['province']
                        ?? 'Not available'
                    ); ?>

                </strong>

            </div>

        </div>

    </div>


    <!-- =================================================
         DELIVERY PARTNER
    ================================================== -->

    <div class="card">


        <h2 class="card-title">

            <i class="bi bi-truck"></i>

            Delivery Partner

        </h2>


        <?php if ($has_delivery_partner): ?>


            <div class="partner">


                <img
                    src="<?= escapeValue(
                        $partner_image
                    ); ?>"
                    alt="Delivery Partner"
                    class="partner-image"
                    onerror="
                        this.onerror=null;
                        this.src='../images/default-user.png';
                    "
                >


                <div class="partner-info">

                    <h3>

                        <?= escapeValue(
                            $order[
                                'delivery_partner_name'
                            ]
                        ); ?>

                    </h3>


                    <?php if (
                        !empty(
                            $order[
                                'delivery_partner_phone'
                            ]
                        )
                    ): ?>

                        <p>

                            <i class="bi bi-telephone"></i>

                            <?= escapeValue(
                                $order[
                                    'delivery_partner_phone'
                                ]
                            ); ?>

                        </p>

                    <?php endif; ?>


                    <?php if (
                        !empty(
                            $order[
                                'delivery_partner_email'
                            ]
                        )
                    ): ?>

                        <p>

                            <i class="bi bi-envelope"></i>

                            <?= escapeValue(
                                $order[
                                    'delivery_partner_email'
                                ]
                            ); ?>

                        </p>

                    <?php endif; ?>


                    <p>

                        <strong>
                            Status:
                        </strong>

                        <?= escapeValue(
                            $order[
                                'delivery_partner_status'
                            ]
                            ?? 'Active'
                        ); ?>

                    </p>

                </div>

            </div>


        <?php else: ?>


            <div class="no-partner">

                <i class="bi bi-info-circle"></i>

                No delivery partner has been assigned
                to this order yet.

            </div>


        <?php endif; ?>

    </div>


    <!-- =================================================
         TRACKING HISTORY
    ================================================== -->

    <div class="card">


        <h2 class="card-title">

            <i class="bi bi-geo-alt"></i>

            Tracking History

        </h2>


        <?php if (
            $tracking &&
            mysqli_num_rows($tracking) > 0
        ): ?>


            <div class="timeline">


                <?php while (
                    $track =
                    mysqli_fetch_assoc($tracking)
                ): ?>


                    <div class="timeline-item">


                        <div class="timeline-dot"></div>


                        <div class="timeline-content">


                            <h3>

                                <?= escapeValue(
                                    $track['status']
                                    ?? 'Status Update'
                                ); ?>

                            </h3>


                            <p>

                                <i class="bi bi-geo-alt"></i>

                                <?= escapeValue(
                                    $track['location']
                                    ?? 'Location not provided'
                                ); ?>

                            </p>


                            <?php if (
                                !empty(
                                    trim(
                                        (string)(
                                            $track['note']
                                            ?? ''
                                        )
                                    )
                                )
                            ): ?>

                                <p class="tracking-note">

                                    <?= escapeValue(
                                        $track['note']
                                    ); ?>

                                </p>

                            <?php endif; ?>


                            <small>

                                <i class="bi bi-clock"></i>

                                <?= formatDateValue(
                                    $track['created_at']
                                    ?? '',
                                    true
                                ); ?>

                            </small>

                        </div>

                    </div>


                <?php endwhile; ?>


            </div>


        <?php else: ?>


            <div class="empty">

                <i class="bi bi-clock-history"></i>

                <p>
                    No tracking updates have been recorded
                    for this order yet.
                </p>

            </div>


        <?php endif; ?>

    </div>


    <!-- =================================================
         PRODUCTS
    ================================================== -->

    <div class="card">


        <h2 class="card-title">

            <i class="bi bi-bag-heart"></i>

            Ordered Products

        </h2>


        <?php if (
            $items &&
            mysqli_num_rows($items) > 0
        ): ?>


            <div class="product-list">


                <?php while (
                    $item =
                    mysqli_fetch_assoc($items)
                ): ?>


                    <?php

                    $product_photo =
                        basename(
                            trim(
                                (string)(
                                    $item['image']
                                    ?? ''
                                )
                            )
                        );

                    $product_image =
                        "../images/default-product.png";

                    if ($product_photo !== '') {

                        $product_file =
                            __DIR__ .
                            "/../images/" .
                            $product_photo;

                        if (
                            file_exists($product_file) &&
                            is_file($product_file)
                        ) {

                            $product_image =
                                "../images/" .
                                rawurlencode(
                                    $product_photo
                                );
                        }
                    }

                    ?>


                    <div class="product">


                        <img
                            src="<?= escapeValue(
                                $product_image
                            ); ?>"
                            alt="<?= escapeValue(
                                $item['name']
                                ?? 'Product'
                            ); ?>"
                            class="product-image"
                            onerror="
                                this.onerror=null;
                                this.src='../images/default-product.png';
                            "
                        >


                        <div class="product-info">


                            <h3>

                                <?= escapeValue(
                                    $item['name']
                                    ?? 'Product'
                                ); ?>

                            </h3>


                            <div class="product-details">


                                <span>

                                    Quantity:

                                    <strong>

                                        <?= (int)(
                                            $item['quantity']
                                            ?? 0
                                        ); ?>

                                    </strong>

                                </span>


                                <span>

                                    Price:

                                    <strong>

                                        Rs.

                                        <?= number_format(
                                            (float)(
                                                $item['price']
                                                ?? 0
                                            ),
                                            2
                                        ); ?>

                                    </strong>

                                </span>


                                <span>

                                    Subtotal:

                                    <strong>

                                        Rs.

                                        <?= number_format(
                                            (
                                                (float)(
                                                    $item['price']
                                                    ?? 0
                                                )
                                                *
                                                (int)(
                                                    $item['quantity']
                                                    ?? 0
                                                )
                                            ),
                                            2
                                        ); ?>

                                    </strong>

                                </span>


                            </div>

                        </div>

                    </div>


                <?php endwhile; ?>


            </div>


        <?php else: ?>


            <div class="empty">

                <i class="bi bi-box"></i>

                <p>
                    No products were found for this order.
                </p>

            </div>


        <?php endif; ?>

    </div>


    <!-- =================================================
         TOTAL
    ================================================== -->

    <div class="total-box">

        <span>
            ORDER TOTAL
        </span>

        <strong>

            Rs.

            <?= number_format(
                (float)(
                    $order['total']
                    ?? 0
                ),
                2
            ); ?>

        </strong>

    </div>


    <!-- =================================================
         BOTTOM ACTIONS
    ================================================== -->

    <div class="actions">


        <a
            href="customer_details.php?id=<?= $customer_id; ?>"
            class="btn btn-green"
        >

            <i class="bi bi-person-vcard"></i>

            Back to Customer

        </a>


        <a
            href="orders.php"
            class="btn btn-dark"
        >

            <i class="bi bi-box-seam"></i>

            All Orders

        </a>

    </div>


</div>


</body>

</html>