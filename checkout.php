<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php'; 
require_once __DIR__ . '/php/db.php';

if (!isset($_SESSION['user_id']) || (int) $_SESSION['user_id'] <= 0) {
    header('Location: login.php');
    exit();
}
$user_id = (int) $_SESSION['user_id'];

$user = ['name'=>'', 'phone'=>'', 'province'=>'', 'city'=>'', 'address'=>''];
$userStmt = $conn->prepare("SELECT name, phone, province, city, address FROM users WHERE id = ? LIMIT 1");
if ($userStmt) {
    $userStmt->bind_param("i", $user_id);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    if ($userResult && $userResult->num_rows > 0) {
        $userData = $userResult->fetch_assoc();
        $user['name']     = $userData['name']     ?? '';
        $user['phone']    = $userData['phone']    ?? '';
        $user['province'] = $userData['province'] ?? '';
        $user['city']     = $userData['city']     ?? '';
        $user['address']  = $userData['address']  ?? '';
    }
    $userStmt->close();
}

$delivery_charge_from_settings = 200.00;
$settingsResult = mysqli_query($conn, "SELECT delivery_charge FROM bill_settings WHERE id = 1 LIMIT 1");
if ($settingsResult) {
    $settingsRow = mysqli_fetch_assoc($settingsResult);
    if ($settingsRow && isset($settingsRow['delivery_charge'])) {
        $delivery_charge_from_settings = (float) $settingsRow['delivery_charge'];
    }
}

$buy_now_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$buy_now_variant_id = isset($_GET['variant_id']) ? (int) $_GET['variant_id'] : 0;
$buy_now_quantity = isset($_GET['quantity']) ? (int) $_GET['quantity'] : 1;
if ($buy_now_quantity < 1) $buy_now_quantity = 1;

$checkout_items = [];
$checkout_mode  = '';
$total          = 0.0;

if ($buy_now_id > 0) {
    $checkout_mode = 'buy_now';
    $stmt = $conn->prepare("SELECT id, name, image, price, discount, stock, status FROM products WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $buy_now_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else { $product = null; }
    
    if (!$product || strtolower($product['status']) !== 'active') { header("Location: products.php"); exit(); }

    if ($buy_now_variant_id > 0) {
        $v_stmt = $conn->prepare("SELECT id, product_id, sku, size, color, price, discount, stock, status FROM product_variants WHERE id = ? AND product_id = ? LIMIT 1");
        if ($v_stmt) {
            $v_stmt->bind_param("ii", $buy_now_variant_id, $buy_now_id);
            $v_stmt->execute();
            $variant = $v_stmt->get_result()->fetch_assoc();
            $v_stmt->close();
        } else { $variant = null; }
        
        if (!$variant || strtolower($variant['status']) !== 'active') { header("Location: product_details.php?id=" . $buy_now_id); exit(); }

        $variant_stock = (int) $variant['stock'];
        if ($variant_stock <= 0) { header("Location: product_details.php?id=" . $buy_now_id . "&error=out_of_stock"); exit(); }
        if ($buy_now_quantity > $variant_stock) { header("Location: product_details.php?id=" . $buy_now_id . "&error=stock_limit"); exit(); }

        $original_price = (float) $variant['price'];
        $discount       = max(0, min(100, (float) $variant['discount']));
        $final_price    = calculateFinalPrice($original_price, $discount);

        $variant_image = '';
        $img_stmt = $conn->prepare("SELECT image FROM variant_images WHERE variant_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
        if ($img_stmt) {
            $img_stmt->bind_param("i", $buy_now_variant_id);
            $img_stmt->execute();
            $img_row = $img_stmt->get_result()->fetch_assoc();
            if ($img_row && !empty($img_row['image'])) { $variant_image = $img_row['image']; }
            $img_stmt->close();
        }
        if ($variant_image === '') { $variant_image = $product['image'] ?? ''; }

        $checkout_items[] = [
            'id' => (int) $product['id'], 'variant_id' => (int) $variant['id'], 'name' => $product['name'], 'image' => trim((string) $variant_image),
            'price' => $final_price, 'original_price' => $original_price, 'discount' => $discount, 'size' => $variant['size'] ?? '',
            'color' => $variant['color'] ?? '', 'sku' => $variant['sku'] ?? '', 'stock' => $variant_stock, 'quantity' => $buy_now_quantity
        ];
    } else {
        $product_stock = (int) $product['stock'];
        if ($product_stock <= 0) { header("Location: product_details.php?id=" . $buy_now_id . "&error=out_of_stock"); exit(); }
        if ($buy_now_quantity > $product_stock) { header("Location: product_details.php?id=" . $buy_now_id . "&error=stock_limit"); exit(); }

        $original_price = (float) $product['price'];
        $discount       = max(0, min(100, (float) $product['discount']));
        $final_price    = calculateFinalPrice($original_price, $discount);

        $checkout_items[] = [
            'id' => (int) $product['id'], 'variant_id' => null, 'name' => $product['name'], 'image' => trim((string) ($product['image'] ?? '')),
            'price' => $final_price, 'original_price' => $original_price, 'discount' => $discount, 'size' => '', 'color' => '', 'sku' => '', 'stock' => $product_stock, 'quantity' => $buy_now_quantity
        ];
    }
} else {
    $checkout_mode = 'cart';
    $cart_stmt = $conn->prepare("
        SELECT c.id AS cart_id, c.product_id, c.variant_id, c.quantity, p.name AS product_name, p.image AS product_image, p.price AS product_price, p.discount AS product_discount, p.stock AS product_stock, p.status AS product_status,
               pv.id AS actual_variant_id, pv.sku AS variant_sku, pv.size AS variant_size, pv.color AS variant_color, pv.price AS variant_price, pv.discount AS variant_discount, pv.stock AS variant_stock, pv.status AS variant_status
        FROM cart c 
        INNER JOIN products p ON c.product_id = p.id 
        LEFT JOIN product_variants pv ON c.variant_id = pv.id 
        WHERE c.user_id = ? 
        ORDER BY c.id DESC
    ");
    if (!$cart_stmt) { die("Cart query failed: " . $conn->error); }
    
    $cart_stmt->bind_param("i", $user_id);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();
    
    if (!$cart_result || $cart_result->num_rows === 0) { $cart_stmt->close(); header("Location: cart.php"); exit(); }

    while ($row = $cart_result->fetch_assoc()) {
        $product_id = (int) $row['product_id'];
        $quantity   = (int) $row['quantity'];
        if ($product_id <= 0 || $quantity < 1) continue;
        if (strtolower($row['product_status']) !== 'active') continue;

        $item_original_price = (float) $row['product_price'];
        $item_discount       = max(0, min(100, (float) $row['product_discount']));
        $item_stock          = (int) $row['product_stock'];
        $item_image          = trim((string) ($row['product_image'] ?? ''));
        $item_variant_id     = null; $item_size = ''; $item_color = ''; $item_sku = '';

        if (!empty($row['variant_id']) && (int) $row['variant_id'] > 0 && !empty($row['actual_variant_id'])) {
            $cart_variant_id   = (int) $row['variant_id'];
            $actual_variant_id = (int) ($row['actual_variant_id'] ?? 0);
            
            if ($actual_variant_id > 0 && $actual_variant_id === $cart_variant_id) {
                if (strtolower($row['variant_status']) === 'active') {
                    $item_stock = (int) $row['variant_stock'];
                    if ($item_stock > 0 && $quantity <= $item_stock) {
                        $item_original_price = (float) $row['variant_price'];
                        $item_discount       = max(0, min(100, (float) $row['variant_discount']));
                        $item_variant_id     = $cart_variant_id;
                        $item_size           = $row['variant_size'] ?? '';
                        $item_color          = $row['variant_color'] ?? '';
                        $item_sku            = $row['variant_sku'] ?? '';

                        $vimg_stmt = $conn->prepare("SELECT image FROM variant_images WHERE variant_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
                        if ($vimg_stmt) {
                            $vimg_stmt->bind_param("i", $cart_variant_id);
                            $vimg_stmt->execute();
                            $vimg_row = $vimg_stmt->get_result()->fetch_assoc();
                            if ($vimg_row && !empty($vimg_row['image'])) {
                                $item_image = trim((string) $vimg_row['image']);
                            }
                            $vimg_stmt->close();
                        }
                    } else { continue; }
                } else { continue; }
            } else { continue; }
        } else {
            if ($item_stock <= 0 || $quantity > $item_stock) continue;
        }

        $item_final_price = calculateFinalPrice($item_original_price, $item_discount);

        $checkout_items[] = [
            'id' => $product_id, 'variant_id' => $item_variant_id, 'name' => $row['product_name'] ?? 'Product', 'image' => $item_image,
            'price' => $item_final_price, 'original_price' => $item_original_price, 'discount' => $item_discount, 'size' => $item_size,
            'color' => $item_color, 'sku' => $item_sku, 'stock' => $item_stock, 'quantity' => $quantity
        ];
    }
    $cart_stmt->close();
    if (empty($checkout_items)) { header("Location: cart.php"); exit(); }
}

$subtotal = 0.0;
foreach ($checkout_items as $item) { $subtotal += $item['price'] * $item['quantity']; }
$subtotal = round($subtotal, 2);

$free_delivery_limit = 2999.00;
$delivery_is_free    = ($subtotal >= $free_delivery_limit);
$delivery_charge = $delivery_is_free ? 0.00 : $delivery_charge_from_settings;
$total           = round($subtotal + $delivery_charge, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | GlowCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/navbar.css"><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/checkout.css"><link rel="stylesheet" href="css/footer.css">
</head>
<body>
<?php include "includes/header.php"; ?>
<main class="checkout-page">
    <section class="checkout-header-section">
        <div class="checkout-header-inner">
            <nav class="checkout-breadcrumb">
                <a href="index.php">Home</a><span>›</span><a href="cart.php">Shopping Bag</a><span>›</span><span class="current">Checkout</span>
            </nav>
            <h1 class="checkout-title">Checkout</h1>
            <p class="checkout-subtitle">Complete your order — it only takes a minute.</p>
        </div>
    </section>

    <?php if (!empty($_SESSION['checkout_error'])): ?>
        <div class="checkout-container">
            <div class="checkout-alert"><i class="bi bi-exclamation-triangle-fill"></i><span><?= e($_SESSION['checkout_error']); ?></span></div>
        </div>
        <?php unset($_SESSION['checkout_error']); ?>
    <?php endif; ?>

    <section class="checkout-container">
        <form id="checkoutForm" action="php/place_order.php" method="POST">
            <?= csrf_field(); ?>
            <input type="hidden" name="checkout_mode" value="<?= e($checkout_mode); ?>">
            <input type="hidden" name="buy_now_product_id" value="<?= (int) $buy_now_id; ?>">
            <input type="hidden" name="buy_now_variant_id" value="<?= (int) $buy_now_variant_id; ?>">
            <input type="hidden" name="buy_now_quantity" value="<?= (int) $buy_now_quantity; ?>">
            <div class="checkout-layout">
                <div class="checkout-form-column">
                    <div class="checkout-card">
                        <h2 class="checkout-card-title"><i class="bi bi-person-circle"></i> Delivery Information</h2>
                        <div class="checkout-field">
                            <label for="fullname">Full Name</label>
                            <input type="text" class="checkout-input" id="fullname" name="fullname" placeholder="Enter your full name" value="<?= e($user['name']); ?>" required maxlength="100" autocomplete="name">
                        </div>
                        <div class="checkout-field">
                            <label for="phone">Phone Number</label>
                            <input type="tel" class="checkout-input" id="phone" name="phone" placeholder="Enter your phone number" value="<?= e($user['phone']); ?>" required maxlength="20" autocomplete="tel">
                        </div>
                        <div class="checkout-row">
                            <div class="checkout-field"><label for="province">Province</label><input type="text" class="checkout-input" id="province" name="province" placeholder="Enter your province" value="<?= e($user['province']); ?>" required maxlength="100" autocomplete="address-level1"></div>
                            <div class="checkout-field"><label for="city">City</label><input type="text" class="checkout-input" id="city" name="city" placeholder="Enter your city" value="<?= e($user['city']); ?>" required maxlength="100" autocomplete="address-level2"></div>
                        </div>
                        <div class="checkout-field">
                            <label for="address">Delivery Address</label>
                            <textarea class="checkout-input checkout-textarea" id="address" name="address" rows="4" placeholder="Enter your complete delivery address" required maxlength="500" autocomplete="street-address"><?= e($user['address']); ?></textarea>
                        </div>
                        <h2 class="checkout-card-title checkout-payment-title"><i class="bi bi-credit-card"></i> Payment Method</h2>
                        <div class="checkout-field">
                            <label for="payment_method">Select Payment Method</label>
                            <select name="payment_method" id="payment_method" class="checkout-input checkout-select" required>
                                <option value="Cash on Delivery" selected>Cash on Delivery</option>
                                <option value="eSewa">eSewa</option>
                            </select>
                            <p class="checkout-help"><i class="bi bi-info-circle"></i> Khalti is currently unavailable.</p>
                        </div>
                    </div>
                </div>
                <aside class="checkout-summary-column">
                    <div class="checkout-summary-card">
                        <h2 class="checkout-summary-title">Order Summary</h2>
                        <div class="checkout-items">
                            <?php foreach ($checkout_items as $item): ?>
                                <?php
                                $item_total = $item['price'] * $item['quantity'];
                                $item_image_path = 'images/' . basename((string) $item['image']);
                                if (empty($item['image'])) { $item_image_path = 'images/default-product.jpg'; }
                                ?>
                                <div class="checkout-item">
                                    <div class="checkout-item-image"><img src="<?= e($item_image_path); ?>" alt="<?= e($item['name']); ?>" onerror="this.onerror=null;this.src='images/default-product.jpg';"></div>
                                    <div class="checkout-item-info">
                                        <h3 class="checkout-item-name"><?= e($item['name']); ?></h3>
                                        <?php if ($item['size'] !== '' || $item['color'] !== '' || $item['sku'] !== ''): ?>
                                            <div class="checkout-item-variant">
                                                <?php if ($item['color'] !== ''): ?><span><strong>Color:</strong> <?= e($item['color']); ?></span><?php endif; ?>
                                                <?php if ($item['size'] !== ''): ?><span><strong>Size:</strong> <?= e($item['size']); ?></span><?php endif; ?>
                                                <?php if ($item['sku'] !== ''): ?><span>SKU: <?= e($item['sku']); ?></span><?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="checkout-item-qty">Qty: <?= (int) $item['quantity']; ?></div>
                                    </div>
                                    <div class="checkout-item-price">
                                        <?php if ($item['discount'] > 0): ?><span class="checkout-item-old">NPR <?= number_format($item['original_price'], 2); ?></span><?php endif; ?>
                                        <span class="checkout-item-current">NPR <?= number_format($item_total, 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="checkout-totals">
                            <div class="checkout-total-row"><span>Subtotal</span><strong>NPR <?= number_format($subtotal, 2); ?></strong></div>
                            <div class="checkout-total-row"><span>Delivery</span><?php if ($delivery_is_free): ?><strong class="free">FREE</strong><?php else: ?><strong>NPR <?= number_format($delivery_charge, 2); ?></strong><?php endif; ?></div>
                            <?php if (!$delivery_is_free): ?>
                                <p class="checkout-help checkout-help-block">Free delivery on orders over <strong>NPR <?= number_format($free_delivery_limit, 0); ?></strong>.</p>
                            <?php else: ?>
                                <div class="checkout-free-note"><i class="bi bi-truck"></i> <span>Congratulations! You qualify for free delivery.</span></div>
                            <?php endif; ?>
                        </div>
                        <div class="checkout-grand-total"><span>Total</span><strong>NPR <?= number_format($total, 2); ?></strong></div>
                        <button type="submit" id="placeOrderBtn" class="checkout-submit-btn"><i class="bi bi-bag-check"></i> Place Order</button>
                        <?php if ($checkout_mode === 'buy_now'): ?>
                            <a href="product_details.php?id=<?= (int) $buy_now_id; ?>" class="checkout-back-btn"><i class="bi bi-arrow-left"></i> Back to Product</a>
                        <?php else: ?>
                            <a href="cart.php" class="checkout-back-btn"><i class="bi bi-arrow-left"></i> Back to Cart</a>
                        <?php endif; ?>
                        <div class="checkout-secure"><i class="bi bi-shield-check"></i> Secure checkout</div>
                    </div>
                </aside>
            </div>
        </form>
    </section>
</main>
<?php include "includes/footer.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const checkoutForm  = document.getElementById("checkoutForm");
    const placeOrderBtn = document.getElementById("placeOrderBtn");
    const paymentSelect = document.getElementById("payment_method");
    if (checkoutForm) {
        checkoutForm.addEventListener("submit", function (e) {
            if (placeOrderBtn) {
                placeOrderBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + (paymentSelect && paymentSelect.value === 'eSewa' ? 'Redirecting to eSewa...' : 'Processing Order...');
            }
        });
    }
});
</script>
</body>
</html>