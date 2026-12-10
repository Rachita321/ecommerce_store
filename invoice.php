<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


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


/* =========================================================
   DATABASE
========================================================= */

require_once __DIR__ . "/php/db.php";


/* =========================================================
   USER
========================================================= */

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   GET ORDER ID
========================================================= */

$order_id = isset($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT)
    : false;


if ($order_id === false || $order_id <= 0) {
    die("Invalid order ID.");
}

$order_id = (int) $order_id;


/* =========================================================
   HELPER
========================================================= */

function invoiceMoney($amount, $currencySymbol)
{
    return htmlspecialchars($currencySymbol)
        . number_format((float) $amount, 2);
}


/* =========================================================
   GET BILL SETTINGS
========================================================= */

$bill = [];

$settingsQuery = mysqli_query(
    $conn,
    "
    SELECT *
    FROM bill_settings
    WHERE id = 1
    LIMIT 1
    "
);

if ($settingsQuery) {
    $bill = mysqli_fetch_assoc($settingsQuery) ?: [];
}


/* =========================================================
   BUSINESS INFORMATION
========================================================= */

$businessName = !empty($bill['business_name'])
    ? $bill['business_name']
    : 'GlowCare';

$businessLogo = $bill['logo'] ?? '';

$businessPhone = $bill['phone'] ?? '';

$businessEmail = $bill['email'] ?? '';

$businessWebsite = $bill['website'] ?? '';

$businessAddress = !empty($bill['address'])
    ? $bill['address']
    : 'Kathmandu, Nepal';

$vatNumber = $bill['vat_number'] ?? '';

$currency = !empty($bill['currency'])
    ? strtoupper(trim($bill['currency']))
    : 'NPR';


/* =========================================================
   SHOW DISCOUNT SETTING
========================================================= */

$showDiscount = isset($bill['show_discount'])
    ? (int) $bill['show_discount']
    : 1;


/* =========================================================
   CURRENCY SYMBOL
========================================================= */

switch ($currency) {

    case 'USD':
        $currencySymbol = '$';
        break;

    case 'INR':
        $currencySymbol = '₹';
        break;

    case 'NPR':
    default:
        $currencySymbol = 'Rs.';
        $currency = 'NPR';
        break;
}


/* =========================================================
   GET ORDER
========================================================= */

$order_stmt = mysqli_prepare(
    $conn,
    "
    SELECT *
    FROM orders
    WHERE id = ?
      AND user_id = ?
    LIMIT 1
    "
);


if (!$order_stmt) {
    die("Unable to load invoice.");
}


mysqli_stmt_bind_param(
    $order_stmt,
    "ii",
    $order_id,
    $user_id
);


if (!mysqli_stmt_execute($order_stmt)) {

    mysqli_stmt_close($order_stmt);

    die("Unable to load invoice.");
}


$order_result = mysqli_stmt_get_result($order_stmt);

$order = mysqli_fetch_assoc($order_result);

mysqli_stmt_close($order_stmt);


if (!$order) {
    die("Invoice not found.");
}


/* =========================================================
   INVOICE NUMBER
========================================================= */

$invoiceNumber = !empty($order['order_number'])
    ? $order['order_number']
    : 'INV-' . str_pad(
        $order_id,
        5,
        '0',
        STR_PAD_LEFT
    );


/* =========================================================
   DELIVERY CHARGE
========================================================= */

$deliveryCharge = isset($order['delivery_charge'])
    ? (float) $order['delivery_charge']
    : 0;


/* =========================================================
   ORDER DISCOUNT
========================================================= */

$orderDiscount = isset($order['discount'])
    ? (float) $order['discount']
    : 0;

if ($orderDiscount < 0) {
    $orderDiscount = 0;
}


/* =========================================================
   GET ORDER ITEMS
========================================================= */

/*
   Important:

   order_items.price is treated as the actual saved
   selling price at the time of purchase.

   We do NOT subtract the product discount again here.

   This prevents:

       350 - 10% = 315

   from becoming:

       315 - 10% again
   = 283.50
*/


$items_sql = "
    SELECT
        oi.id AS order_item_id,
        oi.product_id,
        oi.variant_id,
        oi.quantity,
        oi.price AS item_price,

        p.name AS product_name,
        p.image AS product_image,

        pv.size AS variant_size,
        pv.color AS variant_color,
        pv.sku AS variant_sku

    FROM order_items oi

    LEFT JOIN products p
        ON p.id = oi.product_id

    LEFT JOIN product_variants pv
        ON pv.id = oi.variant_id
        AND pv.product_id = oi.product_id

    WHERE oi.order_id = ?

    ORDER BY oi.id ASC
";


$items_stmt = mysqli_prepare(
    $conn,
    $items_sql
);


if (!$items_stmt) {
    die(
        "Unable to load order items: "
        . htmlspecialchars(mysqli_error($conn))
    );
}


mysqli_stmt_bind_param(
    $items_stmt,
    "i",
    $order_id
);


if (!mysqli_stmt_execute($items_stmt)) {

    mysqli_stmt_close($items_stmt);

    die(
        "Unable to load order items."
    );
}


$items = mysqli_stmt_get_result($items_stmt);

mysqli_stmt_close($items_stmt);


/* =========================================================
   CALCULATE SUBTOTAL
========================================================= */

$subtotal = 0;

$totalQuantity = 0;

$itemCount = 0;


/* =========================================================
   PREPARE ITEM DATA
========================================================= */

$orderItems = [];


while ($item = mysqli_fetch_assoc($items)) {

    $itemPrice = (float) (
        $item['item_price'] ?? 0
    );

    $quantity = (int) (
        $item['quantity'] ?? 0
    );


    if ($quantity < 1) {
        $quantity = 1;
    }


    if ($itemPrice < 0) {
        $itemPrice = 0;
    }


    $itemTotal =
        $itemPrice * $quantity;


    $item['display_price'] = $itemPrice;

    $item['display_quantity'] = $quantity;

    $item['display_total'] = $itemTotal;


    $subtotal += $itemTotal;

    $totalQuantity += $quantity;

    $itemCount++;


    $orderItems[] = $item;
}


/* =========================================================
   GRAND TOTAL
========================================================= */

/*
   Prefer the actual total saved when the order was placed.

   This is important because the invoice should show the
   same amount the customer actually ordered.
*/

if (
    isset($order['total']) &&
    $order['total'] !== null &&
    $order['total'] !== ''
) {

    $grandTotal = (float) $order['total'];

} else {

    $grandTotal =
        $subtotal
        + $deliveryCharge
        - $orderDiscount;
}


/* =========================================================
   SAFETY
========================================================= */

if ($grandTotal < 0) {
    $grandTotal = 0;
}


/* =========================================================
   LOGO PATH
========================================================= */

/*
   Bill settings saves the logo inside:

       admin/uploads/logos/

   This invoice file is inside the admin folder.

   Therefore the browser path is:

       uploads/logos/filename.png
*/

$logoPath = '';

if (!empty($businessLogo)) {

    $logoFile = basename(
        str_replace(
            ['\\', '/'],
            DIRECTORY_SEPARATOR,
            $businessLogo
        )
    );

    if ($logoFile !== '') {
        $logoPath =
            'uploads/logos/'
            . rawurlencode($logoFile);
    }
}


/* =========================================================
   CUSTOMER INFORMATION
========================================================= */

$customerName = $order['fullname'] ?? 'Customer';

$customerAddress = $order['address'] ?? '';

$customerCity = $order['city'] ?? '';

$customerProvince = $order['province'] ?? '';

$customerPhone = $order['phone'] ?? '';


/* =========================================================
   PAYMENT INFORMATION
========================================================= */

$paymentMethod = $order['payment_method']
    ?? '-';

$paymentStatus = $order['payment_status']
    ?? 'Pending';


/* =========================================================
   ORDER DATE
========================================================= */

$orderDate = '-';

if (!empty($order['created_at'])) {

    $timestamp = strtotime(
        $order['created_at']
    );

    if ($timestamp !== false) {

        $orderDate = date(
            'F d, Y',
            $timestamp
        );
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

    <title>
        Invoice #<?= htmlspecialchars($invoiceNumber) ?>
    </title>

    <link
        rel="stylesheet"
        href="css/invoice.css"
    >

</head>


<body>


<div class="invoice">


    <!-- =====================================================
         HEADER
    ====================================================== -->

    <div class="header">


        <div class="business-info">


            <?php if (!empty($logoPath)): ?>

                <img
                    src="<?= htmlspecialchars($logoPath) ?>"
                    alt="<?= htmlspecialchars($businessName) ?> Logo"
                    class="business-logo"
                    onerror="this.style.display='none';"
                >

            <?php endif; ?>


            <h1>

                <?= htmlspecialchars(
                    $businessName
                ) ?>

            </h1>


            <p>
                Natural Skincare &amp; Beauty
            </p>


            <?php if (!empty($businessAddress)): ?>

                <p>

                    <?= nl2br(
                        htmlspecialchars(
                            $businessAddress
                        )
                    ) ?>

                </p>

            <?php endif; ?>


            <?php if (!empty($businessPhone)): ?>

                <p>

                    Phone:
                    <?= htmlspecialchars(
                        $businessPhone
                    ) ?>

                </p>

            <?php endif; ?>


            <?php if (!empty($businessEmail)): ?>

                <p>

                    Email:
                    <?= htmlspecialchars(
                        $businessEmail
                    ) ?>

                </p>

            <?php endif; ?>


            <?php if (!empty($businessWebsite)): ?>

                <p>

                    <?= htmlspecialchars(
                        $businessWebsite
                    ) ?>

                </p>

            <?php endif; ?>


            <?php if (!empty($vatNumber)): ?>

                <p>

                    VAT:
                    <?= htmlspecialchars(
                        $vatNumber
                    ) ?>

                </p>

            <?php endif; ?>


        </div>


        <!-- =================================================
             INVOICE INFORMATION
        ================================================== -->

        <div class="invoice-info">

            <h2>
                INVOICE
            </h2>


            <p>

                <strong>
                    Invoice #
                </strong>

                <?= htmlspecialchars(
                    $invoiceNumber
                ) ?>

            </p>


            <p>

                <strong>
                    Date:
                </strong>

                <?= htmlspecialchars(
                    $orderDate
                ) ?>

            </p>


            <p>

                <strong>
                    Currency:
                </strong>

                <?= htmlspecialchars(
                    $currency
                ) ?>

            </p>

        </div>


    </div>


    <hr>


    <!-- =====================================================
         BILL TO
    ====================================================== -->

    <h3>
        Bill To
    </h3>


    <p class="customer-info">

        <strong>

            <?= htmlspecialchars(
                $customerName
            ) ?>

        </strong>


        <?php if (!empty($customerAddress)): ?>

            <br>

            <?= nl2br(
                htmlspecialchars(
                    $customerAddress
                )
            ) ?>

        <?php endif; ?>


        <?php if (!empty($customerCity)): ?>

            <br>

            <?= htmlspecialchars(
                $customerCity
            ) ?>

            <?php if (!empty($customerProvince)): ?>

                ,
                <?= htmlspecialchars(
                    $customerProvince
                ) ?>

            <?php endif; ?>

        <?php endif; ?>


        <?php if (!empty($customerPhone)): ?>

            <br>

            Phone:

            <?= htmlspecialchars(
                $customerPhone
            ) ?>

        <?php endif; ?>

    </p>


    <!-- =====================================================
         PRODUCTS
    ====================================================== -->

    <table>

        <thead>

            <tr>

                <th>
                    Product
                </th>

                <th>
                    Qty
                </th>

                <th>
                    Price
                </th>

                <th>
                    Total
                </th>

            </tr>

        </thead>


        <tbody>


        <?php if (!empty($orderItems)): ?>


            <?php foreach ($orderItems as $item): ?>

                <?php

                $itemPrice =
                    (float) $item['display_price'];

                $quantity =
                    (int) $item['display_quantity'];

                $itemTotal =
                    (float) $item['display_total'];

                $productName =
                    $item['product_name']
                    ?? 'Product';

                $variantSize =
                    trim(
                        (string) (
                            $item['variant_size']
                            ?? ''
                        )
                    );

                $variantColor =
                    trim(
                        (string) (
                            $item['variant_color']
                            ?? ''
                        )
                    );

                ?>


                <tr>


                    <!-- PRODUCT -->

                    <td>

                        <strong>

                            <?= htmlspecialchars(
                                $productName
                            ) ?>

                        </strong>


                        <?php if (
                            $variantSize !== '' ||
                            $variantColor !== ''
                        ): ?>

                            <div class="variant-info">

                                <?php if ($variantSize !== ''): ?>

                                    Size:
                                    <?= htmlspecialchars(
                                        $variantSize
                                    ) ?>

                                <?php endif; ?>


                                <?php if (
                                    $variantSize !== '' &&
                                    $variantColor !== ''
                                ): ?>

                                    &nbsp; | &nbsp;

                                <?php endif; ?>


                                <?php if ($variantColor !== ''): ?>

                                    Color:
                                    <?= htmlspecialchars(
                                        $variantColor
                                    ) ?>

                                <?php endif; ?>

                            </div>

                        <?php endif; ?>


                    </td>


                    <!-- QUANTITY -->

                    <td>

                        <?= $quantity ?>

                    </td>


                    <!-- PRICE -->

                    <td>

                        <?= invoiceMoney(
                            $itemPrice,
                            $currencySymbol
                        ) ?>

                    </td>


                    <!-- TOTAL -->

                    <td>

                        <?= invoiceMoney(
                            $itemTotal,
                            $currencySymbol
                        ) ?>

                    </td>


                </tr>


            <?php endforeach; ?>


        <?php else: ?>


            <tr>

                <td
                    colspan="4"
                    style="text-align:center;"
                >

                    No products found.

                </td>

            </tr>


        <?php endif; ?>


        </tbody>

    </table>


    <!-- =====================================================
         ORDER SUMMARY
    ====================================================== -->

    <div class="summary">


        <!-- SUBTOTAL -->

        <p>

            <strong>
                Subtotal
            </strong>

            <span>

                <?= invoiceMoney(
                    $subtotal,
                    $currencySymbol
                ) ?>

            </span>

        </p>


        <!-- DELIVERY -->

        <p>

            <strong>
                Delivery Charge
            </strong>

            <span>

                <?php if ($deliveryCharge > 0): ?>

                    <?= invoiceMoney(
                        $deliveryCharge,
                        $currencySymbol
                    ) ?>

                <?php else: ?>

                    Free

                <?php endif; ?>

            </span>

        </p>


        <!-- DISCOUNT -->

        <?php if (
            $showDiscount === 1 &&
            $orderDiscount > 0
        ): ?>

            <p class="discount-row">

                <strong>
                    Discount
                </strong>

                <span>

                    -
                    <?= invoiceMoney(
                        $orderDiscount,
                        $currencySymbol
                    ) ?>

                </span>

            </p>

        <?php endif; ?>


        <!-- GRAND TOTAL -->

        <h2>

            <strong>
                Grand Total
            </strong>

            <span>

                <?= invoiceMoney(
                    $grandTotal,
                    $currencySymbol
                ) ?>

            </span>

        </h2>


    </div>


    <!-- =====================================================
         PAYMENT
    ====================================================== -->

    <div class="payment">


        <p>

            <strong>
                Payment Method:
            </strong>

            <?= htmlspecialchars(
                $paymentMethod
            ) ?>

        </p>


        <p>

            <strong>
                Payment Status:
            </strong>

            <?= htmlspecialchars(
                $paymentStatus
            ) ?>

        </p>


    </div>


    <!-- =====================================================
         FOOTER
    ====================================================== -->

    <div class="footer">


        <p>

            Thank you for shopping with

            <strong>

                <?= htmlspecialchars(
                    $businessName
                ) ?>

            </strong>

            ❤️

        </p>


        <?php if (
            !empty($bill['footer_message'])
        ): ?>

            <p>

                <?= nl2br(
                    htmlspecialchars(
                        $bill['footer_message']
                    )
                ) ?>

            </p>

        <?php endif; ?>


    </div>


    <!-- =====================================================
         BUTTONS
    ====================================================== -->

    <div class="buttons">


        <button
            type="button"
            onclick="window.print()"
        >

            🖨 Print Invoice

        </button>


        <a
            href="order_details.php?id=<?= $order_id ?>"
        >

            ← Back

        </a>


    </div>


</div>


</body>

</html>