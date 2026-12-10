<?php

/* =========================================================
   GLOWCARE — PRODUCT DETAILS
   Matches edit_product.php data structure
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/php/db.php';


/* =========================================================
   COLOR NAME → HEX MAP
========================================================= */

function colorToHex(string $name): string
{
    $name = strtolower(trim($name));

    /* Handle comma-separated colors — use first one */
    if (str_contains($name, ',')) {
        $parts = array_map('trim', explode(',', $name));
        $name = $parts[0] ?? '';
    }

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
        'blue'         => '#1a6ecc',
        'purple'       => '#7b3f6b',
        'orange'       => '#e87722',
        'yellow'       => '#e8c722',
        'silver'       => '#c0c0c0',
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
   PRODUCT ID
========================================================= */

$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($product_id <= 0) {
    header("Location: products.php");
    exit();
}

$user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;


/* =========================================================
   FETCH PRODUCT
========================================================= */

$stmt = $conn->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.id = ? AND p.status = 'Active'
    LIMIT 1
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header("Location: products.php");
    exit();
}


/* =========================================================
   BASIC PRODUCT INFO
========================================================= */

$product_name  = $product['name'] ?? 'Product';
$base_price    = (float) ($product['price'] ?? 0);
$base_discount = (float) ($product['discount'] ?? 0);
$base_stock    = (int)   ($product['stock'] ?? 0);
$base_sku      = $product['sku'] ?? '';
$product_image = !empty($product['image']) ? trim($product['image']) : 'default-product.jpg';


/* =========================================================
   GALLERY
========================================================= */

$product_images = [];
if (!empty($product_image)) $product_images[] = $product_image;

$image_stmt = $conn->prepare("
    SELECT image FROM product_images
    WHERE product_id = ?
    ORDER BY sort_order ASC, id ASC
");
$image_stmt->bind_param("i", $product_id);
$image_stmt->execute();
$image_result = $image_stmt->get_result();

while ($img = $image_result->fetch_assoc()) {
    $img_name = trim((string) ($img['image'] ?? ''));
    if ($img_name !== '' && !in_array($img_name, $product_images, true)) {
        $product_images[] = $img_name;
    }
}
$image_stmt->close();

if (empty($product_images)) $product_images[] = 'default-product.jpg';


/* =========================================================
   FETCH VARIANTS
========================================================= */

$variant_stmt = $conn->prepare("
    SELECT id, product_id, sku, size, color, price, discount, stock, low_stock, status
    FROM product_variants
    WHERE product_id = ? AND status = 'Active'
    ORDER BY id ASC
");
$variant_stmt->bind_param("i", $product_id);
$variant_stmt->execute();
$variant_result = $variant_stmt->get_result();

$all_variants = [];
while ($v = $variant_result->fetch_assoc()) {
    $all_variants[] = $v;
}
$variant_stmt->close();


/* =========================================================
   FETCH ALL VARIANT IMAGES
========================================================= */

$variant_images_by_id = [];
if (!empty($all_variants)) {
    $variant_ids  = array_map(fn($v) => (int) $v['id'], $all_variants);
    $placeholders = implode(',', array_fill(0, count($variant_ids), '?'));
    $types        = str_repeat('i', count($variant_ids));

    $img_stmt = $conn->prepare("
        SELECT variant_id, image
        FROM variant_images
        WHERE variant_id IN ($placeholders)
        ORDER BY variant_id ASC, sort_order ASC, id ASC
    ");

    if ($img_stmt) {
        $img_stmt->bind_param($types, ...$variant_ids);
        $img_stmt->execute();
        $img_result = $img_stmt->get_result();

        while ($img_row = $img_result->fetch_assoc()) {
            $vid = (int) $img_row['variant_id'];
            $img = trim((string) ($img_row['image'] ?? ''));
            if ($img === '') continue;
            if (!isset($variant_images_by_id[$vid])) $variant_images_by_id[$vid] = [];
            if (!in_array($img, $variant_images_by_id[$vid], true)) $variant_images_by_id[$vid][] = $img;
        }
        $img_stmt->close();
    }
}


/* =========================================================
   BUILD VARIANTS
========================================================= */

$variants = [];
foreach ($all_variants as $v) {
    $vid = (int) $v['id'];
    $images = $variant_images_by_id[$vid] ?? [];
    if (empty($images)) $images = $product_images;

    $v['id']        = $vid;
    $v['price']     = (float) ($v['price'] ?? 0);
    $v['discount']  = (float) ($v['discount'] ?? 0);
    $v['stock']     = (int)   ($v['stock'] ?? 0);
    $v['low_stock'] = (int)   ($v['low_stock'] ?? 5);
    if ($v['low_stock'] <= 0) $v['low_stock'] = 5;
    $v['images'] = array_values($images);
    $variants[] = $v;
}

$has_variants = !empty($variants);


/* =========================================================
   INITIAL VALUES
   FIX: Default to the main product price (306.00) 
   rather than the first variant (400.07).
========================================================= */

$selected_variant = null;

// We explicitly set the display to the base product values by default.
$display_price    = $base_price;
$display_discount = $base_discount;
$display_stock    = $base_stock;
$display_sku      = $base_sku;
$initial_images   = $product_images;

// Only use a variant's data if we actively want to (e.g., if the user selects it).
// But for the initial page load, we keep the base product price.
$initial_size = '';
$initial_color = '';
$initial_variant_id = 0;

if (empty($initial_images)) $initial_images = ['default-product.jpg'];

$initial_low_stock = 5;
$display_final_price = calculateFinalPrice($display_price, $display_discount);


/* =========================================================
   RATING
========================================================= */

$average_rating = 0;
$review_count   = 0;

$rating_stmt = $conn->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE product_id = ?");
$rating_stmt->bind_param("i", $product_id);
$rating_stmt->execute();
$rating_data = $rating_stmt->get_result()->fetch_assoc();
$rating_stmt->close();

if ($rating_data) {
    $average_rating = (float) ($rating_data['avg_rating'] ?? 0);
    $review_count   = (int)   ($rating_data['cnt'] ?? 0);
}


/* =========================================================
   WISHLIST
========================================================= */

$is_saved = false;
if ($user_id > 0) {
    $save_stmt = $conn->prepare("SELECT id FROM buy_later WHERE user_id = ? AND product_id = ? LIMIT 1");
    $save_stmt->bind_param("ii", $user_id, $product_id);
    $save_stmt->execute();
    $is_saved = $save_stmt->get_result()->num_rows > 0;
    $save_stmt->close();
}


/* =========================================================
   PURCHASE / REVIEW CHECKS
========================================================= */

$has_purchased     = false;
$already_reviewed  = false;
$purchase_order_id = 0;

if ($user_id > 0) {
    $purchase_stmt = $conn->prepare("
        SELECT o.id AS order_id
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        WHERE o.user_id = ? AND oi.product_id = ? AND o.status NOT IN ('Cancelled', 'Failed')
        ORDER BY o.id DESC LIMIT 1
    ");
    $purchase_stmt->bind_param("ii", $user_id, $product_id);
    $purchase_stmt->execute();
    $purchase_row = $purchase_stmt->get_result()->fetch_assoc();
    if ($purchase_row) {
        $has_purchased     = true;
        $purchase_order_id = (int) $purchase_row['order_id'];
    }
    $purchase_stmt->close();

    $review_check_stmt = $conn->prepare("SELECT id FROM reviews WHERE user_id = ? AND product_id = ? LIMIT 1");
    $review_check_stmt->bind_param("ii", $user_id, $product_id);
    $review_check_stmt->execute();
    $already_reviewed = $review_check_stmt->get_result()->num_rows > 0;
    $review_check_stmt->close();
}


/* =========================================================
   PRODUCT CONTENT
========================================================= */

$description = $product['description'] ?? '';
$benefits    = $product['benefits'] ?? '';
$ingredients = $product['ingredients'] ?? '';
$how_to_use  = $product['how_to_use'] ?? '';


/* =========================================================
   VARIANT OPTIONS
========================================================= */

$sizes  = [];
$colors = [];

foreach ($variants as $v) {
    $s = trim((string) ($v['size'] ?? ''));
    $c = trim((string) ($v['color'] ?? ''));

    if ($s !== '') {
        $sizeParts = array_map('trim', explode(',', $s));
        foreach ($sizeParts as $part) {
            if ($part !== '' && !in_array($part, $sizes, true)) $sizes[] = $part;
        }
    }

    if ($c !== '') {
        $colorParts = array_map('trim', explode(',', $c));
        foreach ($colorParts as $part) {
            if ($part !== '' && !in_array($part, $colors, true)) $colors[] = $part;
        }
    }
}


/* =========================================================
   STAR RENDERER
========================================================= */

function renderStars($rating)
{
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) $html .= '<i class="bi bi-star-fill"></i>';
        elseif ($rating >= ($i - 0.5)) $html .= '<i class="bi bi-star-half"></i>';
        else $html .= '<i class="bi bi-star"></i>';
    }
    return $html;
}


/* =========================================================
   JS DATA
========================================================= */

$js_product_images = array_values($product_images);
$js_initial_images = array_values($initial_images);

$js_variants = [];
foreach ($variants as $v) {
    $copy = $v;
    $vSizeParts  = array_map('trim', explode(',', (string) ($v['size'] ?? '')));
    $vColorParts = array_map('trim', explode(',', (string) ($v['color'] ?? '')));
    $copy['size']  = $vSizeParts[0] ?? '';
    $copy['color'] = $vColorParts[0] ?? '';
    $copy['images'] = array_map('productImagePath', $copy['images']);
    $js_variants[] = $copy;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($product_name); ?> | GlowCare</title>
    <meta name="description" content="<?= e(mb_substr(strip_tags($description), 0, 160)); ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/product_details.css">
    <link rel="stylesheet" href="css/footer.css">
</head>

<body>

<?php include "includes/header.php"; ?>

<main class="product-details-page">

<section class="product-breadcrumb-section">
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="products.php">Products</a></li>
                <?php if (!empty($product['category_name'])): ?>
                    <li class="breadcrumb-item">
                        <a href="products.php?category=<?= (int) $product['category_id']; ?>"><?= e($product['category_name']); ?></a>
                    </li>
                <?php endif; ?>
                <li class="breadcrumb-item active" aria-current="page"><?= e($product_name); ?></li>
            </ol>
        </nav>
    </div>
</section>

<section class="product-main-section">
    <div class="product-main-grid">
        <div class="product-gallery">
            <div class="gallery-layout">
                <div class="product-thumbnails" id="productThumbnails">
                    <?php foreach ($initial_images as $index => $image): ?>
                        <button type="button" class="product-thumbnail <?= $index === 0 ? 'active video-thumb' : ''; ?>" data-index="<?= $index; ?>" aria-label="View image <?= $index + 1; ?>">
                            <img src="<?= e(productImagePath($image)); ?>" alt="<?= e($product_name); ?> image <?= $index + 1; ?>" onerror="this.onerror=null;this.src='images/default-product.jpg';">
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="product-main-image-wrapper">
                    <div id="productImageCarousel" class="carousel slide" data-bs-ride="false">
                        <div class="carousel-inner" id="productCarouselInner">
                            <?php foreach ($initial_images as $index => $image): ?>
                                <div class="carousel-item <?= $index === 0 ? 'active' : ''; ?>">
                                    <div class="main-product-image-box">
                                        <?php if ($display_discount > 0): ?>
                                            <span class="product-image-discount">-<?= e(rtrim(rtrim(number_format($display_discount, 2), '0'), '.')); ?>%</span>
                                        <?php endif; ?>
                                        <img src="<?= e(productImagePath($image)); ?>" class="main-product-image" alt="<?= e($product_name); ?>" onerror="this.onerror=null;this.src='images/default-product.jpg';">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <button class="carousel-control-prev product-carousel-control" type="button" data-bs-target="#productImageCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon"></span><span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next product-carousel-control" type="button" data-bs-target="#productImageCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon"></span><span class="visually-hidden">Next</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="product-information">
            <?php if (!empty($product['category_name'])): ?>
                <div class="product-category"><?= e($product['category_name']); ?></div>
            <?php endif; ?>

            <h1 class="product-title"><?= e($product_name); ?></h1>

            <div class="product-rating-row">
                <div class="product-rating-stars"><?= renderStars($average_rating); ?></div>
                <span class="product-rating-number"><?= number_format($average_rating, 1); ?></span>
                <a href="#reviews" class="product-review-count"><?= $review_count; ?> <?= $review_count == 1 ? 'Review' : 'Reviews'; ?></a>
            </div>

            <div class="product-price-area">
                <span class="product-current-price" id="productCurrentPrice">NPR <?= number_format($display_final_price, 2); ?></span>
                <?php if ($display_discount > 0): ?>
                    <span class="product-old-price" id="productOldPrice">NPR <?= number_format($display_price, 2); ?></span>
                    <span class="product-discount-badge" id="productDiscountBadge"><?= e(rtrim(rtrim(number_format($display_discount, 2), '0'), '.')); ?>% OFF</span>
                <?php else: ?>
                    <span class="product-old-price d-none" id="productOldPrice"></span>
                    <span class="product-discount-badge d-none" id="productDiscountBadge"></span>
                <?php endif; ?>
            </div>

            <?php if (!empty($description)): ?>
                <div class="product-short-description"><?= nl2br(e($description)); ?></div>
            <?php endif; ?>

            <?php if ($has_variants): ?>
                <div class="product-variants-area">
                    <?php if (!empty($colors)): ?>
                        <div class="variant-option-group">
                            <div class="variant-group-header">
                                <label class="variant-label">Color: <span id="selectedColorLabel"><?= e($initial_color); ?></span></label>
                                <div class="variant-view-toggle" data-target="colorSwatches">
                                    <button type="button" class="active" data-view="grid">Grid</button>
                                    <button type="button" data-view="list">List</button>
                                </div>
                            </div>
                            <div class="color-swatches" id="colorSwatches">
                                <?php foreach ($colors as $color): ?>
                                    <button type="button" class="color-swatch <?= $color === $initial_color ? 'selected' : ''; ?>" data-color="<?= e($color); ?>" aria-label="Color: <?= e($color); ?>" title="<?= e($color); ?>">
                                        <span class="swatch-inner" style="background: <?= e(colorToHex($color)); ?>;"></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($sizes)): ?>
                        <div class="variant-option-group">
                            <div class="variant-group-header">
                                <label class="variant-label">Size: <span id="selectedSizeLabel"><?= e($initial_size); ?></span></label>
                                <div class="variant-view-toggle" data-target="sizeOptions">
                                    <button type="button" class="active" data-view="grid">Grid</button>
                                    <button type="button" data-view="list">List</button>
                                </div>
                            </div>
                            <div class="size-options" id="sizeOptions">
                                <?php foreach ($sizes as $size): ?>
                                    <button type="button" class="size-option <?= $size === $initial_size ? 'selected' : ''; ?>" data-size="<?= e($size); ?>">
                                        <?= e($size); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="product-stock-area" id="productStockArea">
                <?php if ($display_stock <= 0): ?>
                    <span class="stock-status out-of-stock"><i class="bi bi-x-circle-fill"></i> Out of Stock</span>
                <?php elseif ($display_stock <= $initial_low_stock): ?>
                    <span class="stock-status low-stock"><i class="bi bi-exclamation-circle-fill"></i> Only <?= $display_stock; ?> left</span>
                <?php else: ?>
                    <span class="stock-status in-stock"><i class="bi bi-check-circle-fill"></i> In Stock</span>
                <?php endif; ?>
            </div>

            <div class="product-sku" id="productSku">
                <?php if (!empty($display_sku)): ?>SKU: <span><?= e($display_sku); ?></span><?php endif; ?>
            </div>

            <div class="product-action-area">
                <div class="quantity-box">
                    <button type="button" class="quantity-btn" id="quantityMinus"><i class="bi bi-dash"></i></button>
                    <input type="number" id="productQuantity" value="1" min="1" max="<?= max(1, $display_stock); ?>">
                    <button type="button" class="quantity-btn" id="quantityPlus"><i class="bi bi-plus"></i></button>
                </div>

                <button type="button" class="add-to-cart-btn" id="addToCartBtn" <?= $display_stock <= 0 ? 'disabled' : ''; ?>>
                    <i class="bi bi-bag-plus"></i> Add to Cart
                </button>

                <div class="buy-later-wrapper">
                    <button type="button" id="buyLaterBtn" class="save-product-btn <?= $is_saved ? 'saved' : ''; ?>" data-product-id="<?= $product_id; ?>" title="<?= $is_saved ? 'Remove from Wishlist' : 'Save for Later'; ?>">
                        <i class="bi <?= $is_saved ? 'bi-heart-fill' : 'bi-heart'; ?>"></i>
                    </button>
                </div>
            </div>

            <button type="button" class="buy-now-btn" id="buyNowBtn" <?= $display_stock <= 0 ? 'disabled' : ''; ?>>
                <i class="bi bi-lightning-fill"></i> Buy Now
            </button>

            <div class="product-info-tabs">
                <div class="accordion" id="productInfoAccordion">
                    <?php if (!empty($benefits)): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#benefitsCollapse"><i class="bi bi-stars"></i> Benefits</button></h2>
                            <div id="benefitsCollapse" class="accordion-collapse collapse show"><div class="accordion-body"><?= nl2br(e($benefits)); ?></div></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($ingredients)): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#ingredientsCollapse"><i class="bi bi-flower1"></i> Ingredients</button></h2>
                            <div id="ingredientsCollapse" class="accordion-collapse collapse"><div class="accordion-body"><?= nl2br(e($ingredients)); ?></div></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($how_to_use)): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#howToUseCollapse"><i class="bi bi-hand-index-thumb"></i> How to Use</button></h2>
                            <div id="howToUseCollapse" class="accordion-collapse collapse"><div class="accordion-body"><?= nl2br(e($how_to_use)); ?></div></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="product-reviews-section" id="reviews">
    <div class="reviews-heading">
        <span class="section-small-title">Customer Feedback</span>
        <h2>Reviews &amp; Ratings</h2>
    </div>

    <div class="reviews-summary">
        <div class="reviews-score">
            <strong><?= number_format($average_rating, 1); ?></strong>
            <div class="summary-stars"><?= renderStars($average_rating); ?></div>
            <span><?= $review_count; ?> <?= $review_count == 1 ? 'review' : 'reviews'; ?></span>
        </div>

        <?php if ($user_id > 0 && $has_purchased && !$already_reviewed): ?>
            <button type="button" class="write-review-btn" id="showReviewFormBtn"><i class="bi bi-pencil-square"></i> Write a Review</button>
        <?php elseif ($user_id > 0 && $already_reviewed): ?>
            <span class="review-already-text"><i class="bi bi-check-circle-fill"></i> You have already reviewed this product.</span>
        <?php elseif ($user_id > 0 && !$has_purchased): ?>
            <span class="review-info-text"><i class="bi bi-info-circle"></i> Purchase this product to write a review.</span>
        <?php else: ?>
            <a href="login.php?redirect=product_details.php?id=<?= $product_id; ?>#reviews" class="write-review-btn"><i class="bi bi-box-arrow-in-right"></i> Login to Review</a>
        <?php endif; ?>
    </div>

    <?php if ($user_id > 0 && $has_purchased && !$already_reviewed): ?>
        <div class="inline-review-form" id="inlineReviewForm" style="display: none;">
            <div class="review-form-header">
                <div>
                    <span class="section-small-title">Share Your Experience</span>
                    <h3>Write a Review</h3>
                </div>
                <button type="button" class="close-review-form" id="closeReviewFormBtn" aria-label="Close"><i class="bi bi-x-lg"></i></button>
            </div>
            <form action="submit_review.php" method="POST" class="review-form">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $product_id; ?>">
                <input type="hidden" name="order_id" value="<?= (int) $purchase_order_id; ?>">
                <div class="review-form-group">
                    <label>Your Rating</label>
                    <div class="rating-input" id="ratingInput">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="rating" value="<?= $i; ?>" id="rating<?= $i; ?>" <?= $i === 5 ? 'required' : ''; ?>>
                            <label for="rating<?= $i; ?>" title="<?= $i; ?> Stars"><i class="bi bi-star-fill"></i></label>
                        <?php endfor; ?>
                    </div>
                    <span class="rating-label" id="ratingLabel">Select your rating</span>
                </div>
                <div class="review-form-group">
                    <label for="reviewText">Your Review</label>
                    <textarea name="comment" id="reviewText" rows="5" maxlength="1000" placeholder="Tell us about your experience..." required></textarea>
                    <div class="review-character-count"><span id="reviewCharCount">0</span> / 1000</div>
                </div>
                <div class="review-form-actions">
                    <button type="button" class="cancel-review-btn" id="cancelReviewBtn">Cancel</button>
                    <button type="submit" class="submit-review-btn"><i class="bi bi-send"></i> Submit Review</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="review-list">
        <?php
        $review_stmt = $conn->prepare("SELECT r.*, u.name, u.profile_image FROM reviews r LEFT JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC");
        $review_stmt->bind_param("i", $product_id);
        $review_stmt->execute();
        $review_result = $review_stmt->get_result();
        ?>
        <?php if ($review_result->num_rows > 0): ?>
            <?php while ($review = $review_result->fetch_assoc()): ?>
                <article class="review-card">
                    <div class="review-user">
                        <?php
                        $review_image_file = basename(trim((string) ($review['profile_image'] ?? '')));
                        $review_image_path = $review_image_file !== '' ? 'uploads/' . rawurlencode($review_image_file) : 'images/default-user.png';
                        ?>
                        <img src="<?= e($review_image_path); ?>" alt="<?= e($review['name'] ?? 'Customer'); ?>" class="review-profile-image" onerror="this.onerror=null;this.src='images/default-user.png';">
                        <div>
                            <strong><?= e($review['name'] ?? 'Customer'); ?></strong>
                            <div class="review-stars"><?= renderStars((float) $review['rating']); ?></div>
                        </div>
                    </div>
                    <div class="review-content">
                        <?php if (!empty($review['comment'])): ?>
                            <p><?= nl2br(e($review['comment'])); ?></p>
                        <?php elseif (!empty($review['review'])): ?>
                            <p><?= nl2br(e($review['review'])); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($review['created_at'])): ?>
                            <small><?= date('M d, Y', strtotime($review['created_at'])); ?></small>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-reviews">
                <i class="bi bi-chat-square-heart"></i>
                <h3>No reviews yet</h3>
                <p>Be the first customer to share your experience.</p>
            </div>
        <?php endif; ?>
        <?php $review_stmt->close(); ?>
    </div>
</section>
</main>

<?php include "includes/footer.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const showBtn     = document.getElementById('showReviewFormBtn');
    const closeBtn    = document.getElementById('closeReviewFormBtn');
    const cancelBtn   = document.getElementById('cancelReviewBtn');
    const reviewForm  = document.getElementById('inlineReviewForm');
    const reviewText  = document.getElementById('reviewText');
    const charCount   = document.getElementById('reviewCharCount');
    const ratingLabel = document.getElementById('ratingLabel');

    if (showBtn && reviewForm) {
        showBtn.addEventListener('click', function () {
            reviewForm.style.display = 'block';
            reviewForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
    function closeReviewForm() { if (reviewForm) reviewForm.style.display = 'none'; }
    if (closeBtn)  closeBtn.addEventListener('click', closeReviewForm);
    if (cancelBtn) cancelBtn.addEventListener('click', closeReviewForm);

    if (reviewText && charCount) {
        reviewText.addEventListener('input', function () { charCount.textContent = reviewText.value.length; });
    }

    document.querySelectorAll('.rating-input input').forEach(function (input) {
        input.addEventListener('change', function () {
            const labels = { 1: '1 Star', 2: '2 Stars', 3: '3 Stars', 4: '4 Stars', 5: '5 Stars' };
            if (ratingLabel) ratingLabel.textContent = labels[this.value];
        });
    });
});

const productId         = <?= (int) $product_id; ?>;
const hasVariants       = <?= $has_variants ? 'true' : 'false'; ?>;
const productVariants   = <?= json_encode($js_variants, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
const baseProductImages = <?= json_encode($js_product_images, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

const baseProduct = {
    id:        <?= (int) $product_id; ?>,
    price:     <?= json_encode($base_price); ?>,
    discount:  <?= json_encode($base_discount); ?>,
    stock:     <?= json_encode($base_stock); ?>,
    low_stock: 5,
    sku:       <?= json_encode($base_sku); ?>,
    image:     <?= json_encode(productImagePath($product_image)); ?>
};

let selectedSize      = <?= json_encode($initial_size); ?>;
let selectedColor     = <?= json_encode($initial_color); ?>;
let selectedVariantId = <?= (int) $initial_variant_id; ?>;
let currentStock      = <?= (int) $display_stock; ?>;
let currentLowStock   = <?= (int) $initial_low_stock; ?>;

const carouselElement      = document.getElementById('productImageCarousel');
const carouselInner        = document.getElementById('productCarouselInner');
const thumbnailsContainer  = document.getElementById('productThumbnails');
const currentPriceElement  = document.getElementById('productCurrentPrice');
const oldPriceElement      = document.getElementById('productOldPrice');
const discountBadgeElement = document.getElementById('productDiscountBadge');
const stockArea            = document.getElementById('productStockArea');
const skuElement           = document.getElementById('productSku');
const quantityInput        = document.getElementById('productQuantity');
const addToCartButton      = document.getElementById('addToCartBtn');
const buyNowButton         = document.getElementById('buyNowBtn');
const quantityMinus        = document.getElementById('quantityMinus');
const quantityPlus         = document.getElementById('quantityPlus');

let productCarousel = null;

function createCarousel() {
    if (!carouselElement) return;
    if (productCarousel) { productCarousel.dispose(); productCarousel = null; }
    productCarousel = new bootstrap.Carousel(carouselElement, { interval: false, ride: false, touch: true, wrap: true });
}

function formatPrice(value) {
    return Number(value).toLocaleString('en-NP', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function calculateFinalPriceJS(price, discount) {
    price    = Number(price) || 0;
    discount = Number(discount) || 0;
    if (discount > 0) return Math.max(0, price - (price * discount / 100));
    return price;
}

function getImageUrl(image) {
    if (!image) return 'images/default-product.jpg';
    image = String(image).trim().replace(/\\/g, '/');
    if (image.startsWith('http://') || image.startsWith('https://') || image.startsWith('data:image/')) return image;
    image = image.replace(/^\/+/, '');
    if (image.startsWith('ecommerce_store/')) image = image.substring('ecommerce_store/'.length);
    if (image.startsWith('images/')) return image;
    if (image.startsWith('uploads/products/') || image.startsWith('uploads/')) return 'images/' + image.split('/').pop();
    return 'images/' + image.split('/').pop();
}

function cleanImages(images) {
    if (!Array.isArray(images)) images = [];
    const cleaned = [];
    images.forEach(function (image) {
        if (!image) return;
        image = String(image).trim();
        if (!image) return;
        if (!cleaned.includes(image)) cleaned.push(image);
    });
    if (cleaned.length === 0) cleaned.push('images/default-product.jpg');
    return cleaned;
}

function updateImages(images) {
    images = cleanImages(images);
    if (!carouselInner || !thumbnailsContainer) return;
    if (productCarousel) { productCarousel.dispose(); productCarousel = null; }
    carouselInner.innerHTML = '';
    thumbnailsContainer.innerHTML = '';

    images.forEach(function (image, index) {
        const imageUrl = getImageUrl(image);
        const carouselItem = document.createElement('div');
        carouselItem.className = 'carousel-item' + (index === 0 ? ' active' : '');
        const imageBox = document.createElement('div');
        imageBox.className = 'main-product-image-box';
        const imgEl = document.createElement('img');
        imgEl.className = 'main-product-image';
        imgEl.src = imageUrl;
        imgEl.alt = <?= json_encode($product_name); ?> + ' image ' + (index + 1);
        imgEl.loading = index === 0 ? 'eager' : 'lazy';
        imgEl.onerror = function () {
            if (this.dataset.fallback === '1') return;
            this.dataset.fallback = '1';
            this.src = 'images/default-product.jpg';
        };
        imageBox.appendChild(imgEl);
        carouselItem.appendChild(imageBox);
        carouselInner.appendChild(carouselItem);

        const thumb = document.createElement('button');
        thumb.type = 'button';
        thumb.className = 'product-thumbnail' + (index === 0 ? ' active' : '') + (index === 0 ? ' video-thumb' : '');
        thumb.dataset.index = index;
        thumb.setAttribute('aria-label', 'View image ' + (index + 1));
        const thumbImg = document.createElement('img');
        thumbImg.src = imageUrl;
        thumbImg.alt = 'Thumbnail ' + (index + 1);
        thumbImg.loading = 'lazy';
        thumbImg.onerror = function () {
            if (this.dataset.fallback === '1') return;
            this.dataset.fallback = '1';
            this.src = 'images/default-product.jpg';
        };
        thumb.appendChild(thumbImg);
        thumbnailsContainer.appendChild(thumb);
    });

    if (carouselElement) {
        carouselElement.querySelectorAll('.product-carousel-control').forEach(function (control) {
            control.style.display = images.length > 1 ? '' : 'none';
        });
    }

    thumbnailsContainer.querySelectorAll('.product-thumbnail').forEach(function (button) {
        button.addEventListener('click', function () {
            const index = Number(this.dataset.index);
            if (!productCarousel) createCarousel();
            if (productCarousel) productCarousel.to(index);
            updateActiveThumbnail(index);
        });
    });
    createCarousel();
}

function updateActiveThumbnail(index) {
    if (!thumbnailsContainer) return;
    thumbnailsContainer.querySelectorAll('.product-thumbnail').forEach(function (button, buttonIndex) {
        button.classList.toggle('active', buttonIndex === index);
    });
}

function updatePriceDisplay(price, discount) {
    price    = Number(price) || 0;
    discount = Number(discount) || 0;
    const finalPrice = calculateFinalPriceJS(price, discount);

    if (currentPriceElement) currentPriceElement.textContent = 'NPR ' + formatPrice(finalPrice);

    if (discount > 0) {
        if (oldPriceElement) { oldPriceElement.textContent = 'NPR ' + formatPrice(price); oldPriceElement.classList.remove('d-none'); }
        if (discountBadgeElement) { discountBadgeElement.textContent = Number(discount).toFixed(0) + '% OFF'; discountBadgeElement.classList.remove('d-none'); }
    } else {
        if (oldPriceElement) { oldPriceElement.textContent = ''; oldPriceElement.classList.add('d-none'); }
        if (discountBadgeElement) { discountBadgeElement.textContent = ''; discountBadgeElement.classList.add('d-none'); }
    }
}

function updateStockDisplay(stock, lowStock) {
    stock    = Number(stock) || 0;
    lowStock = Number(lowStock) || 5;
    currentStock    = stock;
    currentLowStock = lowStock;
    if (!stockArea) return;

    if (stock <= 0) {
        stockArea.innerHTML = '<span class="stock-status out-of-stock"><i class="bi bi-x-circle-fill"></i> Out of Stock</span>';
    } else if (stock <= lowStock) {
        stockArea.innerHTML = '<span class="stock-status low-stock"><i class="bi bi-exclamation-circle-fill"></i> Only ' + stock + ' left</span>';
    } else {
        stockArea.innerHTML = '<span class="stock-status in-stock"><i class="bi bi-check-circle-fill"></i> In Stock</span>';
    }

    if (quantityInput) {
        quantityInput.max = Math.max(1, stock);
        let qty = parseInt(quantityInput.value, 10) || 1;
        if (stock <= 0) quantityInput.value = 1;
        else if (qty > stock) quantityInput.value = stock;
        else if (qty < 1) quantityInput.value = 1;
    }
    updateActionButtons();
}

function updateSku(sku) {
    if (!skuElement) return;
    if (sku) skuElement.innerHTML = 'SKU: <span>' + escapeHtml(sku) + '</span>';
    else skuElement.innerHTML = '';
}

function escapeHtml(value) {
    return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function findSelectedVariant() {
    if (!hasVariants || !Array.isArray(productVariants)) return null;
    let match = productVariants.find(function (variant) {
        const vSize  = String(variant.size  || '').trim();
        const vColor = String(variant.color || '').trim();
        const sizeOk  = !selectedSize  || vSize  === selectedSize;
        const colorOk = !selectedColor || vColor === selectedColor;
        return sizeOk && colorOk;
    });
    if (match) return match;

    if (selectedColor) {
        match = productVariants.find(function (variant) { return String(variant.color || '').trim() === selectedColor; });
        if (match) return match;
    }
    if (selectedSize) {
        match = productVariants.find(function (variant) { return String(variant.size || '').trim() === selectedSize; });
        if (match) return match;
    }
    return null;
}

function updateProductInformation() {
    if (!hasVariants) {
        updatePriceDisplay(baseProduct.price, baseProduct.discount);
        updateStockDisplay(baseProduct.stock, baseProduct.low_stock);
        updateSku(baseProduct.sku);
        updateImages(baseProductImages);
        selectedVariantId = 0;
        return;
    }

    const variant = findSelectedVariant();
    if (!variant) {
        updatePriceDisplay(baseProduct.price, baseProduct.discount);
        updateStockDisplay(baseProduct.stock, baseProduct.low_stock);
        updateSku(baseProduct.sku);
        updateImages(baseProductImages);
        selectedVariantId = 0;
        return;
    }

    selectedVariantId = Number(variant.id);
    updatePriceDisplay(Number(variant.price || 0), Number(variant.discount || 0));
    updateStockDisplay(Number(variant.stock || 0), Number(variant.low_stock || 5));
    updateSku(variant.sku || '');

    const vImages = Array.isArray(variant.images) && variant.images.length > 0 ? variant.images : baseProductImages;
    updateImages(vImages);
}

function updateActionButtons() {
    const qty = parseInt(quantityInput ? quantityInput.value : 1, 10) || 1;
    const validQty = qty >= 1 && qty <= currentStock;
    const available = currentStock > 0 && validQty;
    if (addToCartButton) addToCartButton.disabled = !available;
    if (buyNowButton)    buyNowButton.disabled    = !available;
}

document.querySelectorAll('.color-swatch').forEach(function (button) {
    button.addEventListener('click', function () {
        if (this.classList.contains('disabled')) return;
        selectedColor = this.dataset.color || '';
        document.querySelectorAll('.color-swatch').forEach(function (item) { item.classList.remove('selected'); });
        this.classList.add('selected');
        const colorLabel = document.getElementById('selectedColorLabel');
        if (colorLabel) colorLabel.textContent = selectedColor;
        updateProductInformation();
    });
});

document.querySelectorAll('.size-option').forEach(function (button) {
    button.addEventListener('click', function () {
        selectedSize = this.dataset.size || '';
        document.querySelectorAll('.size-option').forEach(function (item) { item.classList.remove('selected'); });
        this.classList.add('selected');
        const sizeLabel = document.getElementById('selectedSizeLabel');
        if (sizeLabel) sizeLabel.textContent = selectedSize;
        updateProductInformation();
    });
});

document.querySelectorAll('.variant-view-toggle').forEach(function (toggle) {
    const targetId = toggle.dataset.target;
    const target = document.getElementById(targetId);
    if (!target) return;
    toggle.querySelectorAll('button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const view = this.dataset.view;
            toggle.querySelectorAll('button').forEach(function (b) { b.classList.remove('active'); });
            this.classList.add('active');
            if (view === 'list') target.classList.add('list-view');
            else target.classList.remove('list-view');
        });
    });
});

if (quantityMinus) {
    quantityMinus.addEventListener('click', function () {
        let qty = parseInt(quantityInput.value, 10) || 1;
        qty--; if (qty < 1) qty = 1;
        quantityInput.value = qty;
        updateActionButtons();
    });
}

if (quantityPlus) {
    quantityPlus.addEventListener('click', function () {
        let qty = parseInt(quantityInput.value, 10) || 1;
        qty++; if (qty > currentStock) qty = currentStock;
        if (qty < 1) qty = 1;
        quantityInput.value = qty;
        updateActionButtons();
    });
}

if (quantityInput) {
    quantityInput.addEventListener('input', function () {
        let qty = parseInt(this.value, 10) || 1;
        if (qty < 1) qty = 1;
        if (currentStock > 0 && qty > currentStock) qty = currentStock;
        this.value = qty;
        updateActionButtons();
    });
}

if (carouselElement) {
    carouselElement.addEventListener('slid.bs.carousel', function (event) { updateActiveThumbnail(event.to); });
}

if (addToCartButton) {
    addToCartButton.addEventListener('click', function () {
        if (currentStock <= 0) return;
        const qty = parseInt(quantityInput.value, 10) || 1;
        if (qty < 1 || qty > currentStock) { alert('You cannot add more than the available stock.'); return; }
        const params = new URLSearchParams();
        params.append('product_id', productId);
        params.append('quantity', qty);
        if (selectedVariantId > 0) params.append('variant_id', selectedVariantId);
        window.location.href = 'php/add_to_cart.php?' + params.toString();
    });
}

if (buyNowButton) {
    buyNowButton.addEventListener('click', function () {
        if (currentStock <= 0) return;
        const qty = parseInt(quantityInput.value, 10) || 1;
        if (qty < 1 || qty > currentStock) { alert('You cannot purchase more than the available stock.'); return; }
        const params = new URLSearchParams();
        params.append('id', productId);
        params.append('quantity', qty);
        if (selectedVariantId > 0) params.append('variant_id', selectedVariantId);
        window.location.href = 'checkout.php?' + params.toString();
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const buyLaterBtn = document.getElementById('buyLaterBtn');
    if (!buyLaterBtn) return;
    buyLaterBtn.addEventListener('click', function () {
        if (this.dataset.loading === 'true') return;
        const pid  = this.dataset.productId;
        const icon = this.querySelector('i');
        this.dataset.loading = 'true';
        this.style.pointerEvents = 'none';
        fetch('save_for_later.php?id=' + encodeURIComponent(pid), {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store'
        })
        .then(function (response) { return response.json(); })
        .then(function (data) {
            if (!data.success) { if (data.redirect) window.location.href = data.redirect; return; }
            if (data.saved) {
                buyLaterBtn.classList.add('saved');
                icon.classList.remove('bi-heart');
                icon.classList.add('bi-heart-fill');
                buyLaterBtn.title = 'Remove from Wishlist';
            } else {
                buyLaterBtn.classList.remove('saved');
                icon.classList.remove('bi-heart-fill');
                icon.classList.add('bi-heart');
                buyLaterBtn.title = 'Save for Later';
            }
        })
        .catch(function (err) { console.error('Wishlist error:', err); })
        .finally(function () { buyLaterBtn.dataset.loading = 'false'; buyLaterBtn.style.pointerEvents = ''; });
    });
});

updateImages(<?= json_encode(array_map('productImagePath', $js_initial_images), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>);
updateActionButtons();
</script>

</body>
</html>