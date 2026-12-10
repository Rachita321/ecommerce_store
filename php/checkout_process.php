<?php
/* =========================================================
   PLACE ORDER — routes to eSewa or finalizes COD
========================================================= */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/checkout_helpers.php';
require_once __DIR__ . '/db.php';

/* ---------- Auth ---------- */
if (empty($_SESSION['user_id']) || (int) $_SESSION['user_id'] <= 0) {
    header('Location: ../login.php');
    exit();
}
$user_id = (int) $_SESSION['user_id'];

/* ---------- CSRF ---------- */
// Uses verify_csrf() from includes/csrf.php
verify_csrf();

/* ---------- Payment method ---------- */
$payment_method = $_POST['payment_method'] ?? 'Cash on Delivery';
$allowed = ['Cash on Delivery', 'eSewa'];
if (!in_array($payment_method, $allowed, true)) {
    $_SESSION['checkout_error'] = 'Invalid payment method.';
    header('Location: ../checkout.php');
    exit();
}

/* ---------- Delivery info ---------- */
$delivery = [
    'fullname' => trim((string) ($_POST['fullname'] ?? '')),
    'phone'    => trim((string) ($_POST['phone']    ?? '')),
    'province' => trim((string) ($_POST['province'] ?? '')),
    'city'     => trim((string) ($_POST['city']     ?? '')),
    'address'  => trim((string) ($_POST['address']  ?? '')),
];

foreach ($delivery as $field => $val) {
    if ($val === '') {
        $_SESSION['checkout_error'] = 'Please fill in all delivery fields.';
        header('Location: ../checkout.php');
        exit();
    }
}

/* ---------- Rebuild cart from DB (never trust POST prices) ---------- */
$items = rebuild_checkout_items($conn, $user_id, $_POST);

if (empty($items)) {
    $_SESSION['checkout_error'] = 'Your cart is empty or items are unavailable.';
    header('Location: ../cart.php');
    exit();
}

/* ---------- Totals (server-side truth) ---------- */
$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += $it['price'] * $it['quantity'];
}
$subtotal = round($subtotal, 2);

$free_limit      = 2999.00;
$delivery_charge = ($subtotal >= $free_limit) ? 0.00 : get_delivery_charge($conn);
$total           = round($subtotal + $delivery_charge, 2);

/* ---------- Create pending order ---------- */
$order_id = create_pending_order(
    $conn,
    $user_id,
    $items,
    $delivery,
    $payment_method,
    $subtotal,
    $delivery_charge,
    $total
);

if ($order_id <= 0) {
    // The error message from the database is now saved in $_SESSION['checkout_error']
    header('Location: ../checkout.php');
    exit();
}

/* =========================================================
   CASH ON DELIVERY — finalize immediately
========================================================= */
if ($payment_method === 'Cash on Delivery') {

    $ok = finalize_order($conn, $order_id, $user_id, 'pending', '');

    if (!$ok) {
        header('Location: ../checkout.php');
        exit();
    }

    header('Location: ../order_details.php?id=' . $order_id . '&success=1');
    exit();
}

/* =========================================================
   ESEWA — build signed payload and auto-submit
========================================================= */
$esewa = require __DIR__ . '/../includes/esewa_config.php';

$amount            = number_format($total, 2, '.', '');
$tax_amount        = '0';
$total_amount      = $amount;
$product_charge    = '0';
$delivery_charge_s = '0';
$transaction_uuid  = 'ORD-' . $order_id . '-' . time();

$product_code = $esewa['product_code'];

/* Signature message per eSewa v2 spec */
$message   = "total_amount={$total_amount},transaction_uuid={$transaction_uuid},product_code={$product_code}";
$signature = base64_encode(
    hash_hmac('sha256', $message, $esewa['secret_key'], true)
);

/* Store uuid on the order so success handler can match it */
$upd = $conn->prepare("UPDATE orders SET transaction_uuid = ? WHERE id = ?");
if ($upd) {
    $upd->bind_param("si", $transaction_uuid, $order_id);
    $upd->execute();
    $upd->close();
}

/* Render auto-submitting form */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Redirecting to eSewa…</title>
    <style>
        body { font-family: sans-serif; display:flex; align-items:center;
               justify-content:center; height:100vh; margin:0; background:#fafafa; }
        .box { text-align:center; }
        .spinner { width:36px; height:36px; border:4px solid #ddd;
                   border-top-color:#60BB46; border-radius:50%;
                   animation:spin 0.9s linear infinite; margin:0 auto 14px; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="box">
        <div class="spinner"></div>
        <p>Redirecting to eSewa. Please wait…</p>
    </div>

    <form id="esewaForm" action="<?= htmlspecialchars($esewa['endpoint'], ENT_QUOTES) ?>" method="POST">
        <input type="hidden" name="amount"                    value="<?= htmlspecialchars($amount, ENT_QUOTES) ?>">
        <input type="hidden" name="tax_amount"                value="<?= htmlspecialchars($tax_amount, ENT_QUOTES) ?>">
        <input type="hidden" name="total_amount"              value="<?= htmlspecialchars($total_amount, ENT_QUOTES) ?>">
        <input type="hidden" name="transaction_uuid"          value="<?= htmlspecialchars($transaction_uuid, ENT_QUOTES) ?>">
        <input type="hidden" name="product_code"              value="<?= htmlspecialchars($product_code, ENT_QUOTES) ?>">
        <input type="hidden" name="product_service_charge"    value="<?= htmlspecialchars($product_charge, ENT_QUOTES) ?>">
        <input type="hidden" name="product_delivery_charge"   value="<?= htmlspecialchars($delivery_charge_s, ENT_QUOTES) ?>">
        <input type="hidden" name="success_url"               value="<?= htmlspecialchars($esewa['success_url'], ENT_QUOTES) ?>">
        <input type="hidden" name="failure_url"               value="<?= htmlspecialchars($esewa['failure_url'], ENT_QUOTES) ?>">
        <input type="hidden" name="signed_field_names"        value="total_amount,transaction_uuid,product_code">
        <input type="hidden" name="signature"                 value="<?= htmlspecialchars($signature, ENT_QUOTES) ?>">
    </form>

    <script>document.getElementById('esewaForm').submit();</script>
</body>
</html>
<?php
exit();