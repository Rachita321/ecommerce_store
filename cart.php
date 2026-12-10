<?php

/* =========================================================
   GLOWCARE — CART PAGE
   Sephora-inspired layout
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/php/db.php';


/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {

    $_SESSION['redirect_after_login'] = 'cart.php';

    header("Location: login.php?message=login_required");
    exit();
}

$user_id = (int) $_SESSION['user_id'];


/* =========================================================
   COLOR NAME → HEX (for swatches)
========================================================= */

function cartColorToHex(string $name): string
{
    $name = strtolower(trim($name));

    $map = [
        'fair'         => '#fce4d6',
        'fair rosy'    => '#f8d3c8',
        'light'        => '#f5d4c0',
        'light-medium' => '#e8b895',
        'medium'       => '#d4a373',
        'medium-tan'   => '#b78b5f',
        'tan'          => '#a47148',
        'deep'         => '#7d4e32',
        'dark'         => '#5b3a24',
        'rich'         => '#3d2418',
        'beige'        => '#e8d8c0',
        'nude'         => '#e3c1a5',
        'rose'         => '#e6a1a1',
        'pink'         => '#e9a5b3',
        'peach'        => '#f4b393',
        'coral'        => '#ef7b6b',
        'red'          => '#c92b27',
        'berry'        => '#8e2c4e',
        'plum'         => '#7b3f6b',
        'mauve'        => '#b36d8b',
        'brown'        => '#8b5e3c',
        'chocolate'    => '#5c3a21',
        'black'        => '#1a1a1a',
        'white'        => '#ffffff',
        'ivory'        => '#f4efe6',
        'gold'         => '#c9a227',
        'bronze'       => '#a97142',
        'green'        => '#2e7d32',
        'mint'         => '#b2e0c2',
        'olive'        => '#6b7f3a',
    ];

    if (isset($map[$name])) return $map[$name];

    foreach ($map as $key => $hex) {
        if (str_contains($name, $key)) return $hex;
    }

    return '#e5e5e5';
}


/* =========================================================
   FETCH CART ITEMS
========================================================= */

$sql = "
    SELECT
        c.id AS cart_id,
        c.product_id AS cart_product_id,
        c.variant_id AS cart_variant_id,
        c.quantity AS cart_quantity,

        p.id AS product_id,
        p.name AS product_name,
        p.price AS product_price,
        p.discount AS product_discount,
        p.stock AS product_stock,
        p.low_stock AS product_low_stock,
        p.image AS product_image,
        p.status AS product_status,
        p.description AS product_description,

        pv.id AS variant_id,
        pv.sku AS variant_sku,
        pv.size AS variant_size,
        pv.color AS variant_color,
        pv.price AS variant_price,
        pv.discount AS variant_discount,
        pv.stock AS variant_stock,
        pv.low_stock AS variant_low_stock,
        pv.status AS variant_status,

        (
            SELECT vi.image
            FROM variant_images vi
            WHERE vi.variant_id = pv.id
            ORDER BY vi.sort_order ASC, vi.id ASC
            LIMIT 1
        ) AS variant_image

    FROM cart c
    INNER JOIN products p ON p.id = c.product_id
    LEFT JOIN product_variants pv
        ON pv.id = c.variant_id
       AND pv.product_id = c.product_id
    WHERE c.user_id = ?
    ORDER BY c.id DESC
";

$stmt = mysqli_prepare($conn, $sql);

$result      = false;
$query_error = '';

if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $user_id);

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $query_error = mysqli_stmt_error($stmt);
    }
} else {
    $query_error = mysqli_error($conn);
}


/* =========================================================
   PROCESS CART
========================================================= */

$total                 = 0.0;
$has_unavailable_items = false;
$cart_items            = [];

if ($result) {

    while ($row = mysqli_fetch_assoc($result)) {

        $cart_id      = (int) ($row['cart_id'] ?? 0);
        $product_id   = (int) ($row['product_id'] ?? 0);
        $cart_variant = (int) ($row['cart_variant_id'] ?? 0);
        $quantity     = max(1, (int) ($row['cart_quantity'] ?? 1));
        $product_name = trim((string) ($row['product_name'] ?? 'Product'));
        $product_desc = trim((string) ($row['product_description'] ?? ''));

        $product_price    = (float) ($row['product_price'] ?? 0);
        $product_discount = max(0, min(100, (float) ($row['product_discount'] ?? 0)));
        $product_status   = strtolower(trim((string) ($row['product_status'] ?? '')));

        $has_real_variant = ($cart_variant > 0 && !empty($row['variant_id']));

        if ($has_real_variant) {
            $selected_variant_id = $cart_variant;
            $variant_sku         = trim((string) ($row['variant_sku'] ?? ''));
            $variant_size        = trim((string) ($row['variant_size'] ?? ''));
            $variant_color       = trim((string) ($row['variant_color'] ?? ''));
            $variant_price       = (float) ($row['variant_price'] ?? 0);
            $variant_discount    = max(0, min(100, (float) ($row['variant_discount'] ?? 0)));
            $variant_stock       = (int) ($row['variant_stock'] ?? 0);
            $variant_low_stock   = (int) ($row['variant_low_stock'] ?? 5);
            $variant_status      = strtolower(trim((string) ($row['variant_status'] ?? '')));
            $variant_image       = trim((string) ($row['variant_image'] ?? ''));
        } else {
            $selected_variant_id = 0;
            $variant_sku = $variant_size = $variant_color = $variant_status = $variant_image = '';
            $variant_price = 0;
            $variant_discount = 0;
            $variant_stock = 0;
            $variant_low_stock = 5;
        }

        /* Final price */
        if ($selected_variant_id > 0 && $variant_price > 0) {
            $original_price = $variant_price;
            $discount       = $variant_discount > 0 ? $variant_discount : $product_discount;
        } else {
            $original_price = $product_price;
            $discount       = $product_discount;
        }

        $original_price = max(0, (float) $original_price);
        $discount       = max(0, min(100, (float) $discount));
        $price          = calculateFinalPrice($original_price, $discount);

        /* Stock */
        if ($selected_variant_id > 0) {
            $stock     = $variant_stock;
            $low_stock = $variant_low_stock > 0 ? $variant_low_stock : 5;
        } else {
            $stock     = (int) ($row['product_stock'] ?? 0);
            $low_stock = (int) ($row['product_low_stock'] ?? 5);
        }

        /* Availability */
        $item_unavailable       = false;
        $quantity_exceeds_stock = false;

        if ($product_status !== 'active') $item_unavailable = true;
        if ($selected_variant_id > 0 && $variant_status !== 'active') $item_unavailable = true;
        if ($stock <= 0) $item_unavailable = true;
        if ($stock > 0 && $quantity > $stock) {
            $quantity_exceeds_stock = true;
            $item_unavailable = true;
        }
        if ($item_unavailable) $has_unavailable_items = true;

        /* Image */
        $image = ($selected_variant_id > 0 && $variant_image !== '') ? $variant_image : trim((string) ($row['product_image'] ?? ''));
        $image_path = productImagePath($image);

        /* Subtotal */
        $subtotal = round($price * $quantity, 2);
        if (!$item_unavailable) $total += $subtotal;

        $cart_items[] = [
            'cart_id'                => $cart_id,
            'product_id'             => $product_id,
            'product_name'           => $product_name,
            'product_description'    => $product_desc,
            'quantity'               => $quantity,
            'has_variant'            => ($selected_variant_id > 0),
            'variant_size'           => $variant_size,
            'variant_color'          => $variant_color,
            'variant_sku'            => $variant_sku,
            'variant_status'         => $variant_status,
            'original_price'         => $original_price,
            'discount'               => $discount,
            'price'                  => $price,
            'subtotal'               => $subtotal,
            'stock'                  => $stock,
            'quantity_exceeds_stock' => $quantity_exceeds_stock,
            'item_unavailable'       => $item_unavailable,
            'show_low_stock'         => ($stock > 0 && $stock <= $low_stock),
            'image_path'             => $image_path,
        ];
    }
}

$total      = round($total, 2);
$cart_count = count($cart_items);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart | GlowCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/cart.css">
    <link rel="stylesheet" href="css/footer.css">
</head>

<body>

<?php include "includes/header.php"; ?>


<main class="cart-page">

    <!-- =========================================================
         PAGE HEADER
    ========================================================= -->

    <section class="cart-header-section">
        <div class="cart-header-inner">

            <nav class="cart-breadcrumb">
                <a href="index.php">Home</a>
                <span>›</span>
                <span class="current">Shopping Bag</span>
            </nav>

            <h1 class="cart-title">Your Shopping Bag</h1>

            <p class="cart-subtitle">
                <?= $cart_count; ?>
                <?= $cart_count === 1 ? 'item' : 'items'; ?>
                ready for checkout
            </p>

        </div>
    </section>


    <!-- =========================================================
         DATABASE ERROR
    ========================================================= -->

    <?php if ($query_error !== ''): ?>
        <div class="cart-container">
            <div class="cart-error">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>
                    <strong>Database Error</strong>
                    <p><?= e($query_error); ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>


    <!-- =========================================================
         MAIN CONTENT
    ========================================================= -->

    <section class="cart-container">

        <?php if ($cart_count > 0): ?>

            <div class="cart-layout">

                <!-- =====================================
                     LEFT COLUMN: CART ITEMS
                ====================================== -->

                <div class="cart-items-column">

                    <?php foreach ($cart_items as $item): ?>

                        <?php
                        $cart_id                 = $item['cart_id'];
                        $product_name            = $item['product_name'];
                        $product_desc            = $item['product_description'];
                        $quantity                = $item['quantity'];
                        $has_variant             = $item['has_variant'];
                        $variant_size            = $item['variant_size'];
                        $variant_color           = $item['variant_color'];
                        $variant_sku             = $item['variant_sku'];
                        $variant_status          = $item['variant_status'];
                        $original_price          = $item['original_price'];
                        $discount                = $item['discount'];
                        $price                   = $item['price'];
                        $subtotal                = $item['subtotal'];
                        $stock                   = $item['stock'];
                        $quantity_exceeds_stock  = $item['quantity_exceeds_stock'];
                        $item_unavailable        = $item['item_unavailable'];
                        $show_low_stock          = $item['show_low_stock'];
                        $image_path              = $item['image_path'];
                        ?>

                        <article class="cart-item-card <?= $item_unavailable ? 'unavailable' : ''; ?>">

                            <!-- GALLERY: thumbs + main image -->
                            <div class="cart-item-gallery">

                                <div class="cart-item-thumbs">
                                    <button type="button" class="cart-item-thumb active video-thumb">
                                        <img src="<?= e($image_path); ?>" alt="<?= e($product_name); ?>">
                                    </button>
                                </div>

                                <div class="cart-item-main-image">
                                    <img src="<?= e($image_path); ?>"
                                         alt="<?= e($product_name); ?>"
                                         onerror="this.onerror=null;this.src='images/default-product.jpg';">
                                </div>

                            </div>


                            <!-- DETAILS -->
                            <div class="cart-item-info">

                                <!-- RATING STARS -->
                                <div class="cart-item-rating">
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                </div>

                                <!-- TITLE -->
                                <h2 class="cart-item-title"><?= e($product_name); ?></h2>

                                <!-- DESCRIPTION -->
                                <?php if ($product_desc !== ''): ?>
                                    <p class="cart-item-short-desc">
                                        <?= e(mb_substr($product_desc, 0, 140)); ?><?= mb_strlen($product_desc) > 140 ? '…' : ''; ?>
                                    </p>
                                <?php endif; ?>


                                <!-- COLOR BLOCK -->
                                <?php if ($has_variant && $variant_color !== ''): ?>
                                    <div class="cart-variant-block">

                                        <div class="cart-variant-header">
                                            <label class="cart-variant-label">
                                                Color:
                                                <span class="cart-variant-value"><?= e($variant_color); ?></span>
                                            </label>
                                            <div class="cart-view-toggle">
                                                <button type="button" class="active">Grid</button>
                                                <button type="button">List</button>
                                            </div>
                                        </div>

                                        <div class="cart-color-swatches">
                                            <span class="cart-color-swatch selected"
                                                  title="<?= e($variant_color); ?>">
                                                <span class="swatch-inner"
                                                      style="background: <?= e(cartColorToHex($variant_color)); ?>;">
                                                </span>
                                            </span>
                                        </div>

                                    </div>
                                <?php endif; ?>


                                <!-- SIZE BLOCK -->
                                <?php if ($has_variant && $variant_size !== ''): ?>
                                    <div class="cart-variant-block">

                                        <div class="cart-variant-header">
                                            <label class="cart-variant-label">
                                                Size:
                                                <span class="cart-variant-value"><?= e($variant_size); ?></span>
                                            </label>
                                            <div class="cart-view-toggle">
                                                <button type="button" class="active">Grid</button>
                                                <button type="button">List</button>
                                            </div>
                                        </div>

                                        <div class="cart-size-options">
                                            <span class="cart-size-btn selected"><?= e($variant_size); ?></span>
                                        </div>

                                    </div>
                                <?php endif; ?>


                                <!-- SKU -->
                                <?php if ($variant_sku !== ''): ?>
                                    <div class="cart-item-sku">SKU: <?= e($variant_sku); ?></div>
                                <?php endif; ?>


                                <!-- PRICE -->
                                <div class="cart-item-price-block">
                                    <span class="cart-item-price">NPR <?= number_format($price, 2); ?></span>
                                    <?php if ($discount > 0): ?>
                                        <span class="cart-item-old-price">NPR <?= number_format($original_price, 2); ?></span>
                                        <span class="cart-item-discount"><?= number_format($discount, 0); ?>% OFF</span>
                                    <?php endif; ?>
                                </div>


                                <!-- STOCK MESSAGE -->
                                <?php if ($has_variant && $variant_status !== 'active'): ?>
                                    <p class="cart-item-msg error">
                                        <i class="bi bi-x-circle-fill"></i>
                                        This variant is currently unavailable.
                                    </p>
                                <?php elseif ($stock <= 0): ?>
                                    <p class="cart-item-msg error">
                                        <i class="bi bi-x-circle-fill"></i>
                                        Out of stock
                                    </p>
                                <?php elseif ($quantity_exceeds_stock): ?>
                                    <p class="cart-item-msg error">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        Only <?= (int) $stock; ?> available.
                                    </p>
                                <?php elseif ($show_low_stock): ?>
                                    <p class="cart-item-msg warn">
                                        <i class="bi bi-exclamation-circle-fill"></i>
                                        Only <?= (int) $stock; ?> left
                                    </p>
                                <?php else: ?>
                                    <p class="cart-item-msg ok">
                                        <i class="bi bi-check-circle-fill"></i>
                                        In stock
                                    </p>
                                <?php endif; ?>


                                <!-- QUANTITY + ACTIONS -->
                                <div class="cart-item-actions">

                                    <div class="cart-quantity-box">
                                        <?php if ($quantity > 1): ?>
                                            <a href="php/update_cart.php?id=<?= (int) $cart_id; ?>&action=minus"
                                               class="cart-qty-btn" aria-label="Decrease">
                                                <i class="bi bi-dash"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="cart-qty-btn disabled"><i class="bi bi-dash"></i></span>
                                        <?php endif; ?>

                                        <span class="cart-qty-value"><?= (int) $quantity; ?></span>

                                        <?php if ($stock > 0 && !$item_unavailable && $quantity < $stock): ?>
                                            <a href="php/update_cart.php?id=<?= (int) $cart_id; ?>&action=plus"
                                               class="cart-qty-btn" aria-label="Increase">
                                                <i class="bi bi-plus"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="cart-qty-btn disabled"><i class="bi bi-plus"></i></span>
                                        <?php endif; ?>
                                    </div>


                                    <a href="php/remove_from_cart.php?id=<?= (int) $cart_id; ?>"
                                       class="cart-remove-btn"
                                       onclick="return confirm('Remove this item from your cart?');">
                                        <i class="bi bi-trash3"></i>
                                        Remove
                                    </a>


                                    <button type="button"
                                            class="cart-heart-btn <?= $item_unavailable ? 'disabled' : ''; ?>"
                                            title="Save for later">
                                        <i class="bi bi-heart"></i>
                                    </button>

                                </div>


                                <!-- SUBTOTAL -->
                                <div class="cart-item-subtotal">
                                    <span>Subtotal</span>
                                    <strong>NPR <?= number_format($subtotal, 2); ?></strong>
                                </div>


                                <!-- UNAVAILABLE WARNING -->
                                <?php if ($item_unavailable): ?>
                                    <div class="cart-item-warning">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        <span>
                                            <?php if ($quantity_exceeds_stock): ?>
                                                Reduce the quantity — only <?= (int) $stock; ?> available.
                                            <?php elseif ($has_variant && $variant_status !== 'active'): ?>
                                                This variant is unavailable. Please remove it before checkout.
                                            <?php else: ?>
                                                This item is unavailable. Please remove it before checkout.
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                    <!-- CONTINUE SHOPPING -->
                    <a href="products.php" class="cart-continue-btn">
                        <i class="bi bi-arrow-left"></i>
                        Continue Shopping
                    </a>

                </div>


                <!-- =====================================
                     RIGHT: ORDER SUMMARY
                ====================================== -->

                <aside class="cart-summary-column">

                    <div class="cart-summary-box">

                        <h2 class="cart-summary-title">Order Summary</h2>

                        <div class="cart-summary-row">
                            <span>Items (<?= $cart_count; ?>)</span>
                            <strong>NPR <?= number_format($total, 2); ?></strong>
                        </div>

                        <div class="cart-summary-row">
                            <span>Delivery</span>
                            <?php if ($total >= 2999): ?>
                                <strong class="free">FREE</strong>
                            <?php else: ?>
                                <span class="muted">Calculated at checkout</span>
                            <?php endif; ?>
                        </div>

                        <div class="cart-summary-note">
                            <i class="bi bi-truck"></i>
                            <?php if ($total >= 2999): ?>
                                You've unlocked <strong>FREE delivery!</strong>
                            <?php else: ?>
                                Add <strong>NPR <?= number_format(max(0, 2999 - $total), 2); ?></strong>
                                more for <strong>FREE delivery</strong>.
                            <?php endif; ?>
                        </div>

                        <div class="cart-summary-divider"></div>

                        <div class="cart-summary-total">
                            <span>Total</span>
                            <strong>NPR <?= number_format($total, 2); ?></strong>
                        </div>

                        <?php if ($has_unavailable_items): ?>
                            <button type="button" class="cart-checkout-btn" disabled>
                                Fix Cart Items
                            </button>
                            <p class="cart-checkout-note">
                                Please remove unavailable items before checkout.
                            </p>
                        <?php else: ?>
                            <a href="checkout.php" class="cart-checkout-btn">
                                Proceed to Checkout
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        <?php endif; ?>

                        <div class="cart-secure">
                            <i class="bi bi-shield-check"></i>
                            Secure checkout
                        </div>

                    </div>

                </aside>

            </div>

        <?php else: ?>

            <!-- EMPTY STATE -->
            <div class="cart-empty">
                <div class="cart-empty-icon">
                    <i class="bi bi-bag"></i>
                </div>
                <h2>Your Bag is Empty</h2>
                <p>Add some products to get started.</p>
                <a href="products.php" class="cart-empty-btn">
                    Shop Now
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>

        <?php endif; ?>

    </section>

</main>


<?php include "includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>