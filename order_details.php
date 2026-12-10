<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   DATABASE
========================================================= */

require_once __DIR__ . "/php/db.php";


/* =========================================================
   LOGIN CHECK
========================================================= */

if (
    !isset($_SESSION['user_id']) ||
    (int) $_SESSION['user_id'] <= 0
) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET ORDER ID
========================================================= */

$order_id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($order_id <= 0) {
    header("Location: my_orders.php");
    exit();
}


/* =========================================================
   HELPER FUNCTIONS
========================================================= */

function cleanText($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function formatMoney($amount)
{
    return number_format(
        max(0, (float) $amount),
        2
    );
}


function calculateFinalPrice($price, $discount)
{
    $price = max(0, (float) $price);

    $discount = max(
        0,
        min(100, (float) $discount)
    );

    if ($discount <= 0) {
        return $price;
    }

    return round(
        $price - ($price * $discount / 100),
        2
    );
}


function getImagePath($image)
{
    $image = trim((string) $image);

    if ($image === '') {
        return 'images/no-image.png';
    }

    /* Complete URL */

    if (
        strpos($image, 'http://') === 0 ||
        strpos($image, 'https://') === 0
    ) {
        return $image;
    }

    /* Normalize slashes */

    $image = str_replace('\\', '/', $image);

    /*
     * Remove existing images/ prefix.
     * Prevents:
     *
     * images/images/product.jpg
     */

    $image = preg_replace(
        '#^(?:\./)?images/#i',
        '',
        $image
    );

    return 'images/' . ltrim($image, '/');
}


/* =========================================================
   LOAD BILL SETTINGS
========================================================= */

$currency = 'NPR';
$show_discount = 1;

$settingsStmt = $conn->prepare("
    SELECT
        currency,
        show_discount
    FROM bill_settings
    ORDER BY id DESC
    LIMIT 1
");

if ($settingsStmt) {

    $settingsStmt->execute();

    $settingsResult =
        $settingsStmt->get_result();

    if (
        $settingsResult &&
        $settingsResult->num_rows > 0
    ) {

        $settings =
            $settingsResult->fetch_assoc();

        if (!empty($settings['currency'])) {
            $currency =
                trim($settings['currency']);
        }

        if (isset($settings['show_discount'])) {
            $show_discount =
                (int) $settings['show_discount'];
        }
    }

    $settingsStmt->close();
}


/* =========================================================
   LOAD ORDER
   Only allow logged-in customer to view own order.
========================================================= */

$orderStmt = $conn->prepare("
    SELECT
        o.*,

        s.id AS delivery_partner_id,
        s.name AS delivery_partner_name,
        s.phone AS delivery_partner_phone,
        s.email AS delivery_partner_email,
        s.profile_image AS delivery_partner_image

    FROM orders o

    LEFT JOIN staff s
        ON s.id = o.delivery_partner_id

    WHERE o.id = ?
      AND o.user_id = ?

    LIMIT 1
");

if (!$orderStmt) {
    die("Unable to prepare order query.");
}

$orderStmt->bind_param(
    "ii",
    $order_id,
    $user_id
);

$orderStmt->execute();

$orderResult =
    $orderStmt->get_result();

$order =
    $orderResult->fetch_assoc();

$orderStmt->close();


/* =========================================================
   ORDER NOT FOUND
========================================================= */

if (!$order) {
    header("Location: my_orders.php");
    exit();
}


/* =========================================================
   ORDER BASIC INFORMATION
========================================================= */

$order_status = trim(
    (string) (
        $order['status']
        ?? 'Order Placed'
    )
);

$payment_status = trim(
    (string) (
        $order['payment_status']
        ?? 'Pending'
    )
);

$payment_method = trim(
    (string) (
        $order['payment_method']
        ?? 'Cash on Delivery'
    )
);

$order_date =
    $order['created_at']
    ?? $order['order_date']
    ?? '';

$order_total = isset($order['total'])
    ? (float) $order['total']
    : 0;


/* =========================================================
   DELIVERY CHARGE
========================================================= */

$delivery_charge = 0;

if (isset($order['delivery_charge'])) {

    $delivery_charge =
        max(
            0,
            (float) $order['delivery_charge']
        );
}


/* =========================================================
   ORDER DISCOUNT
========================================================= */

$order_discount = 0;

if (isset($order['discount'])) {

    $order_discount =
        max(
            0,
            (float) $order['discount']
        );
}


/* =========================================================
   CUSTOMER DELIVERY INFORMATION

   Use information saved with the order first.
========================================================= */

$customer_name =
    $order['fullname']
    ?? $order['name']
    ?? '';

$customer_phone =
    $order['phone']
    ?? '';

$customer_province =
    $order['province']
    ?? '';

$customer_city =
    $order['city']
    ?? '';

$customer_address =
    $order['address']
    ?? '';


/* =========================================================
   LOAD ORDER ITEMS

   IMPORTANT:
   oi.price is the historical UNIT PRICE PAID.

   We never replace it with the current product price.
========================================================= */

$items = [];

$itemsStmt = $conn->prepare("
    SELECT

        oi.id,
        oi.order_id,
        oi.product_id,
        oi.variant_id,
        oi.quantity,
        oi.price,

        p.name AS product_name,
        p.image AS product_image,

        /*
         * Current product pricing is only used
         * to display discount information when
         * historical discount data is unavailable.
         */

        p.price AS product_current_price,
        p.discount AS product_current_discount,

        pv.sku AS variant_sku,
        pv.size AS variant_size,
        pv.color AS variant_color,
        pv.price AS variant_current_price,
        pv.discount AS variant_current_discount

    FROM order_items oi

    LEFT JOIN products p
        ON p.id = oi.product_id

    LEFT JOIN product_variants pv
        ON pv.id = oi.variant_id

    WHERE oi.order_id = ?

    ORDER BY oi.id ASC
");

if (!$itemsStmt) {
    die("Unable to prepare order items query.");
}

$itemsStmt->bind_param(
    "i",
    $order_id
);

$itemsStmt->execute();

$itemsResult =
    $itemsStmt->get_result();

if ($itemsResult) {

    while ($item = $itemsResult->fetch_assoc()) {

        /* =================================================
           HISTORICAL PAID PRICE
        ================================================= */

        $unit_price = max(
            0,
            (float) (
                $item['price']
                ?? 0
            )
        );

        $quantity = max(
            1,
            (int) (
                $item['quantity']
                ?? 1
            )
        );

        $item_total =
            round(
                $unit_price * $quantity,
                2
            );


        /* =================================================
           VARIANT IMAGE
        ================================================= */

        $item_image = trim(
            (string) (
                $item['product_image']
                ?? ''
            )
        );

        if (
            !empty($item['variant_id']) &&
            (int) $item['variant_id'] > 0
        ) {

            $variant_id =
                (int) $item['variant_id'];

            $imageStmt = $conn->prepare("
                SELECT image
                FROM variant_images
                WHERE variant_id = ?
                ORDER BY sort_order ASC, id ASC
                LIMIT 1
            ");

            if ($imageStmt) {

                $imageStmt->bind_param(
                    "i",
                    $variant_id
                );

                $imageStmt->execute();

                $imageResult =
                    $imageStmt->get_result();

                $imageRow =
                    $imageResult
                    ? $imageResult->fetch_assoc()
                    : null;

                if (
                    $imageRow &&
                    !empty($imageRow['image'])
                ) {

                    $item_image =
                        trim(
                            (string) $imageRow['image']
                        );
                }

                $imageStmt->close();
            }
        }


        /* =================================================
           CURRENT PRICE / DISCOUNT INFORMATION

           This is NOT used to calculate what customer paid.

           It is only useful for showing discount information
           when available from the current product record.
        ================================================= */

        if (
            !empty($item['variant_id']) &&
            (int) $item['variant_id'] > 0
        ) {

            $reference_price = max(
                0,
                (float) (
                    $item['variant_current_price']
                    ?? 0
                )
            );

            $reference_discount = max(
                0,
                min(
                    100,
                    (float) (
                        $item['variant_current_discount']
                        ?? 0
                    )
                )
            );
        } else {

            $reference_price = max(
                0,
                (float) (
                    $item['product_current_price']
                    ?? 0
                )
            );

            $reference_discount = max(
                0,
                min(
                    100,
                    (float) (
                        $item['product_current_discount']
                        ?? 0
                    )
                )
            );
        }


        /*
         * Only show a current discount if it actually
         * corresponds to the historical paid price.
         *
         * This prevents showing a completely unrelated
         * current discount on an old order.
         */

        $display_discount = 0;
        $display_original_price = 0;

        if (
            $reference_price > 0 &&
            $reference_discount > 0
        ) {

            $reference_final =
                calculateFinalPrice(
                    $reference_price,
                    $reference_discount
                );

            /*
             * Allow small floating-point difference.
             */

            if (
                abs(
                    $reference_final -
                    $unit_price
                ) < 0.01
            ) {

                $display_discount =
                    $reference_discount;

                $display_original_price =
                    $reference_price;
            }
        }


        /* =================================================
           ADD ITEM
        ================================================= */

        $items[] = [

            'id' =>
                (int) (
                    $item['id']
                    ?? 0
                ),

            'product_id' =>
                (int) (
                    $item['product_id']
                    ?? 0
                ),

            'variant_id' =>
                !empty($item['variant_id'])
                    ? (int) $item['variant_id']
                    : null,

            'name' =>
                $item['product_name']
                ?? 'Product',

            'image' =>
                $item_image,

            'sku' =>
                $item['variant_sku']
                ?? '',

            'size' =>
                $item['variant_size']
                ?? '',

            'color' =>
                $item['variant_color']
                ?? '',

            'quantity' =>
                $quantity,

            'price' =>
                $unit_price,

            'item_total' =>
                $item_total,

            'original_price' =>
                $display_original_price,

            'discount' =>
                $display_discount
        ];
    }
}

$itemsStmt->close();


/* =========================================================
   CALCULATE ITEM SUBTOTAL
========================================================= */

$items_subtotal = 0;

foreach ($items as $item) {

    $items_subtotal +=
        (float) $item['item_total'];
}

$items_subtotal =
    round(
        $items_subtotal,
        2
    );


/* =========================================================
   CALCULATE DISPLAY TOTALS

   Saved orders.total remains the main authority.
========================================================= */

$calculated_total =
    $items_subtotal
    + $delivery_charge
    - $order_discount;

$calculated_total =
    max(
        0,
        round(
            $calculated_total,
            2
        )
    );

if ($order_total > 0) {

    $display_total =
        $order_total;

} else {

    $display_total =
        $calculated_total;
}


/* =========================================================
   TRACKING HISTORY

   place_order.php uses tracking_history,
   so read that table here.
========================================================= */

$tracking_history = [];

$trackingStmt = $conn->prepare("
    SELECT
        *
    FROM tracking_history
    WHERE order_id = ?
    ORDER BY created_at ASC, id ASC
");

if ($trackingStmt) {

    $trackingStmt->bind_param(
        "i",
        $order_id
    );

    $trackingStmt->execute();

    $trackingResult =
        $trackingStmt->get_result();

    if ($trackingResult) {

        while (
            $trackingRow =
                $trackingResult->fetch_assoc()
        ) {

            $tracking_history[] =
                $trackingRow;
        }
    }

    $trackingStmt->close();
}


/* =========================================================
   FALLBACK TRACKING
========================================================= */

if (empty($tracking_history)) {

    $tracking_history[] = [

        'status' =>
            $order_status,

        'location' =>
            $order['current_location']
            ?? $order['tracking_location']
            ?? '',

        'estimated_delivery' =>
            $order['estimated_delivery']
            ?? '',

        'note' =>
            '',

        'created_at' =>
            $order_date
    ];
}


/* =========================================================
   STATUS STEPS
========================================================= */

$status_steps = [

    'Order Placed' => [
        'icon' => 'bi-bag-check'
    ],

    'Processing' => [
        'icon' => 'bi-box-seam'
    ],

    'Shipped' => [
        'icon' => 'bi-truck'
    ],

    'Out for Delivery' => [
        'icon' => 'bi-bicycle'
    ],

    'Delivered' => [
        'icon' => 'bi-check-circle'
    ]
];


$status_order =
    array_keys(
        $status_steps
    );


/* =========================================================
   CURRENT STATUS INDEX
========================================================= */

$current_status_index =
    array_search(
        $order_status,
        $status_order,
        true
    );

if ($current_status_index === false) {
    $current_status_index = 0;
}


/* =========================================================
   CANCELLED STATUS
========================================================= */

$is_cancelled =
    stripos(
        $order_status,
        'cancel'
    ) !== false;


/* =========================================================
   CAN REVIEW ORDER
========================================================= */

$can_review =
    strtolower($order_status) === 'delivered';


/* =========================================================
   PAGE
========================================================= */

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
        Order #<?= $order_id; ?> | GlowCare
    </title>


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


    <!-- Main CSS -->

    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <!-- Order Details CSS -->

    <link
        rel="stylesheet"
        href="css/order_details.css"
    >

</head>


<body>


<?php include "includes/header.php"; ?>


<main class="order-details-page py-5">

    <div class="container">


        <!-- =================================================
             PAGE HEADER
        ================================================= -->

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

            <div>

                <a
                    href="my_orders.php"
                    class="text-decoration-none text-muted small"
                >

                    <i class="bi bi-arrow-left me-1"></i>

                    Back to My Orders

                </a>


                <h1 class="fw-bold mt-2 mb-1">

                    Order #<?= $order_id; ?>

                </h1>


                <?php if (!empty($order_date)): ?>

                    <p class="text-muted mb-0">

                        <i class="bi bi-calendar3 me-1"></i>

                        <?= cleanText($order_date); ?>

                    </p>

                <?php endif; ?>

            </div>


            <div class="mt-3 mt-md-0">

                <?php if ($is_cancelled): ?>

                    <span class="badge bg-danger px-3 py-2">

                        <?= cleanText($order_status); ?>

                    </span>

                <?php elseif (
                    strtolower($order_status) === 'delivered'
                ): ?>

                    <span class="badge bg-success px-3 py-2">

                        Delivered

                    </span>

                <?php else: ?>

                    <span class="badge bg-success px-3 py-2">

                        <?= cleanText($order_status); ?>

                    </span>

                <?php endif; ?>

            </div>

        </div>



        <!-- =================================================
             ORDER STATUS
        ================================================= -->

        <?php if (!$is_cancelled): ?>

            <div class="card border-0 shadow-sm rounded-4 mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-geo-alt me-2"></i>

                        Order Status

                    </h5>


                    <div class="order-progress">

                        <?php foreach (
                            $status_steps as $status => $step
                        ): ?>

                            <?php

                            $step_index =
                                array_search(
                                    $status,
                                    $status_order,
                                    true
                                );

                            $is_completed =
                                $step_index <=
                                $current_status_index;

                            $is_current =
                                $status ===
                                $order_status;

                            ?>

                            <div
                                class="
                                    progress-step
                                    <?= $is_completed ? 'completed' : ''; ?>
                                    <?= $is_current ? 'current' : ''; ?>
                                "
                            >

                                <div class="progress-icon">

                                    <i
                                        class="bi <?= cleanText($step['icon']); ?>"
                                    ></i>

                                </div>

                                <div class="progress-label">

                                    <?= cleanText($status); ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        <?php endif; ?>



        <div class="row g-4">


            <!-- =================================================
                 LEFT SIDE
            ================================================= -->

            <div class="col-lg-8">


                <!-- =================================================
                     PRODUCTS
                ================================================= -->

                <div class="card border-0 shadow-sm rounded-4 mb-4">

                    <div class="card-body p-4">

                        <div class="d-flex justify-content-between align-items-center mb-4">

                            <h5 class="fw-bold mb-0">

                                <i class="bi bi-bag me-2"></i>

                                Ordered Products

                            </h5>

                            <span class="text-muted small">

                                <?= count($items); ?>

                                item<?= count($items) !== 1 ? 's' : ''; ?>

                            </span>

                        </div>


                        <?php if (!empty($items)): ?>

                            <?php foreach ($items as $item): ?>

                                <div class="order-product d-flex gap-3 pb-3 mb-3 border-bottom">


                                    <!-- Product Image -->

                                    <div
                                        class="order-product-image"
                                        style="
                                            width: 90px;
                                            min-width: 90px;
                                            height: 90px;
                                            overflow: hidden;
                                            border-radius: 12px;
                                            background: #f5f5f5;
                                        "
                                    >

                                        <img
                                            src="<?= cleanText(getImagePath($item['image'])); ?>"
                                            alt="<?= cleanText($item['name']); ?>"
                                            style="
                                                width: 100%;
                                                height: 100%;
                                                object-fit: cover;
                                            "
                                            onerror="this.onerror=null;this.src='images/no-image.png';"
                                        >

                                    </div>


                                    <!-- Product Information -->

                                    <div class="flex-grow-1">

                                        <h6 class="fw-semibold mb-1">

                                            <?= cleanText($item['name']); ?>

                                        </h6>


                                        <?php if (
                                            !empty($item['size']) ||
                                            !empty($item['color']) ||
                                            !empty($item['sku'])
                                        ): ?>

                                            <div class="small text-muted mt-1">

                                                <?php if (!empty($item['size'])): ?>

                                                    <span class="me-3">

                                                        <i class="bi bi-rulers me-1"></i>

                                                        <?= cleanText($item['size']); ?>

                                                    </span>

                                                <?php endif; ?>


                                                <?php if (!empty($item['color'])): ?>

                                                    <span class="me-3">

                                                        <i class="bi bi-palette me-1"></i>

                                                        <?= cleanText($item['color']); ?>

                                                    </span>

                                                <?php endif; ?>


                                                <?php if (!empty($item['sku'])): ?>

                                                    <span>

                                                        SKU:
                                                        <?= cleanText($item['sku']); ?>

                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                        <?php endif; ?>


                                        <div class="small text-muted mt-2">

                                            Quantity:
                                            <?= (int) $item['quantity']; ?>

                                        </div>


                                        <!-- PRICE DISPLAY -->

                                        <div class="small text-muted mt-1">

                                            Unit Price:

                                            <?php if (
                                                $show_discount === 1 &&
                                                $item['discount'] > 0 &&
                                                $item['original_price'] > 0
                                            ): ?>

                                                <span
                                                    class="text-decoration-line-through text-muted me-1"
                                                >

                                                    <?= cleanText($currency); ?>

                                                    <?= formatMoney(
                                                        $item['original_price']
                                                    ); ?>

                                                </span>

                                                <span class="text-success fw-semibold">

                                                    <?= cleanText($currency); ?>

                                                    <?= formatMoney(
                                                        $item['price']
                                                    ); ?>

                                                </span>

                                                <span class="badge bg-success ms-1">

                                                    <?= rtrim(
                                                        rtrim(
                                                            number_format(
                                                                $item['discount'],
                                                                2
                                                            ),
                                                            '0'
                                                        ),
                                                        '.'
                                                    ); ?>% OFF

                                                </span>

                                            <?php else: ?>

                                                <span class="fw-semibold">

                                                    <?= cleanText($currency); ?>

                                                    <?= formatMoney(
                                                        $item['price']
                                                    ); ?>

                                                </span>

                                            <?php endif; ?>

                                        </div>

                                    </div>


                                    <!-- Item Total -->

                                    <div class="text-end">

                                        <div class="fw-bold">

                                            <?= cleanText($currency); ?>

                                            <?= formatMoney(
                                                $item['item_total']
                                            ); ?>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <div class="text-center py-4 text-muted">

                                <i class="bi bi-bag-x fs-2 d-block mb-2"></i>

                                No products found for this order.

                            </div>

                        <?php endif; ?>

                    </div>

                </div>



                <!-- =================================================
                     DELIVERY INFORMATION
                ================================================= -->

                <div class="card border-0 shadow-sm rounded-4 mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">

                            <i class="bi bi-house-door me-2"></i>

                            Delivery Information

                        </h5>


                        <div class="row g-3">

                            <div class="col-md-6">

                                <div class="small text-muted mb-1">
                                    Full Name
                                </div>

                                <div class="fw-semibold">

                                    <?= cleanText($customer_name); ?>

                                </div>

                            </div>


                            <div class="col-md-6">

                                <div class="small text-muted mb-1">
                                    Phone Number
                                </div>

                                <div class="fw-semibold">

                                    <?= cleanText($customer_phone); ?>

                                </div>

                            </div>


                            <?php if (!empty($customer_province)): ?>

                                <div class="col-md-6">

                                    <div class="small text-muted mb-1">
                                        Province
                                    </div>

                                    <div class="fw-semibold">

                                        <?= cleanText($customer_province); ?>

                                    </div>

                                </div>

                            <?php endif; ?>


                            <?php if (!empty($customer_city)): ?>

                                <div class="col-md-6">

                                    <div class="small text-muted mb-1">
                                        City
                                    </div>

                                    <div class="fw-semibold">

                                        <?= cleanText($customer_city); ?>

                                    </div>

                                </div>

                            <?php endif; ?>


                            <div class="col-12">

                                <div class="small text-muted mb-1">
                                    Delivery Address
                                </div>

                                <div class="fw-semibold">

                                    <?= nl2br(
                                        cleanText(
                                            $customer_address
                                        )
                                    ); ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>



                <!-- =================================================
                     DELIVERY PARTNER
                ================================================= -->

                <?php if (
                    !empty(
                        $order['delivery_partner_id']
                    )
                ): ?>

                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div class="card-body p-4">

                            <h5 class="fw-bold mb-4">

                                <i class="bi bi-person-badge me-2"></i>

                                Delivery Partner

                            </h5>


                            <div class="d-flex align-items-center gap-3">

                                <?php

                                $partnerImage =
                                    trim(
                                        (string) (
                                            $order['delivery_partner_image']
                                            ?? ''
                                        )
                                    );

                                ?>


                                <div
                                    style="
                                        width: 58px;
                                        height: 58px;
                                        min-width: 58px;
                                        border-radius: 50%;
                                        overflow: hidden;
                                        background: #e8f5e9;
                                    "
                                >

                                    <?php if (!empty($partnerImage)): ?>

                                        <img
                                            src="<?= cleanText($partnerImage); ?>"
                                            alt="<?= cleanText(
                                                $order['delivery_partner_name']
                                                ?? 'Delivery Partner'
                                            ); ?>"
                                            style="
                                                width: 100%;
                                                height: 100%;
                                                object-fit: cover;
                                            "
                                            onerror="this.style.display='none';"
                                        >

                                    <?php else: ?>

                                        <div
                                            class="w-100 h-100 d-flex align-items-center justify-content-center text-success"
                                        >

                                            <i class="bi bi-person fs-3"></i>

                                        </div>

                                    <?php endif; ?>

                                </div>


                                <div>

                                    <div class="fw-bold">

                                        <?= cleanText(
                                            $order['delivery_partner_name']
                                            ?? 'Delivery Partner'
                                        ); ?>

                                    </div>


                                    <?php if (
                                        !empty(
                                            $order['delivery_partner_phone']
                                        )
                                    ): ?>

                                        <div class="small text-muted">

                                            <i class="bi bi-telephone me-1"></i>

                                            <?= cleanText(
                                                $order['delivery_partner_phone']
                                            ); ?>

                                        </div>

                                    <?php endif; ?>


                                    <?php if (
                                        !empty(
                                            $order['delivery_partner_email']
                                        )
                                    ): ?>

                                        <div class="small text-muted">

                                            <i class="bi bi-envelope me-1"></i>

                                            <?= cleanText(
                                                $order['delivery_partner_email']
                                            ); ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>



                <!-- =================================================
                     TRACKING HISTORY
                ================================================= -->

                <?php if (!empty($tracking_history)): ?>

                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div class="card-body p-4">

                            <h5 class="fw-bold mb-4">

                                <i class="bi bi-clock-history me-2"></i>

                                Tracking History

                            </h5>


                            <div class="tracking-history">

                                <?php foreach (
                                    array_reverse($tracking_history)
                                    as $history
                                ): ?>

                                    <div class="tracking-item d-flex gap-3 mb-4">

                                        <div
                                            class="tracking-dot"
                                            style="
                                                width: 12px;
                                                height: 12px;
                                                min-width: 12px;
                                                border-radius: 50%;
                                                background: #2e7d32;
                                                margin-top: 6px;
                                            "
                                        ></div>


                                        <div class="flex-grow-1">

                                            <div class="fw-semibold">

                                                <?= cleanText(
                                                    $history['status']
                                                    ?? ''
                                                ); ?>

                                            </div>


                                            <?php if (
                                                !empty(
                                                    $history['location']
                                                )
                                            ): ?>

                                                <div class="small text-muted mt-1">

                                                    <i class="bi bi-geo-alt me-1"></i>

                                                    <?= cleanText(
                                                        $history['location']
                                                    ); ?>

                                                </div>

                                            <?php endif; ?>


                                            <?php if (
                                                !empty(
                                                    $history['note']
                                                )
                                            ): ?>

                                                <div class="small text-muted mt-1">

                                                    <i class="bi bi-info-circle me-1"></i>

                                                    <?= cleanText(
                                                        $history['note']
                                                    ); ?>

                                                </div>

                                            <?php endif; ?>


                                            <?php if (
                                                !empty(
                                                    $history['estimated_delivery']
                                                )
                                            ): ?>

                                                <div class="small text-muted mt-1">

                                                    <i class="bi bi-calendar-check me-1"></i>

                                                    Estimated Delivery:

                                                    <?= cleanText(
                                                        $history['estimated_delivery']
                                                    ); ?>

                                                </div>

                                            <?php endif; ?>


                                            <?php

                                            $history_date =
                                                $history['created_at']
                                                ?? $history['created_on']
                                                ?? '';

                                            ?>


                                            <?php if (!empty($history_date)): ?>

                                                <div class="small text-muted mt-1">

                                                    <i class="bi bi-clock me-1"></i>

                                                    <?= cleanText(
                                                        $history_date
                                                    ); ?>

                                                </div>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

            </div>



            <!-- =================================================
                 RIGHT SIDE
            ================================================= -->

            <div class="col-lg-4">


                <!-- =================================================
                     ORDER SUMMARY
                ================================================= -->

                <div class="card border-0 shadow-sm rounded-4 mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">

                            <i class="bi bi-receipt me-2"></i>

                            Order Summary

                        </h5>


                        <!-- Products Subtotal -->

                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-muted">

                                Products

                            </span>

                            <span class="fw-semibold">

                                <?= cleanText($currency); ?>

                                <?= formatMoney(
                                    $items_subtotal
                                ); ?>

                            </span>

                        </div>


                        <!-- Order Discount -->

                        <?php if (
                            $show_discount === 1 &&
                            $order_discount > 0
                        ): ?>

                            <div class="d-flex justify-content-between mb-3">

                                <span class="text-success">

                                    <i class="bi bi-percent me-1"></i>

                                    Discount

                                </span>

                                <span class="text-success fw-semibold">

                                    -

                                    <?= cleanText($currency); ?>

                                    <?= formatMoney(
                                        $order_discount
                                    ); ?>

                                </span>

                            </div>

                        <?php endif; ?>


                        <!-- Delivery -->

                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-muted">

                                Delivery

                            </span>


                            <?php if (
                                $delivery_charge <= 0
                            ): ?>

                                <span class="text-success fw-semibold">

                                    FREE

                                </span>

                            <?php else: ?>

                                <span class="fw-semibold">

                                    <?= cleanText($currency); ?>

                                    <?= formatMoney(
                                        $delivery_charge
                                    ); ?>

                                </span>

                            <?php endif; ?>

                        </div>


                        <hr>


                        <!-- Total -->

                        <div class="d-flex justify-content-between align-items-center">

                            <span class="fw-bold fs-5">

                                Total

                            </span>

                            <span class="fw-bold fs-5 text-success">

                                <?= cleanText($currency); ?>

                                <?= formatMoney(
                                    $display_total
                                ); ?>

                            </span>

                        </div>

                    </div>

                </div>



                <!-- =================================================
                     PAYMENT INFORMATION
                ================================================= -->

                <div class="card border-0 shadow-sm rounded-4 mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">

                            <i class="bi bi-credit-card me-2"></i>

                            Payment Information

                        </h5>


                        <div class="d-flex justify-content-between mb-3">

                            <span class="text-muted">

                                Payment Method

                            </span>

                            <span class="fw-semibold text-end">

                                <?= cleanText(
                                    $payment_method
                                ); ?>

                            </span>

                        </div>


                        <div class="d-flex justify-content-between">

                            <span class="text-muted">

                                Payment Status

                            </span>

                            <span>

                                <?php

                                $payment_status_lower =
                                    strtolower(
                                        $payment_status
                                    );

                                ?>


                                <?php if (
                                    strpos(
                                        $payment_status_lower,
                                        'paid'
                                    ) !== false ||
                                    strpos(
                                        $payment_status_lower,
                                        'success'
                                    ) !== false
                                ): ?>

                                    <span class="badge bg-success">

                                        <?= cleanText(
                                            $payment_status
                                        ); ?>

                                    </span>

                                <?php elseif (
                                    strpos(
                                        $payment_status_lower,
                                        'fail'
                                    ) !== false ||
                                    strpos(
                                        $payment_status_lower,
                                        'cancel'
                                    ) !== false
                                ): ?>

                                    <span class="badge bg-danger">

                                        <?= cleanText(
                                            $payment_status
                                        ); ?>

                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-warning text-dark">

                                        <?= cleanText(
                                            $payment_status
                                        ); ?>

                                    </span>

                                <?php endif; ?>

                            </span>

                        </div>

                    </div>

                </div>



                <!-- =================================================
                     ACTION BUTTONS
                ================================================= -->

                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-body p-4">


                        <!-- Invoice -->

                        <a
                            href="invoice.php?id=<?= $order_id; ?>"
                            class="btn btn-outline-success w-100 mb-2"
                        >

                            <i class="bi bi-file-earmark-text me-1"></i>

                            View Invoice

                        </a>


                        <!-- Track Order -->

                        <?php if (!$is_cancelled): ?>

                            <a
                                href="track_order.php?id=<?= $order_id; ?>"
                                class="btn btn-success w-100 mb-2"
                            >

                                <i class="bi bi-geo-alt me-1"></i>

                                Track Order

                            </a>

                        <?php endif; ?>


                        <!-- Review -->

                        <?php if ($can_review): ?>

                            <a
                                href="reviews.php?order=<?= $order_id; ?>"
                                class="btn btn-outline-success w-100 mb-2"
                            >

                                <i class="bi bi-star me-1"></i>

                                Review Products

                            </a>

                        <?php endif; ?>


                        <!-- Back -->

                        <a
                            href="my_orders.php"
                            class="btn btn-light w-100"
                        >

                            <i class="bi bi-arrow-left me-1"></i>

                            Back to My Orders

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

</main>


<?php include "includes/footer.php"; ?>


<!-- Bootstrap JS -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
></script>


</body>
</html>