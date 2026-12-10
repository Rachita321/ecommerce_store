<?php

session_start();

/* =========================================
   ADMIN LOGIN CHECK
========================================= */

if (!isset($_SESSION['admin_id'])) {

    header("Location: Adminlogin.php");
    exit();

}


/* =========================================
   DATABASE CONNECTION
========================================= */

include "../php/db.php";


/* =========================================
   GET ORDER ID
========================================= */

$id = isset($_GET['id'])
    ? (int)$_GET['id']
    : 0;


if ($id <= 0) {

    die("Invalid Order ID.");

}


/* =========================================
   GET BILL SETTINGS
========================================= */

$settingsQuery = mysqli_query(
    $conn,
    "SELECT *
     FROM bill_settings
     WHERE id = 1
     LIMIT 1"
);


$bill = $settingsQuery
    ? mysqli_fetch_assoc($settingsQuery)
    : [];


/* =========================================
   BILL SETTINGS
========================================= */

$businessName =
    $bill['business_name']
    ?? 'GlowCare';

$businessLogo =
    $bill['logo']
    ?? '';

$phone =
    $bill['phone']
    ?? '';

$email =
    $bill['email']
    ?? '';

$website =
    $bill['website']
    ?? '';

$vatNumber =
    $bill['vat_number']
    ?? '';

$businessAddress =
    $bill['address']
    ?? 'Kathmandu, Nepal';

$invoicePrefix =
    $bill['invoice_prefix']
    ?? 'INV-';

$currency =
    $bill['currency']
    ?? 'NPR';


/* =========================================
   SHOW DISCOUNT SETTING
========================================= */

/*
 * Default is ON.
 *
 * If show_discount does not exist yet,
 * discount will still be displayed.
 */

$showDiscount =
    isset($bill['show_discount'])
        ? (int)$bill['show_discount']
        : 1;


/* =========================================
   CLEAN INVOICE PREFIX
========================================= */

$invoicePrefix = trim($invoicePrefix);

$invoicePrefix = preg_replace(
    '/[^A-Za-z\_-]/',
    '',
    $invoicePrefix
);

if ($invoicePrefix === '') {

    $invoicePrefix = 'INV-';

}


/* =========================================
   CURRENCY SYMBOL
========================================= */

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

        break;

}


/* =========================================
   FOOTER MESSAGE
========================================= */

$footerMessage =
    $bill['footer_message']
    ?? 'Thank you for shopping with GlowCare.';


/* =========================================
   GET ORDER
========================================= */

$orderQuery = mysqli_query(
    $conn,
    "
    SELECT
        o.*,
        u.name,
        u.email,
        u.phone,
        u.address AS user_address

    FROM orders o

    LEFT JOIN users u
        ON o.user_id = u.id

    WHERE o.id = '$id'

    LIMIT 1
    "
);


if (
    !$orderQuery ||
    mysqli_num_rows($orderQuery) == 0
) {

    die("Order not found.");

}


$order = mysqli_fetch_assoc($orderQuery);


/* =========================================
   CUSTOMER INFORMATION
========================================= */

$customerName =
    !empty($order['fullname'])
        ? $order['fullname']
        : (
            !empty($order['name'])
                ? $order['name']
                : 'Customer'
        );


$customerEmail =
    $order['email']
    ?? '';


$customerPhone =
    $order['phone']
    ?? '';


$customerAddress =
    !empty($order['address'])
        ? $order['address']
        : (
            $order['user_address']
            ?? ''
        );


/* =========================================
   GET ORDER ITEMS
========================================= */

$itemQuery = mysqli_query(
    $conn,
    "
    SELECT
        p.name,
        p.image,
        oi.quantity,
        oi.price

    FROM order_items oi

    LEFT JOIN products p
        ON oi.product_id = p.id

    WHERE oi.order_id = '$id'
    "
);


if (!$itemQuery) {

    die(
        "Unable to load order items: "
        . mysqli_error($conn)
    );

}


/* =========================================
   STORE ITEMS
========================================= */

$items = [];

$subtotal = 0;

$totalQuantity = 0;


while ($item = mysqli_fetch_assoc($itemQuery)) {

    /*
     * Price stored in order_items is treated
     * as the actual unit price paid for the item.
     */

    $price =
        (float)$item['price'];

    $quantity =
        (int)$item['quantity'];


    /*
     * Calculate item total once.
     */

    $itemTotal =
        $price * $quantity;


    $subtotal +=
        $itemTotal;

    $totalQuantity +=
        $quantity;


    $items[] = [

        'name' =>
            $item['name']
            ?? 'Product',

        'image' =>
            $item['image']
            ?? '',

        'quantity' =>
            $quantity,

        'price' =>
            $price,

        'total' =>
            $itemTotal

    ];

}


/* =========================================
   DELIVERY CHARGE
========================================= */

/*
 * If delivery charge was saved with
 * the order, use that value.
 *
 * Otherwise use current bill settings.
 */

if (
    isset($order['delivery_charge']) &&
    $order['delivery_charge'] !== null &&
    $order['delivery_charge'] !== ''
) {

    $deliveryCharge =
        (float)$order['delivery_charge'];

} else {

    $deliveryCharge =
        isset($bill['delivery_charge'])
            ? (float)$bill['delivery_charge']
            : 0;

}


/* =========================================
   DISCOUNT
========================================= */

/*
 * IMPORTANT:
 *
 * The discount is taken from the order.
 *
 * This means old orders are not changed
 * when product discounts are changed later.
 */

$discount =
    isset($order['discount'])
        ? (float)$order['discount']
        : 0;


/* =========================================
   TAX
========================================= */

/*
 * Your current checkout system does not
 * appear to store tax as part of the order.
 *
 * Therefore do not add tax again here.
 */

$tax = 0;


/* =========================================
   GRAND TOTAL
========================================= */

/*
 * Always prefer the total stored with
 * the order when available.
 *
 * This prevents bill settings from changing
 * historical invoice totals.
 */

if (
    isset($order['total']) &&
    $order['total'] !== null &&
    $order['total'] !== ''
) {

    $grandTotal =
        (float)$order['total'];

} else {

    $grandTotal =
        $subtotal
        + $deliveryCharge
        + $tax
        - $discount;

}


/* =========================================
   INVOICE NUMBER
========================================= */

$invoiceNumber =
    $invoicePrefix .
    str_pad(
        $order['id'],
        5,
        '0',
        STR_PAD_LEFT
    );


/* =========================================
   ORDER STATUS
========================================= */

$orderStatus =
    $order['tracking_status']
    ?? $order['status']
    ?? 'Order Placed';


/* =========================================
   PAYMENT STATUS
========================================= */

$paymentStatus =
    $order['payment_status']
    ?? 'Pending';


/* =========================================
   PAYMENT METHOD
========================================= */

$paymentMethod =
    $order['payment_method']
    ?? '-';


/* =========================================
   LOGO PATH
========================================= */

/*
 * Database examples:
 *
 * images/logo.png
 * admin/uploads/logos/glowcare_logo_xxx.png
 *
 * Since this invoice file is inside /admin/,
 * add ../ before the stored project path.
 */

$logoPath = '';

if (!empty($businessLogo)) {

    $logoPath =
        '../' .
        ltrim($businessLogo, '/\\');

}


/* =========================================
   MONEY FORMAT FUNCTION
========================================= */

function money($amount, $currencySymbol)
{
    return htmlspecialchars($currencySymbol)
        . number_format(
            (float)$amount,
            2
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
    Invoice #<?= htmlspecialchars($invoiceNumber) ?>
</title>


<link
    rel="stylesheet"
    href="css/admin.css"
>


<link
    rel="stylesheet"
    href="css/invoice.css"
>


<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

</head>


<body class="invoice-body">


<div id="invoice-page" class="invoice-page">

<div class="invoice-card">


<!-- =========================================
     HEADER
========================================= -->

<div class="invoice-header">


<div class="company">


<?php if (!empty($logoPath)): ?>

<img
    src="<?= htmlspecialchars($logoPath) ?>"
    class="logo"
    alt="Business Logo"
    onerror="this.style.display='none';"
>

<?php endif; ?>


<div>

<h1>
    <?= htmlspecialchars($businessName) ?>
</h1>


<?php if (!empty($website)): ?>

<p>
    <?= htmlspecialchars($website) ?>
</p>

<?php endif; ?>


<p>
    <?= nl2br(
        htmlspecialchars($businessAddress)
    ) ?>
</p>


<?php if (!empty($email)): ?>

<p>
    Email:
    <?= htmlspecialchars($email) ?>
</p>

<?php endif; ?>


<?php if (!empty($phone)): ?>

<p>
    Phone:
    <?= htmlspecialchars($phone) ?>
</p>

<?php endif; ?>


<?php if (!empty($vatNumber)): ?>

<p>
    VAT:
    <?= htmlspecialchars($vatNumber) ?>
</p>

<?php endif; ?>

</div>

</div>


<!-- =========================================
     INVOICE INFORMATION
========================================= -->

<div class="invoice-info">

<h2>
    INVOICE
</h2>


<table>


<tr>

<td>
    Invoice #
</td>

<td>
    <?= htmlspecialchars($invoiceNumber) ?>
</td>

</tr>


<tr>

<td>
    Order #
</td>

<td>
    <?= htmlspecialchars(
        $order['order_number']
        ?? ''
    ) ?>
</td>

</tr>


<tr>

<td>
    Date
</td>

<td>

<?php

if (!empty($order['created_at'])) {

    echo date(
        "d M Y",
        strtotime($order['created_at'])
    );

} else {

    echo '-';

}

?>

</td>

</tr>


<tr>

<td>
    Status
</td>

<td>

<span
    class="tracking-badge
    <?= htmlspecialchars(
        strtolower(
            str_replace(
                ' ',
                '-',
                $orderStatus
            )
        )
    ) ?>"
>

<?= htmlspecialchars($orderStatus) ?>

</span>

</td>

</tr>


</table>

</div>

</div>


<!-- =========================================
     ORDER SUMMARY BOXES
========================================= -->

<div class="order-summary">


<div class="summary-box">

<h4>
    Tracking
</h4>

<p>
    <?= htmlspecialchars($orderStatus) ?>
</p>

</div>


<div class="summary-box">

<h4>
    Payment
</h4>

<p>
    <?= htmlspecialchars($paymentStatus) ?>
</p>

</div>


<div class="summary-box">

<h4>
    Method
</h4>

<p>
    <?= htmlspecialchars($paymentMethod) ?>
</p>

</div>


<div class="summary-box">

<h4>
    Items
</h4>

<p>
    <?= $totalQuantity ?>
</p>

</div>


</div>


<!-- =========================================
     CUSTOMER + PAYMENT
========================================= -->

<div class="invoice-grid">


<!-- CUSTOMER -->

<div class="info-box">

<h3>

<i class="fas fa-user"></i>

Customer Information

</h3>


<p>

<strong>
    <?= htmlspecialchars($customerName) ?>
</strong>

</p>


<?php if (!empty($customerEmail)): ?>

<p>

<i class="fas fa-envelope"></i>

<?= htmlspecialchars($customerEmail) ?>

</p>

<?php endif; ?>


<?php if (!empty($customerPhone)): ?>

<p>

<i class="fas fa-phone"></i>

<?= htmlspecialchars($customerPhone) ?>

</p>

<?php endif; ?>


<?php if (!empty($customerAddress)): ?>

<p>

<i class="fas fa-location-dot"></i>

<?= nl2br(
    htmlspecialchars($customerAddress)
) ?>

</p>

<?php endif; ?>

</div>


<!-- PAYMENT -->

<div class="info-box">

<h3>

<i class="fas fa-credit-card"></i>

Payment Information

</h3>


<p>

<strong>
    Method:
</strong>

<?= htmlspecialchars($paymentMethod) ?>

</p>


<p>

<strong>
    Status:
</strong>

<span
    class="payment-badge
    <?= htmlspecialchars(
        strtolower(
            str_replace(
                ' ',
                '-',
                $paymentStatus
            )
        )
    ) ?>"
>

<?= htmlspecialchars($paymentStatus) ?>

</span>

</p>


<p>

<strong>
    Currency:
</strong>

<?= htmlspecialchars($currency) ?>

</p>

</div>

</div>


<!-- =========================================
     ORDER ITEMS
========================================= -->

<div class="invoice-products">

<h3>
    Order Items
</h3>


<table>

<thead>

<tr>

<th>
    Image
</th>

<th>
    Product
</th>

<th>
    Unit Price
</th>

<th>
    Quantity
</th>

<th>
    Total
</th>

</tr>

</thead>


<tbody>


<?php if (empty($items)): ?>

<tr>

<td
    colspan="5"
    style="text-align:center;"
>

No items found.

</td>

</tr>

<?php endif; ?>


<?php foreach ($items as $item): ?>

<tr>


<td>

<?php

$productImage = trim(
    $item['image']
);

if ($productImage !== '') {

    /*
     * If database stores only:
     * facewash.jpg
     *
     * use ../images/facewash.jpg
     */

    if (
        strpos(
            $productImage,
            '/'
        ) === false &&
        strpos(
            $productImage,
            '\\'
        ) === false
    ) {

        $productImagePath =
            '../images/' .
            $productImage;

    } else {

        /*
         * If database already stores
         * a project-relative path.
         */

        $productImagePath =
            '../' .
            ltrim(
                $productImage,
                '/\\'
            );

    }

} else {

    $productImagePath =
        '../images/no-image.png';

}

?>

<img
    src="<?= htmlspecialchars($productImagePath) ?>"
    class="product-img"
    alt="<?= htmlspecialchars(
        $item['name']
    ) ?>"
    onerror="this.src='../images/no-image.png';"
>

</td>


<td>

<?= htmlspecialchars(
    $item['name']
) ?>

</td>


<td>

<?= money(
    $item['price'],
    $currencySymbol
) ?>

</td>


<td>

<?= (int)$item['quantity'] ?>

</td>


<td>

<strong>

<?= money(
    $item['total'],
    $currencySymbol
) ?>

</strong>

</td>


</tr>

<?php endforeach; ?>


</tbody>

</table>

</div>


<!-- =========================================
     ORDER TOTAL
========================================= -->

<div class="invoice-total">

<h3>
    Order Summary
</h3>


<table>


<!-- SUBTOTAL -->

<tr>

<td>
    Subtotal
</td>

<td>

<?= money(
    $subtotal,
    $currencySymbol
) ?>

</td>

</tr>


<!-- DELIVERY -->

<tr>

<td>
    Delivery Charge
</td>

<td>

<?php if ($deliveryCharge <= 0): ?>

    FREE

<?php else: ?>

    <?= money(
        $deliveryCharge,
        $currencySymbol
    ) ?>

<?php endif; ?>

</td>

</tr>


<!-- =========================================
     DISCOUNT
========================================= -->

<?php if ($showDiscount === 1 && $discount > 0): ?>

<tr class="discount-row">

<td>
    Discount
</td>

<td class="discount-value">

-
<?= money(
    $discount,
    $currencySymbol
) ?>

</td>

</tr>

<?php endif; ?>


<!-- GRAND TOTAL -->

<tr class="grand-total">

<td>
    Grand Total
</td>

<td>

<?= money(
    $grandTotal,
    $currencySymbol
) ?>

</td>

</tr>


</table>

</div>


<!-- =========================================
     FOOTER
========================================= -->

<div class="thank-you">

<h2>
    Thank You!
</h2>


<p>

<?= nl2br(
    htmlspecialchars($footerMessage)
) ?>

</p>

</div>


<!-- =========================================
     BUTTONS
========================================= -->

<div class="invoice-buttons">


<button
    onclick="window.print();"
    class="print-btn"
>

<i class="fas fa-print"></i>

Print Invoice

</button>


<a
    href="track_order_admin.php?id=<?= $id ?>"
    class="track-btn"
>

<i class="fas fa-location-dot"></i>

Track Order

</a>


<a
    href="orders.php"
    class="back-btn"
>

<i class="fas fa-arrow-left"></i>

Back to Orders

</a>


</div>


</div>

</div>


</body>

</html>