<?php

session_start();

/* =========================================================
   ADMIN AUTHENTICATION
========================================================= */

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}


/* =========================================================
   PAGE INFORMATION
========================================================= */

$page = "orders";
$pageTitle = "Order Details";


/* =========================================================
   DATABASE
========================================================= */

require_once "../php/db.php";


/* =========================================================
   GET ORDER ID
========================================================= */

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    header("Location: orders.php");
    exit();
}


/* =========================================================
   GET ORDER INFORMATION
========================================================= */

$orderSql = "
    SELECT
        o.*,
        u.name AS customer_name,
        u.email AS customer_email,
        u.phone AS customer_phone,
        s.name AS delivery_partner_name
    FROM orders o
    INNER JOIN users u
        ON o.user_id = u.id
    LEFT JOIN staff s
        ON o.delivery_partner_id = s.id
        AND s.role = 'delivery_partner'
    WHERE o.id = ?
    LIMIT 1
";

$orderStmt = mysqli_prepare($conn, $orderSql);

if (!$orderStmt) {
    die("Order prepare failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($orderStmt, "i", $orderId);
mysqli_stmt_execute($orderStmt);

$orderResult = mysqli_stmt_get_result($orderStmt);
$order = mysqli_fetch_assoc($orderResult);

mysqli_stmt_close($orderStmt);

if (!$order) {
    header("Location: orders.php");
    exit();
}


/* =========================================================
   GET ORDER ITEMS
   VARIANT AWARE
========================================================= */

$itemSql = "
    SELECT
        oi.*,
        p.name AS product_name,
        p.image AS product_image,

        pv.sku AS variant_sku,
        pv.size AS variant_size,
        pv.color AS variant_color,
        pv.price AS variant_price,
        pv.discount AS variant_discount,

        (
            SELECT vi.image
            FROM variant_images vi
            WHERE vi.variant_id = pv.id
            ORDER BY vi.sort_order ASC, vi.id ASC
            LIMIT 1
        ) AS variant_image

    FROM order_items oi

    INNER JOIN products p
        ON oi.product_id = p.id

    LEFT JOIN product_variants pv
        ON oi.variant_id = pv.id
        AND pv.product_id = oi.product_id

    WHERE oi.order_id = ?

    ORDER BY oi.id ASC
";

$itemStmt = mysqli_prepare($conn, $itemSql);

if (!$itemStmt) {
    die("Order items prepare failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($itemStmt, "i", $orderId);
mysqli_stmt_execute($itemStmt);

$itemResult = mysqli_stmt_get_result($itemStmt);

$items = [];

while ($item = mysqli_fetch_assoc($itemResult)) {
    $items[] = $item;
}

mysqli_stmt_close($itemStmt);


/* =========================================================
   TOTAL QUANTITY
========================================================= */

$totalQuantity = 0;

foreach ($items as $item) {
    $totalQuantity += (int)$item['quantity'];
}


/* =========================================================
   STATUS
========================================================= */

$trackingStatus = trim($order['tracking_status'] ?? '');

if ($trackingStatus === '') {
    $trackingStatus = trim($order['status'] ?? 'Order Placed');
}

$paymentStatus = trim($order['payment_status'] ?? '');


/* =========================================================
   HELPER FUNCTIONS
========================================================= */

function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}


function getStatusClass($status)
{
    switch (strtolower(trim($status))) {

        case 'order placed':
            return 'placed';

        case 'processing':
            return 'processing';

        case 'shipped':
            return 'shipped';

        case 'out for delivery':
            return 'delivery';

        case 'delivered':
            return 'delivered';

        case 'cancelled':
            return 'cancelled';

        default:
            return 'placed';
    }
}


/* =========================================================
   HEADER
========================================================= */

include "includes/header.php";

?>

<link rel="stylesheet" href="css/orders.css">

<?php include "includes/sidebar.php"; ?>


<div class="main">

    <?php include "includes/topbar.php"; ?>

    <div class="content">

        <div class="order-details-page">


            <!-- =================================================
                 TOP
            ================================================== -->

            <div class="order-details-top">

                <a
                    href="orders.php"
                    class="back-orders-btn"
                >
                    <i class="bi bi-arrow-left"></i>
                    Back to Orders
                </a>


                <div class="order-number-box">

                    <span>Order</span>

                    <strong>
                        #<?= (int)$order['id']; ?>
                    </strong>

                </div>

            </div>


            <!-- =================================================
                 ORDER INFORMATION
            ================================================== -->

            <div class="order-info-grid">


                <!-- CUSTOMER -->

                <div class="order-info-card">

                    <h3>
                        <i class="bi bi-person-circle"></i>
                        Customer Information
                    </h3>


                    <div class="info-row">

                        <span class="info-label">
                            Name
                        </span>

                        <span class="info-value">
                            <?= e($order['customer_name']); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Email
                        </span>

                        <span class="info-value">
                            <?= e($order['customer_email']); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Phone
                        </span>

                        <span class="info-value">
                            <?= e($order['customer_phone']); ?>
                        </span>

                    </div>

                </div>


                <!-- PAYMENT -->

                <div class="order-info-card">

                    <h3>
                        <i class="bi bi-credit-card"></i>
                        Payment Information
                    </h3>


                    <div class="info-row">

                        <span class="info-label">
                            Method
                        </span>

                        <span class="info-value">
                            <?= e($order['payment_method'] ?? 'N/A'); ?>
                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Status
                        </span>

                        <span class="info-value">

                            <?php if ($paymentStatus === 'Paid'): ?>

                                <span class="detail-payment paid">
                                    <i class="bi bi-check-circle-fill"></i>
                                    Paid
                                </span>

                            <?php elseif ($paymentStatus === 'Pending'): ?>

                                <span class="detail-payment pending">
                                    <i class="bi bi-clock-fill"></i>
                                    Pending
                                </span>

                            <?php elseif ($paymentStatus === 'Failed'): ?>

                                <span class="detail-payment failed">
                                    <i class="bi bi-x-circle-fill"></i>
                                    Failed
                                </span>

                            <?php else: ?>

                                <span class="detail-payment pending">
                                    <i class="bi bi-question-circle-fill"></i>
                                    <?= e($paymentStatus ?: 'Unknown'); ?>
                                </span>

                            <?php endif; ?>

                        </span>

                    </div>


                    <?php if (!empty($order['payment_id'])): ?>

                        <div class="info-row">

                            <span class="info-label">
                                Payment ID
                            </span>

                            <span class="info-value payment-id">
                                <?= e($order['payment_id']); ?>
                            </span>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- DELIVERY -->

                <div class="order-info-card">

                    <h3>
                        <i class="bi bi-truck"></i>
                        Delivery Information
                    </h3>


                    <div class="info-row">

                        <span class="info-label">
                            Delivery Partner
                        </span>

                        <span class="info-value">

                            <?php if (!empty($order['delivery_partner_name'])): ?>

                                <?= e($order['delivery_partner_name']); ?>

                            <?php else: ?>

                                <span class="not-assigned">
                                    Not Assigned
                                </span>

                            <?php endif; ?>

                        </span>

                    </div>


                    <div class="info-row">

                        <span class="info-label">
                            Status
                        </span>

                        <span class="info-value">

                            <?php
                            $statusClass = getStatusClass($trackingStatus);
                            ?>

                            <span class="detail-status <?= e($statusClass); ?>">

                                <?php if ($trackingStatus === 'Order Placed'): ?>

                                    <i class="bi bi-bag-check"></i>

                                <?php elseif ($trackingStatus === 'Processing'): ?>

                                    <i class="bi bi-hourglass-split"></i>

                                <?php elseif ($trackingStatus === 'Shipped'): ?>

                                    <i class="bi bi-box-seam"></i>

                                <?php elseif ($trackingStatus === 'Out for Delivery'): ?>

                                    <i class="bi bi-truck"></i>

                                <?php elseif ($trackingStatus === 'Delivered'): ?>

                                    <i class="bi bi-check-circle-fill"></i>

                                <?php elseif ($trackingStatus === 'Cancelled'): ?>

                                    <i class="bi bi-x-circle-fill"></i>

                                <?php else: ?>

                                    <i class="bi bi-circle"></i>

                                <?php endif; ?>

                                <?= e($trackingStatus); ?>

                            </span>

                        </span>

                    </div>


                    <?php if (!empty($order['tracking_number'])): ?>

                        <div class="info-row">

                            <span class="info-label">
                                Tracking No.
                            </span>

                            <span class="info-value tracking-number">
                                <?= e($order['tracking_number']); ?>
                            </span>

                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <!-- =================================================
                 PURCHASED PRODUCTS
            ================================================== -->

            <div class="order-products-card">


                <div class="order-products-header">

                    <div>

                        <h3>
                            <i class="bi bi-bag-check"></i>
                            Purchased Products
                        </h3>

                        <p>
                            Products included in this order
                        </p>

                    </div>


                    <span class="product-count">

                        <?= count($items); ?>

                        <?= count($items) === 1
                            ? 'Product'
                            : 'Products'; ?>

                    </span>

                </div>


                <div class="order-product-table-wrapper">

                    <table class="order-product-table">

                        <thead>

                            <tr>

                                <th class="product-column">
                                    Product
                                </th>

                                <th class="variant-column">
                                    Variant
                                </th>

                                <th class="quantity-column">
                                    Quantity
                                </th>

                                <th class="price-column">
                                    Price
                                </th>

                                <th class="subtotal-column">
                                    Subtotal
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (count($items) > 0): ?>

                            <?php foreach ($items as $item): ?>

                                <?php

                                $size = trim(
                                    (string)($item['variant_size'] ?? '')
                                );

                                $color = trim(
                                    (string)($item['variant_color'] ?? '')
                                );

                                $sku = trim(
                                    (string)($item['variant_sku'] ?? '')
                                );

                                $variantImage = trim(
                                    (string)($item['variant_image'] ?? '')
                                );

                                $productImage = trim(
                                    (string)($item['product_image'] ?? '')
                                );


                                if ($variantImage !== '') {

                                    $displayImage =
                                        "../uploads/products/" .
                                        $variantImage;

                                } elseif ($productImage !== '') {

                                    $displayImage =
                                        "../images/" .
                                        $productImage;

                                } else {

                                    $displayImage =
                                        "../images/logo.png";
                                }


                                $quantity = (int)($item['quantity'] ?? 0);

                                $price = (float)($item['price'] ?? 0);

                                $subtotal = $price * $quantity;


                                $hasVariant =
                                    $size !== '' ||
                                    $color !== '' ||
                                    $sku !== '';

                                ?>


                                <tr>


                                    <!-- PRODUCT -->

                                    <td
                                        data-label="Product"
                                        class="product-cell"
                                    >

                                        <div class="admin-product-info">

                                            <img
                                                src="<?= e($displayImage); ?>"
                                                alt="<?= e($item['product_name']); ?>"
                                                class="admin-product-image"
                                                onerror="this.onerror=null;this.src='../images/logo.png';"
                                            >


                                            <div class="product-text">

                                                <div class="admin-product-name">
                                                    <?= e($item['product_name']); ?>
                                                </div>


                                                <?php if (!empty($item['variant_id'])): ?>

                                                    <span class="variant-selected">
                                                        Variant selected
                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                    </td>


                                    <!-- VARIANT -->

                                    <td
                                        data-label="Variant"
                                        class="variant-cell"
                                    >

                                        <?php if ($hasVariant): ?>

                                            <div class="variant-details-box">

                                                <?php if ($size !== ''): ?>

                                                    <span class="variant-line">

                                                        <strong>
                                                            Size:
                                                        </strong>

                                                        <?= e($size); ?>

                                                    </span>

                                                <?php endif; ?>


                                                <?php if ($color !== ''): ?>

                                                    <span class="variant-line">

                                                        <strong>
                                                            Color:
                                                        </strong>

                                                        <?= e($color); ?>

                                                    </span>

                                                <?php endif; ?>


                                                <?php if ($sku !== ''): ?>

                                                    <span class="variant-line">

                                                        <strong>
                                                            SKU:
                                                        </strong>

                                                        <?= e($sku); ?>

                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                        <?php else: ?>

                                            <span class="standard-variant">
                                                Standard Product
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- QUANTITY -->

                                    <td
                                        data-label="Quantity"
                                        class="quantity-cell"
                                    >

                                        <span class="quantity-value">
                                            <?= $quantity; ?>
                                        </span>

                                    </td>


                                    <!-- PRICE -->

                                    <td
                                        data-label="Price"
                                        class="price-cell"
                                    >

                                        <span class="item-price">
                                            Rs. <?= number_format($price, 2); ?>
                                        </span>

                                    </td>


                                    <!-- SUBTOTAL -->

                                    <td
                                        data-label="Subtotal"
                                        class="subtotal-cell"
                                    >

                                        <span class="item-subtotal">
                                            Rs. <?= number_format($subtotal, 2); ?>
                                        </span>

                                    </td>

                                </tr>


                            <?php endforeach; ?>


                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="5"
                                    class="empty-products"
                                >

                                    <i class="bi bi-bag-x"></i>

                                    <span>
                                        No products found for this order.
                                    </span>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- =================================================
                     ORDER SUMMARY
                ================================================== -->

                <div class="order-summary-container">

                    <div class="order-summary-box">


                        <div class="summary-row">

                            <span>
                                Total Products
                            </span>

                            <strong>
                                <?= count($items); ?>
                            </strong>

                        </div>


                        <div class="summary-row">

                            <span>
                                Total Quantity
                            </span>

                            <strong>
                                <?= $totalQuantity; ?>
                            </strong>

                        </div>


                        <div class="summary-row total">

                            <span>
                                Order Total
                            </span>

                            <strong>
                                Rs.
                                <?= number_format(
                                    (float)($order['total'] ?? 0),
                                    2
                                ); ?>
                            </strong>

                        </div>


                    </div>

                </div>

            </div>


            <!-- =================================================
                 ACTIONS
            ================================================== -->

            <div class="order-actions">


                <a
                    href="track_order_admin.php?id=<?= (int)$order['id']; ?>"
                    class="order-action-btn track-btn"
                >
                    <i class="bi bi-truck"></i>
                    View Tracking
                </a>


                <a
                    href="assign_delivery.php?order_id=<?= (int)$order['id']; ?>"
                    class="order-action-btn assign-btn"
                >
                    <i class="bi bi-person-plus"></i>
                    Assign Delivery
                </a>


                <a
                    href="invoice.php?id=<?= (int)$order['id']; ?>"
                    class="order-action-btn invoice-btn"
                >
                    <i class="bi bi-receipt"></i>
                    View Invoice
                </a>


                <?php if ($paymentStatus === 'Pending'): ?>

                    <a
                        href="mark_paid.php?id=<?= (int)$order['id']; ?>"
                        class="order-action-btn paid-btn"
                        onclick="return confirm('Mark this order as paid?');"
                    >
                        <i class="bi bi-check-circle"></i>
                        Mark Paid
                    </a>

                <?php else: ?>

                    <span class="order-action-btn paid-btn already-paid">

                        <i class="bi bi-check-circle-fill"></i>

                        <?= e($paymentStatus ?: 'Paid'); ?>

                    </span>

                <?php endif; ?>


            </div>


        </div>

    </div>

</div>


<?php include "includes/footer.php"; ?>