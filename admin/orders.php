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
$pageTitle = "Orders";


/* =========================================================
   DATABASE
========================================================= */

require_once "../php/db.php";


/* =========================================================
   SEARCH
========================================================= */

$search = isset($_GET['search'])
    ? trim($_GET['search'])
    : "";


/* =========================================================
   BASE QUERY
   Variant information comes from product_variants
   using order_items.variant_id
========================================================= */

$sql = "
    SELECT
        o.id AS order_id,
        u.name AS customer_name,

        p.name AS product_name,
        p.image AS product_image,

        oi.quantity,
        oi.price,
        oi.variant_id,

        pv.size AS variant_size,
        pv.color AS variant_color,
        pv.sku AS variant_sku,

        o.total,
        o.status,
        o.payment_method,
        o.payment_status,

        o.tracking_status,
        o.delivery_partner_id,
        s.name AS delivery_partner_name

    FROM orders o

    INNER JOIN users u
        ON o.user_id = u.id

    INNER JOIN order_items oi
        ON o.id = oi.order_id

    INNER JOIN products p
        ON oi.product_id = p.id

    LEFT JOIN product_variants pv
        ON oi.variant_id = pv.id
        AND pv.product_id = oi.product_id

    LEFT JOIN staff s
        ON o.delivery_partner_id = s.id
        AND s.role = 'delivery_partner'
";


/* =========================================================
   SEARCH CONDITIONS
========================================================= */

if ($search !== "") {

    $searchEscaped = $conn->real_escape_string($search);

    $sql .= "
        WHERE
            CAST(o.id AS CHAR) LIKE '%$searchEscaped%'
            OR u.name LIKE '%$searchEscaped%'
            OR p.name LIKE '%$searchEscaped%'
            OR pv.size LIKE '%$searchEscaped%'
            OR pv.color LIKE '%$searchEscaped%'
            OR pv.sku LIKE '%$searchEscaped%'
            OR o.status LIKE '%$searchEscaped%'
            OR o.payment_method LIKE '%$searchEscaped%'
            OR o.payment_status LIKE '%$searchEscaped%'
            OR o.tracking_status LIKE '%$searchEscaped%'
            OR s.name LIKE '%$searchEscaped%'
    ";
}


/* =========================================================
   ORDERING
========================================================= */

$sql .= "
    ORDER BY
        o.id DESC,
        oi.id ASC
";


/* =========================================================
   RUN QUERY
========================================================= */

$result = $conn->query($sql);

if (!$result) {
    die("Order query failed: " . $conn->error);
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

        <div class="orders-page">

            <!-- =================================================
                 PAGE HEADER
            ================================================== -->

            <div class="page-header">

                <div class="page-header-text">

                    <h1>
                        <i class="bi bi-bag-check-fill"></i>
                        Orders
                    </h1>

                    <p>
                        Manage customer orders and track their status.
                    </p>

                </div>

            </div>


            <!-- =================================================
                 SEARCH
            ================================================== -->

            <div class="order-search">

                <form
                    method="GET"
                    action="orders.php"
                    class="search-form"
                >

                    <div class="search-input-wrapper">

                        <i class="bi bi-search"></i>

                        <input
                            type="text"
                            name="search"
                            class="search-input"
                            placeholder="Search orders, customers, products, variants..."
                            value="<?= htmlspecialchars(
                                $search,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                        >

                    </div>


                    <button
                        type="submit"
                        class="search-btn"
                    >
                        <i class="bi bi-search"></i>
                        Search
                    </button>


                    <?php if ($search !== ""): ?>

                        <a
                            href="orders.php"
                            class="clear-btn"
                        >
                            <i class="bi bi-x-circle"></i>
                            Clear
                        </a>

                    <?php endif; ?>

                </form>


                <?php if ($search !== ""): ?>

                    <div class="search-result">

                        <i class="bi bi-funnel-fill"></i>

                        Search results for:

                        <strong>
                            "<?= htmlspecialchars(
                                $search,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                        </strong>

                    </div>

                <?php endif; ?>

            </div>


            <!-- =================================================
                 TABLE CARD
            ================================================== -->

            <div class="table-card">

                <?php if ($result && $result->num_rows > 0): ?>

                    <div class="orders-table-wrapper">

                        <table class="orders-table">

                            <thead>

                                <tr>

                                    <th class="col-order">
                                        Order
                                    </th>

                                    <th class="col-customer">
                                        Customer
                                    </th>

                                    <th class="col-product">
                                        Product
                                    </th>

                                    <th class="col-variant">
                                        Variant
                                    </th>

                                    <th class="col-qty">
                                        Qty
                                    </th>

                                    <th class="col-total">
                                        Total
                                    </th>

                                    <th class="col-status">
                                        Status
                                    </th>

                                    <th class="col-payment">
                                        Payment
                                    </th>

                                    <th class="col-action">
                                        Action
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php while ($row = $result->fetch_assoc()): ?>

                                    <?php

                                    /* =====================================
                                       STATUS
                                    ===================================== */

                                    $status = trim(
                                        $row['status'] ?? 'Order Placed'
                                    );

                                    $statusClass = strtolower($status);

                                    $statusClass = str_replace(
                                        [' ', '_'],
                                        '-',
                                        $statusClass
                                    );


                                    /* =====================================
                                       PAYMENT STATUS
                                    ===================================== */

                                    $paymentStatus = trim(
                                        $row['payment_status'] ?? 'Pending'
                                    );

                                    $paymentStatusClass = strtolower(
                                        $paymentStatus
                                    );

                                    $paymentStatusClass = str_replace(
                                        [' ', '_'],
                                        '-',
                                        $paymentStatusClass
                                    );


                                    /* =====================================
                                       PRODUCT IMAGE
                                    ===================================== */

                                    $productImage = !empty(
                                        $row['product_image']
                                    )
                                        ? "../images/" . $row['product_image']
                                        : "../images/default-product.jpg";


                                    /* =====================================
                                       VARIANT
                                    ===================================== */

                                    $variantSize = trim(
                                        (string)($row['variant_size'] ?? '')
                                    );

                                    $variantColor = trim(
                                        (string)($row['variant_color'] ?? '')
                                    );

                                    $variantSku = trim(
                                        (string)($row['variant_sku'] ?? '')
                                    );

                                    $hasVariant =
                                        !empty($row['variant_id']) &&
                                        (
                                            $variantSize !== '' ||
                                            $variantColor !== '' ||
                                            $variantSku !== ''
                                        );

                                    ?>


                                    <tr>

                                        <!-- =================================
                                             ORDER
                                        ================================== -->

                                        <td
                                            data-label="Order"
                                            class="order-cell"
                                        >

                                            <span class="order-id">
                                                #<?= (int)$row['order_id']; ?>
                                            </span>

                                        </td>


                                        <!-- =================================
                                             CUSTOMER
                                        ================================== -->

                                        <td
                                            data-label="Customer"
                                            class="customer-cell"
                                        >

                                            <div class="customer-info">

                                                <span class="customer-icon">
                                                    <i class="bi bi-person-fill"></i>
                                                </span>

                                                <span class="customer-name">

                                                    <?= htmlspecialchars(
                                                        $row['customer_name'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>

                                                </span>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             PRODUCT
                                        ================================== -->

                                        <td
                                            data-label="Product"
                                            class="product-cell"
                                        >

                                            <div class="product-info">

                                                <img
                                                    src="<?= htmlspecialchars(
                                                        $productImage,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>"
                                                    alt="<?= htmlspecialchars(
                                                        $row['product_name'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>"
                                                    class="product-image"
                                                    onerror="this.src='../images/default-product.jpg';"
                                                >

                                                <span class="product-name">

                                                    <?= htmlspecialchars(
                                                        $row['product_name'],
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>

                                                </span>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             VARIANT
                                        ================================== -->

                                        <td
                                            data-label="Variant"
                                            class="variant-cell"
                                        >

                                            <?php if ($hasVariant): ?>

                                                <div class="variant-info">

                                                    <?php if ($variantSize !== ''): ?>

                                                        <span class="variant-detail">
                                                            <strong>Size:</strong>
                                                            <?= htmlspecialchars(
                                                                $variantSize,
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ); ?>
                                                        </span>

                                                    <?php endif; ?>


                                                    <?php if ($variantColor !== ''): ?>

                                                        <span class="variant-detail">
                                                            <strong>Color:</strong>
                                                            <?= htmlspecialchars(
                                                                $variantColor,
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ); ?>
                                                        </span>

                                                    <?php endif; ?>


                                                    <?php if ($variantSku !== ''): ?>

                                                        <span class="variant-sku">
                                                            SKU:
                                                            <?= htmlspecialchars(
                                                                $variantSku,
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ); ?>
                                                        </span>

                                                    <?php endif; ?>

                                                </div>

                                            <?php elseif (!empty($row['variant_id'])): ?>

                                                <span class="variant-id-only">
                                                    Variant #<?= (int)$row['variant_id']; ?>
                                                </span>

                                            <?php else: ?>

                                                <span class="no-variant">
                                                    Standard
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- =================================
                                             QUANTITY
                                        ================================== -->

                                        <td
                                            data-label="Qty"
                                            class="quantity-cell"
                                        >

                                            <span class="quantity">
                                                <?= (int)$row['quantity']; ?>
                                            </span>

                                        </td>


                                        <!-- =================================
                                             TOTAL
                                        ================================== -->

                                        <td
                                            data-label="Total"
                                            class="total-cell"
                                        >

                                            <strong class="order-total">

                                                NPR
                                                <?= number_format(
                                                    (float)$row['total'],
                                                    2
                                                ); ?>

                                            </strong>

                                        </td>


                                        <!-- =================================
                                             STATUS
                                        ================================== -->

                                        <td
                                            data-label="Status"
                                            class="status-cell"
                                        >

                                            <span class="status status-<?= htmlspecialchars(
                                                $statusClass,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>">

                                                <?php if ($status === 'Order Placed'): ?>

                                                    <i class="bi bi-bag-check"></i>

                                                <?php elseif ($status === 'Processing'): ?>

                                                    <i class="bi bi-hourglass-split"></i>

                                                <?php elseif ($status === 'Shipped'): ?>

                                                    <i class="bi bi-box-seam"></i>

                                                <?php elseif ($status === 'Out for Delivery'): ?>

                                                    <i class="bi bi-truck"></i>

                                                <?php elseif ($status === 'Delivered'): ?>

                                                    <i class="bi bi-check-circle-fill"></i>

                                                <?php elseif ($status === 'Cancelled'): ?>

                                                    <i class="bi bi-x-circle-fill"></i>

                                                <?php else: ?>

                                                    <i class="bi bi-info-circle"></i>

                                                <?php endif; ?>

                                                <?= htmlspecialchars(
                                                    $status,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>

                                            </span>

                                        </td>


                                        <!-- =================================
                                             PAYMENT
                                        ================================== -->

                                        <td
                                            data-label="Payment"
                                            class="payment-cell"
                                        >

                                            <div class="payment-info">

                                                <span class="payment-method">

                                                    <?= htmlspecialchars(
                                                        $row['payment_method'] ?? 'N/A',
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>

                                                </span>


                                                <span class="payment-status payment-<?= htmlspecialchars(
                                                    $paymentStatusClass,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>">

                                                    <?php if ($paymentStatus === 'Paid'): ?>

                                                        <i class="bi bi-check-circle-fill"></i>

                                                    <?php elseif ($paymentStatus === 'Pending'): ?>

                                                        <i class="bi bi-clock-fill"></i>

                                                    <?php else: ?>

                                                        <i class="bi bi-x-circle-fill"></i>

                                                    <?php endif; ?>

                                                    <?= htmlspecialchars(
                                                        $paymentStatus,
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ); ?>

                                                </span>

                                            </div>

                                        </td>


                                        <!-- =================================
                                             ACTION
                                        ================================== -->

                                        <td
                                            data-label="Action"
                                            class="action-cell"
                                        >

                                            <div class="action-buttons">

                                                <!-- VIEW DETAILS -->

                                                <a
                                                    href="order_details.php?id=<?= (int)$row['order_id']; ?>"
                                                    class="view-btn"
                                                    title="View Order Details"
                                                >
                                                    <i class="bi bi-eye"></i>
                                                    <span>View</span>
                                                </a>


                                                <!-- MARK PAID -->

                                                <?php if (
                                                    strtolower(
                                                        $row['payment_status'] ?? ''
                                                    ) !== 'paid'
                                                    &&
                                                    strtolower(
                                                        $row['payment_method'] ?? ''
                                                    ) !== 'cod'
                                                ): ?>

                                                    <a
                                                        href="mark_paid.php?id=<?= (int)$row['order_id']; ?>"
                                                        class="paid-btn"
                                                        title="Mark as Paid"
                                                        onclick="return confirm('Mark this order as paid?');"
                                                    >

                                                        <i class="bi bi-check-circle"></i>
                                                        <span>Paid</span>

                                                    </a>

                                                <?php else: ?>

                                                    <span
                                                        class="paid-label"
                                                        title="Payment already completed"
                                                    >

                                                        <i class="bi bi-check-circle-fill"></i>

                                                        <span>Paid</span>

                                                    </span>

                                                <?php endif; ?>


                                                <!-- INVOICE -->

                                                <a
                                                    href="invoice.php?id=<?= (int)$row['order_id']; ?>"
                                                    class="invoice-btn"
                                                    title="View Invoice"
                                                >

                                                    <i class="bi bi-receipt"></i>
                                                    <span>Invoice</span>

                                                </a>

                                            </div>

                                        </td>

                                    </tr>


                                <?php endwhile; ?>

                            </tbody>

                        </table>

                    </div>


                <?php else: ?>

                    <!-- =============================================
                         NO ORDERS
                    ============================================== -->

                    <div class="no-orders">

                        <div class="no-orders-icon">
                            <i class="bi bi-bag-x"></i>
                        </div>


                        <?php if ($search !== ""): ?>

                            <h3>
                                No orders found
                            </h3>

                            <p>

                                No orders matched

                                <strong>
                                    "<?= htmlspecialchars(
                                        $search,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>"
                                </strong>.

                            </p>


                            <a
                                href="orders.php"
                                class="clear-orders-btn"
                            >

                                <i class="bi bi-arrow-left"></i>

                                View All Orders

                            </a>


                        <?php else: ?>

                            <h3>
                                No Orders Yet
                            </h3>

                            <p>
                                Customer orders will appear here when they are placed.
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>


<?php include "includes/footer.php"; ?>