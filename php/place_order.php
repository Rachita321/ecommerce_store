<?php
/* =========================================================
   PLACE ORDER — FIXED DIRECT INSERT
========================================================= */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id']) || (int) $_SESSION['user_id'] <= 0) {
    header('Location: ../login.php');
    exit();
}
$user_id = (int) $_SESSION['user_id'];

// Verify CSRF
verify_csrf();

$payment_method = $_POST['payment_method'] ?? 'Cash on Delivery';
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

/* =========================================================
   REBUILD CART FROM DB
========================================================= */
$items = [];
$subtotal = 0.0;

$checkout_mode = $_POST['checkout_mode'] ?? 'cart';
$buy_now_id = (int) ($_POST['buy_now_product_id'] ?? 0);
$buy_now_variant_id = (int) ($_POST['buy_now_variant_id'] ?? 0);
$buy_now_quantity = max(1, (int) ($_POST['buy_now_quantity'] ?? 1));

if ($checkout_mode === 'buy_now' && $buy_now_id > 0) {
    $stmt = $conn->prepare("SELECT id, price, discount FROM products WHERE id = ? AND status = 'active' LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $buy_now_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else { $product = null; }

    if ($product) {
        if ($buy_now_variant_id > 0) {
            $v_stmt = $conn->prepare("SELECT id, price, discount FROM product_variants WHERE id = ? AND product_id = ? AND status = 'active' LIMIT 1");
            if ($v_stmt) {
                $v_stmt->bind_param("ii", $buy_now_variant_id, $buy_now_id);
                $v_stmt->execute();
                $variant = $v_stmt->get_result()->fetch_assoc();
                $v_stmt->close();
            } else { $variant = null; }
            
            if ($variant) {
                $orig = (float)$variant['price'];
                $disc = (float)$variant['discount'];
                $final = calculateFinalPrice($orig, $disc);
                $items[] = ['product_id' => $buy_now_id, 'variant_id' => $buy_now_variant_id, 'quantity' => $buy_now_quantity, 'price' => $final, 'original_price' => $orig, 'discount' => $disc];
                $subtotal += $final * $buy_now_quantity;
            }
        } else {
            $orig = (float)$product['price'];
            $disc = (float)$product['discount'];
            $final = calculateFinalPrice($orig, $disc);
            $items[] = ['product_id' => $buy_now_id, 'variant_id' => null, 'quantity' => $buy_now_quantity, 'price' => $final, 'original_price' => $orig, 'discount' => $disc];
            $subtotal += $final * $buy_now_quantity;
        }
    }
} else {
    $cart_stmt = $conn->prepare("
        SELECT c.product_id, c.variant_id, c.quantity, p.price AS p_price, p.discount AS p_disc, pv.price AS v_price, pv.discount AS v_disc
        FROM cart c
        INNER JOIN products p ON c.product_id = p.id
        LEFT JOIN product_variants pv ON c.variant_id = pv.id
        WHERE c.user_id = ?
    ");
    if ($cart_stmt) {
        $cart_stmt->bind_param("i", $user_id);
        $cart_stmt->execute();
        $cart_res = $cart_stmt->get_result();

        while ($row = $cart_res->fetch_assoc()) {
            $qty = (int)$row['quantity'];
            if (!empty($row['variant_id'])) {
                $orig = (float)$row['v_price'];
                $disc = (float)$row['v_disc'];
                $vid  = (int)$row['variant_id'];
            } else {
                $orig = (float)$row['p_price'];
                $disc = (float)$row['p_disc'];
                $vid  = null;
            }
            $final = calculateFinalPrice($orig, $disc);
            $items[] = ['product_id' => (int)$row['product_id'], 'variant_id' => $vid, 'quantity' => $qty, 'price' => $final, 'original_price' => $orig, 'discount' => $disc];
            $subtotal += $final * $qty;
        }
        $cart_stmt->close();
    }
}

if (empty($items)) {
    $_SESSION['checkout_error'] = 'Your cart is empty or items are unavailable.';
    header('Location: ../cart.php');
    exit();
}

$subtotal = round($subtotal, 2);
$delivery_charge = ($subtotal >= 2999.00) ? 0.00 : 200.00;
$total = round($subtotal + $delivery_charge, 2);

/* =========================================================
   CREATE ORDER IN DB
========================================================= */
$order_number = 'ORD-' . strtoupper(uniqid());
$pay_status = ($payment_method === 'eSewa') ? 'pending' : 'unpaid';

$conn->begin_transaction();

try {
    // Escape strings manually for safety
    $u_id = (int) $user_id;
    $o_num = $conn->real_escape_string($order_number);
    $f_name = $conn->real_escape_string($delivery['fullname']);
    $f_phone = $conn->real_escape_string($delivery['phone']);
    $f_prov = $conn->real_escape_string($delivery['province']);
    $f_city = $conn->real_escape_string($delivery['city']);
    $f_addr = $conn->real_escape_string($delivery['address']);
    $p_method = $conn->real_escape_string($payment_method);
    $p_status = $conn->real_escape_string($pay_status);
    $t_total = (float) $total;
    $d_charge = (float) $delivery_charge;

    // 1. Insert order directly (Bypassing bind_param entirely)
    $sql_order = "INSERT INTO orders 
        (user_id, order_number, fullname, phone, province, city, address, payment_method, payment_status, total, delivery_charge, created_at) 
        VALUES ($u_id, '$o_num', '$f_name', '$f_phone', '$f_prov', '$f_city', '$f_addr', '$p_method', '$p_status', $t_total, $d_charge, NOW())";
    
    if (!$conn->query($sql_order)) {
        throw new Exception("Orders insert failed: " . $conn->error);
    }
    $order_id = $conn->insert_id;

    // 2. Insert into `order_items`
    foreach ($items as $it) {
        $p_id  = (int) $it['product_id'];
        $qty   = (int) $it['quantity'];
        $price = (float) $it['price'];
        $orig  = (float) $it['original_price'];
        $disc  = (float) $it['discount'];
        $v_id  = !empty($it['variant_id']) ? (int)$it['variant_id'] : 'NULL';

        $sql_item = "INSERT INTO order_items (order_id, product_id, variant_id, quantity, price, original_price, discount) 
                     VALUES ($order_id, $p_id, $v_id, $qty, $price, $orig, $disc)";
        
        if (!$conn->query($sql_item)) {
            throw new Exception("Order item insert failed: " . $conn->error);
        }

        // Deduct Stock
        if ($v_id !== 'NULL') {
            $conn->query("UPDATE product_variants SET stock = stock - $qty WHERE id = $v_id");
            $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $p_id");
        } else {
            $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $p_id");
        }
    }

    // 3. Clear Cart
    $conn->query("DELETE FROM cart WHERE user_id = $u_id");

    // 4. Notification
    $notif_title = "New Order (" . $payment_method . ")";
    $notif_msg   = "A new order (#" . $order_id . ") has been placed.";
    $notif_link  = "order_details.php?id=" . $order_id;
    
    $sql_notif = "INSERT INTO notifications (order_id, title, message, link, recipient_type, is_read, created_at) 
                  VALUES ($order_id, '$notif_title', '$notif_msg', '$notif_link', 'admin', 0, NOW())";
    $conn->query($sql_notif);

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['checkout_error'] = 'Database Error: ' . $e->getMessage();
    header('Location: ../checkout.php');
    exit();
}

/* =========================================================
   REDIRECT
========================================================= */
if ($payment_method === 'Cash on Delivery') {
    header('Location: ../order_success.php?id=' . $order_id);
    exit();
}

/* ESEWA REDIRECT */
$esewa = require __DIR__ . '/../includes/esewa_config.php';
$amount            = number_format($total, 2, '.', '');
$tax_amount        = '0';
$total_amount      = $amount;
$product_charge    = '0';
$delivery_charge_s = '0';
$transaction_uuid  = 'ORD-' . $order_id . '-' . uniqid();
$product_code      = $esewa['product_code'];
$message   = "total_amount={$total_amount},transaction_uuid={$transaction_uuid},product_code={$product_code}";
$signature = base64_encode(hash_hmac('sha256', $message, $esewa['secret_key'], true));
$upd = $conn->prepare("UPDATE orders SET transaction_uuid = ? WHERE id = ?");
if ($upd) {
    $upd->bind_param("si", $transaction_uuid, $order_id);
    $upd->execute();
    $upd->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Redirecting to eSewa…</title>
    <style>
        body { font-family: sans-serif; display:flex; align-items:center; justify-content:center; height:100vh; margin:0; background:#fafafa; }
        .box { text-align:center; }
        .spinner { width:36px; height:36px; border:4px solid #ddd; border-top-color:#60BB46; border-radius:50%; animation:spin 0.9s linear infinite; margin:0 auto 14px; }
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