<?php

/* =========================================================
   GLOWCARE — PRODUCTS LISTING
   Multi-image swipe on hover
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/php/db.php';


/* =========================================================
   FILTERS
========================================================= */

$category     = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search       = trim($_GET['search'] ?? '');
$price        = $_GET['price'] ?? '';
$stockFilter  = $_GET['stock'] ?? '';
$saleFilter   = isset($_GET['sale']) && $_GET['sale'] == '1';
$sort         = $_GET['sort'] ?? 'newest';

$allowedPrices = ['under-500', '500-1000', '1000-2000', '2000-plus'];
$allowedStock  = ['in-stock', 'low-stock', 'out-of-stock'];
$allowedSorts  = ['newest', 'price-low', 'price-high', 'best-selling'];

if (!in_array($price, $allowedPrices, true))       $price = '';
if (!in_array($stockFilter, $allowedStock, true))  $stockFilter = '';
if (!in_array($sort, $allowedSorts, true))         $sort = 'newest';

$user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;


/* =========================================================
   WHERE
========================================================= */

$where = ["products.status = 'Active'"];

if ($category > 0) {
    $where[] = "products.category_id = " . (int) $category;
}

if ($search !== '') {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $where[] = "(
        products.name LIKE '%$search_safe%'
        OR products.description LIKE '%$search_safe%'
        OR products.benefits LIKE '%$search_safe%'
        OR products.ingredients LIKE '%$search_safe%'
        OR products.how_to_use LIKE '%$search_safe%'
    )";
}


/* =========================================================
   EXPRESSIONS (FIXED to use ONLY the products table)
========================================================= */

$basePriceSql = "products.price";

$discountSql = "
    CASE
        WHEN products.discount IS NOT NULL
             AND products.discount > 0
             AND products.discount <= 100
        THEN products.discount
        ELSE 0
    END
";

$finalPriceSql = "
    CASE
        WHEN ($discountSql) > 0
        THEN ($basePriceSql) - (($basePriceSql) * ($discountSql) / 100)
        ELSE ($basePriceSql)
    END
";

$stockSql = "COALESCE(products.stock, 0)";

$lowStockSql = "
    CASE
        WHEN products.low_stock IS NOT NULL AND products.low_stock > 0
        THEN products.low_stock
        ELSE 5
    END
";


/* =========================================================
   FILTERS
========================================================= */

switch ($price) {
    case 'under-500':  $where[] = "($finalPriceSql) < 500"; break;
    case '500-1000':   $where[] = "($finalPriceSql) >= 500 AND ($finalPriceSql) <= 1000"; break;
    case '1000-2000':  $where[] = "($finalPriceSql) > 1000 AND ($finalPriceSql) <= 2000"; break;
    case '2000-plus':  $where[] = "($finalPriceSql) > 2000"; break;
}

switch ($stockFilter) {
    case 'in-stock':     $where[] = "($stockSql) > 0"; break;
    case 'low-stock':    $where[] = "($stockSql) > 0 AND ($stockSql) <= ($lowStockSql)"; break;
    case 'out-of-stock': $where[] = "($stockSql) <= 0"; break;
}

if ($saleFilter) {
    $where[] = "($discountSql) > 0";
}


/* =========================================================
   MAIN QUERY — all gallery images per product
========================================================= */

$sql = "
    SELECT
        products.*,
        categories.name AS category_name,

        ($basePriceSql)  AS display_price,
        ($discountSql)   AS display_discount,
        ($finalPriceSql) AS final_price,
        ($stockSql)      AS display_stock,
        ($lowStockSql)   AS display_low_stock,

        COALESCE(sales.total_sold, 0) AS total_sold,

        CASE
            WHEN $user_id > 0 THEN
                EXISTS (
                    SELECT 1 FROM buy_later bl
                    WHERE bl.user_id = $user_id
                      AND bl.product_id = products.id
                    LIMIT 1
                )
            ELSE 0
        END AS is_wishlisted

    FROM products
    LEFT JOIN categories ON products.category_id = categories.id
    LEFT JOIN (
        SELECT oi.product_id, SUM(oi.quantity) AS total_sold
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        WHERE LOWER(COALESCE(o.status, '')) NOT LIKE '%cancel%'
          AND LOWER(COALESCE(o.payment_status, '')) NOT IN ('failed', 'cancelled')
        GROUP BY oi.product_id
    ) AS sales ON sales.product_id = products.id
    WHERE " . implode(" AND ", $where);

switch ($sort) {
    case 'price-low':    $sql .= " ORDER BY final_price ASC, products.id DESC"; break;
    case 'price-high':   $sql .= " ORDER BY final_price DESC, products.id DESC"; break;
    case 'best-selling': $sql .= " ORDER BY total_sold DESC, products.id DESC"; break;
    default:             $sql .= " ORDER BY products.created_at DESC, products.id DESC"; break;
}

$result      = mysqli_query($conn, $sql);
$query_error = $result ? '' : mysqli_error($conn);


/* =========================================================
   CATEGORY TITLE
========================================================= */

$categoryTitle = 'All Products';

if ($saleFilter) {
    $categoryTitle = 'Sale & Offers';
} elseif ($category > 0) {
    $cat_stmt = mysqli_prepare($conn, "SELECT name FROM categories WHERE id = ? LIMIT 1");
    if ($cat_stmt) {
        mysqli_stmt_bind_param($cat_stmt, 'i', $category);
        mysqli_stmt_execute($cat_stmt);
        $cat_res = mysqli_stmt_get_result($cat_stmt);
        $cat_row = $cat_res ? mysqli_fetch_assoc($cat_res) : null;
        if ($cat_row) $categoryTitle = $cat_row['name'];
        mysqli_stmt_close($cat_stmt);
    }
}

$product_count = $result ? mysqli_num_rows($result) : 0;

$hasFilters = (
    $search !== '' ||
    $category > 0 ||
    $price !== '' ||
    $stockFilter !== '' ||
    $saleFilter ||
    $sort !== 'newest'
);

/* =========================================================
   PRE-FETCH ALL PRODUCT IMAGES (for cards)
========================================================= */

$images_by_product = [];

if ($result && $product_count > 0) {

    /* Build a list of product IDs from the result set */
    $all_rows = [];
    $product_ids = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $all_rows[] = $row;
        $product_ids[] = (int) $row['id'];
    }

    /* Restore pointer to loop through again */
    mysqli_data_seek($result, 0);

    /* Fetch all images in one query */
    if (!empty($product_ids)) {

        $ids_placeholders = implode(',', array_map('intval', $product_ids));

        $img_query = mysqli_query(
            $conn,
            "SELECT product_id, image
             FROM product_images
             WHERE product_id IN ($ids_placeholders)
             ORDER BY product_id ASC, sort_order ASC, id ASC"
        );

        if ($img_query) {
            while ($img_row = mysqli_fetch_assoc($img_query)) {
                $pid = (int) $img_row['product_id'];
                $img = trim((string) $img_row['image']);

                if ($img === '') continue;

                if (!isset($images_by_product[$pid])) {
                    $images_by_product[$pid] = [];
                }

                if (!in_array($img, $images_by_product[$pid], true)) {
                    $images_by_product[$pid][] = $img;
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($categoryTitle); ?> | GlowCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/navbar.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/products.css?v=4">
    <link rel="stylesheet" href="css/footer.css">
    <link rel="stylesheet" href="css/product-subnav.css">
</head>

<body>

<?php include "includes/header.php"; ?>


<nav class="gc-category-nav" aria-label="Product categories">
    <a href="products.php?sale=1" class="gc-sale">SALE</a>
    <a href="products.php?search=gift">GIFTS</a>
    <a href="products.php?search=skincare">SKINCARE</a>
    <a href="products.php?search=hair">HAIRCARE</a>
    <a href="products.php?search=body">BODY CARE</a>
    <a href="skincare_finder.php">SKINCARE FINDER</a>
    <a href="#products-collection">DISCOVER</a>
    <a href="products.php?sale=1">OFFERS</a>

            <!-- NEW BRANDS DROPDOWN -->
        <li class="gc-dropdown">
            <a href="#" class="gc-dropdown-toggle">
                BRANDS <i class="bi bi-chevron-down"></i>
            </a>
            <ul class="gc-dropdown-menu">
                <!-- Replace these with actual brand URLs -->
                <li><a href="products.php?brand=nivea">Nivea</a></li>
                <li><a href="products.php?brand=dior">Dior</a></li>
                <li><a href="products.php?brand=cetaphil">Cetaphil</a></li>
                <li><a href="products.php?brand=the-ordinary">The Ordinary</a></li>
                <li><a href="products.php?brand=cerave">CeraVe</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a href="products.php?brand=all" style="font-weight: 600; color: #2e7d32;">Shop All Brands &rarr;</a></li>
            </ul>
        </li>
        <!-- END BRANDS DROPDOWN -->
</nav>


<main class="products-page">

    <div class="products-header" id="products-collection">
        <div class="products-heading">
            <span class="products-subtitle">GLOWCARE COLLECTION</span>
            <h1>Our Products</h1>
            <p>Explore our carefully selected collection of skincare and beauty products.</p>
        </div>
    </div>


    <div class="products-toolbar">
        <form action="products.php" method="GET" class="product-filter-form">

            <?php if ($category > 0) { ?>
                <input type="hidden" name="category" value="<?= $category; ?>">
            <?php } ?>

            <?php if ($saleFilter) { ?>
                <input type="hidden" name="sale" value="1">
            <?php } ?>

            <div class="search-row">
                <div class="search-input-wrapper">
                    <i class="bi bi-search"></i>
                    <input type="text" name="search" value="<?= e($search); ?>"
                           placeholder="Search by name, benefits, ingredients..."
                           autocomplete="off">
                </div>
                <button type="submit" class="search-btn">
                    <i class="bi bi-search"></i> Search
                </button>
            </div>

            <div class="filter-row">

                <div class="filter-group">
                    <label for="price"><i class="bi bi-cash-coin"></i> Price</label>
                    <select name="price" id="price">
                        <option value="">All Prices</option>
                        <option value="under-500" <?= $price === 'under-500' ? 'selected' : ''; ?>>Under NPR 500</option>
                        <option value="500-1000"  <?= $price === '500-1000'  ? 'selected' : ''; ?>>NPR 500 – 1,000</option>
                        <option value="1000-2000" <?= $price === '1000-2000' ? 'selected' : ''; ?>>NPR 1,000 – 2,000</option>
                        <option value="2000-plus" <?= $price === '2000-plus' ? 'selected' : ''; ?>>NPR 2,000+</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="stock"><i class="bi bi-box-seam"></i> Availability</label>
                    <select name="stock" id="stock">
                        <option value="">All Products</option>
                        <option value="in-stock"     <?= $stockFilter === 'in-stock'     ? 'selected' : ''; ?>>In Stock</option>
                        <option value="low-stock"    <?= $stockFilter === 'low-stock'    ? 'selected' : ''; ?>>Low Stock</option>
                        <option value="out-of-stock" <?= $stockFilter === 'out-of-stock' ? 'selected' : ''; ?>>Out of Stock</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="sort"><i class="bi bi-sort-down"></i> Sort By</label>
                    <select name="sort" id="sort">
                        <option value="newest"       <?= $sort === 'newest'       ? 'selected' : ''; ?>>Newest</option>
                        <option value="price-low"    <?= $sort === 'price-low'    ? 'selected' : ''; ?>>Price: Low → High</option>
                        <option value="price-high"   <?= $sort === 'price-high'   ? 'selected' : ''; ?>>Price: High → Low</option>
                        <option value="best-selling" <?= $sort === 'best-selling' ? 'selected' : ''; ?>>Best Selling</option>
                    </select>
                </div>

                <button type="submit" class="filter-btn">
                    <i class="bi bi-funnel"></i> Apply Filters
                </button>

                <?php if ($hasFilters) { ?>
                    <a href="products.php" class="clear-filters">
                        <i class="bi bi-x-circle"></i> Clear All
                    </a>
                <?php } ?>

            </div>
        </form>
    </div>


    <div class="products-info">
        <div class="category-title">
            <span class="category-icon"><i class="bi bi-grid"></i></span>
            <span><?= e($categoryTitle); ?></span>
        </div>

        <?php if ($product_count > 0) { ?>
            <div class="product-count">
                <?= $product_count; ?> <?= $product_count === 1 ? 'Product' : 'Products'; ?>
            </div>
        <?php } ?>
    </div>


    <?php if ($query_error !== '') { ?>
        <div class="alert alert-danger">
            <strong>Database Error:</strong> <?= e($query_error); ?>
        </div>
    <?php } ?>


    <div class="product-container">

        <?php if ($result && $product_count > 0): ?>

            <?php while ($product = mysqli_fetch_assoc($result)): ?>

                <?php
                $product_id    = (int) $product['id'];
                $product_name  = trim($product['name'] ?? '');
                $product_price = (float) ($product['display_price'] ?? 0);
                $discount      = (float) ($product['display_discount'] ?? 0);

                if ($discount < 1 || $discount > 100) $discount = 0;

                $final_price     = (float) ($product['final_price'] ?? $product_price);
                $final_price     = round($final_price, 2);
                $product_stock   = (int) ($product['display_stock'] ?? 0);
                $low_stock_limit = (int) ($product['display_low_stock'] ?? 5);

                if ($low_stock_limit <= 0) $low_stock_limit = 5;

                $liked = !empty($product['is_wishlisted']);

                /* ---------------------------------------------
                   BUILD THE IMAGE LIST
                --------------------------------------------- */
                $card_images = $images_by_product[$product_id] ?? [];

                /* Ensure main product image is first */
                if (!empty($product['image'])) {
                    $main_img = trim((string) $product['image']);
                    if ($main_img !== '' && !in_array($main_img, $card_images, true)) {
                        array_unshift($card_images, $main_img);
                    }
                }

                /* Fallback if no images at all */
                if (empty($card_images)) {
                    $card_images[] = 'default-product.jpg';
                }

                /* Limit to max 4 images for performance */
                $card_images = array_slice($card_images, 0, 4);

                $image_count = count($card_images);
                ?>

                <article class="product-card"
                         data-image-count="<?= $image_count; ?>">

                    <button type="button"
                            class="wishlist <?= $liked ? 'liked' : ''; ?>"
                            data-product-id="<?= $product_id; ?>"
                            title="<?= $liked ? 'Remove from Wishlist' : 'Save for Later'; ?>">
                        <i class="bi <?= $liked ? 'bi-heart-fill' : 'bi-heart'; ?>"></i>
                    </button>


                    <?php if ($discount > 0): ?>
                        <span class="discount-badge">
                            <?= e(rtrim(rtrim(number_format($discount, 2, '.', ''), '0'), '.')); ?>% OFF
                        </span>
                    <?php endif; ?>


                    <!-- =========================================
                         MULTI-IMAGE SWIPE
                    ========================================== -->
                    <div class="product-image"
                         data-total="<?= $image_count; ?>">

                        <?php foreach ($card_images as $i => $img): ?>
                            <img
                                class="product-img"
                                src="<?= e(productImagePath($img)); ?>"
                                alt="<?= e($product_name); ?> image <?= $i + 1; ?>"
                                data-index="<?= $i; ?>"
                                loading="<?= $i === 0 ? 'eager' : 'lazy'; ?>"
                                onerror="this.onerror=null;this.src='images/default-product.jpg';"
                            >
                        <?php endforeach; ?>


                        <!-- Dot indicators (only if 2+ images) -->
                        <?php if ($image_count > 1): ?>
                            <div class="product-dots">
                                <?php for ($d = 0; $d < $image_count; $d++): ?>
                                    <span class="dot <?= $d === 0 ? 'active' : ''; ?>"
                                          data-dot-index="<?= $d; ?>"></span>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>

                    </div>


                    <div class="product-content">

                        <?php if (!empty($product['category_name'])): ?>
                            <span class="product-category"><?= e($product['category_name']); ?></span>
                        <?php endif; ?>

                        <h3 class="product-name"><?= e($product_name); ?></h3>

                        <div class="product-price">
                            <?php if ($discount > 0): ?>
                                <span class="original-price">NPR <?= number_format($product_price, 2); ?></span>
                                <span class="discounted-price">NPR <?= number_format($final_price, 2); ?></span>
                            <?php else: ?>
                                <span class="normal-price">NPR <?= number_format($final_price, 2); ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if ($product_stock <= 0): ?>
                            <div class="stock out-stock">
                                <i class="bi bi-circle-fill"></i> Out of Stock
                            </div>
                        <?php elseif ($product_stock <= $low_stock_limit): ?>
                            <div class="stock low-stock">
                                <i class="bi bi-circle-fill"></i> Low Stock (<?= $product_stock; ?>)
                            </div>
                        <?php else: ?>
                            <div class="stock in-stock">
                                <i class="bi bi-circle-fill"></i> In Stock (<?= $product_stock; ?>)
                            </div>
                        <?php endif; ?>

                    </div>


                    <div class="product-actions">

                        <a href="product_details.php?id=<?= $product_id; ?>" class="view-btn">
                            <i class="bi bi-eye"></i> View
                        </a>

                        <?php if ($product_stock > 0): ?>
                            <a href="php/add_to_cart.php?product_id=<?= $product_id; ?>&quantity=1" class="cart-btn">
                                <i class="bi bi-bag-plus"></i> Add
                            </a>
                        <?php else: ?>
                            <button type="button" class="out-btn" disabled>
                                <i class="bi bi-bag-x"></i> Out of Stock
                            </button>
                        <?php endif; ?>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="no-products">
                <div class="no-products-icon">
                    <i class="bi bi-search"></i>
                </div>
                <h3>No Products Found</h3>

                <?php if ($search !== ''): ?>
                    <p>We couldn't find any products matching <strong>"<?= e($search); ?>"</strong>.</p>
                    <a href="products.php<?= $category > 0 ? '?category=' . $category : ''; ?>" class="browse-btn">
                        <i class="bi bi-arrow-left"></i> View All Products
                    </a>
                <?php elseif ($saleFilter): ?>
                    <p>There are currently no products on sale.</p>
                    <a href="products.php" class="browse-btn">
                        <i class="bi bi-arrow-left"></i> View All Products
                    </a>
                <?php elseif ($price !== ''): ?>
                    <p>No products match the selected price range.</p>
                    <a href="products.php" class="browse-btn">
                        <i class="bi bi-arrow-left"></i> View All Products
                    </a>
                <?php elseif ($stockFilter !== ''): ?>
                    <p>No products match the selected availability filter.</p>
                    <a href="products.php" class="browse-btn">
                        <i class="bi bi-arrow-left"></i> View All Products
                    </a>
                <?php else: ?>
                    <p>There are currently no products available in this category.</p>
                    <a href="products.php" class="browse-btn">Browse All Products</a>
                <?php endif; ?>
            </div>

        <?php endif; ?>

    </div>

</main>


<?php include "includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
/* =========================================================
   SWIPE / CYCLE IMAGES ON HOVER
========================================================= */
document.addEventListener('DOMContentLoaded', function () {

    const CYCLE_INTERVAL = 900;   /* ms between image changes */
    const CARD_HOVER_DELAY = 200; /* small delay before cycling starts */

    document.querySelectorAll('.product-card').forEach(function (card) {

        const imageWrapper = card.querySelector('.product-image');
        if (!imageWrapper) return;

        const images = imageWrapper.querySelectorAll('.product-img');
        const dots   = imageWrapper.querySelectorAll('.dot');
        const total  = images.length;

        if (total <= 1) return;   /* nothing to cycle */

        let currentIndex = 0;
        let cycleTimer   = null;
        let hoverDelayTimer = null;


        /* -----------------------------------------
           SHOW IMAGE AT INDEX
        ----------------------------------------- */
        function showImage(index) {

            images.forEach(function (img, i) {
                img.classList.toggle('active', i === index);
            });

            dots.forEach(function (dot, i) {
                dot.classList.toggle('active', i === index);
            });

            currentIndex = index;
        }


        /* -----------------------------------------
           START CYCLING
        ----------------------------------------- */
        function startCycle() {

            stopCycle();

            cycleTimer = setInterval(function () {
                let next = (currentIndex + 1) % total;
                showImage(next);
            }, CYCLE_INTERVAL);
        }


        /* -----------------------------------------
           STOP CYCLING
        ----------------------------------------- */
        function stopCycle() {

            if (cycleTimer) {
                clearInterval(cycleTimer);
                cycleTimer = null;
            }

            if (hoverDelayTimer) {
                clearTimeout(hoverDelayTimer);
                hoverDelayTimer = null;
            }
        }


        /* -----------------------------------------
           MOUSE ENTER
        ----------------------------------------- */
        card.addEventListener('mouseenter', function () {

            hoverDelayTimer = setTimeout(function () {
                startCycle();
            }, CARD_HOVER_DELAY);
        });


        /* -----------------------------------------
           MOUSE LEAVE — RESET TO FIRST IMAGE
        ----------------------------------------- */
        card.addEventListener('mouseleave', function () {

            stopCycle();
            showImage(0);
        });


        /* -----------------------------------------
           TOUCH SUPPORT (mobile swipe)
        ----------------------------------------- */
        let touchStartX = 0;
        let touchEndX   = 0;

        imageWrapper.addEventListener('touchstart', function (e) {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        imageWrapper.addEventListener('touchend', function (e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });

        function handleSwipe() {

            const diff = touchStartX - touchEndX;

            if (Math.abs(diff) < 30) return;   /* too small, ignore */

            if (diff > 0) {
                /* Swipe left → next */
                let next = (currentIndex + 1) % total;
                showImage(next);
            } else {
                /* Swipe right → prev */
                let prev = (currentIndex - 1 + total) % total;
                showImage(prev);
            }
        }


        /* -----------------------------------------
           INITIAL STATE
        ----------------------------------------- */
        showImage(0);
    });
});


/* =========================================================
   WISHLIST
========================================================= */
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.wishlist').forEach(function (button) {

        button.addEventListener('click', function () {

            if (this.dataset.loading === 'true') return;

            const productId = this.dataset.productId;
            if (!productId) return;

            const icon = this.querySelector('i');

            this.dataset.loading = 'true';
            this.disabled = true;

            fetch('save_for_later.php?id=' + encodeURIComponent(productId), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {

                if (!data.success) {
                    if (data.redirect) window.location.href = data.redirect;
                    return;
                }

                if (data.saved) {
                    button.classList.add('liked');
                    icon.classList.remove('bi-heart');
                    icon.classList.add('bi-heart-fill');
                    button.title = 'Remove from Wishlist';
                } else {
                    button.classList.remove('liked');
                    icon.classList.remove('bi-heart-fill');
                    icon.classList.add('bi-heart');
                    button.title = 'Save for Later';
                }
            })
            .catch(function (err) { console.error(err); })
            .finally(function () {
                button.dataset.loading = 'false';
                button.disabled = false;
            });
        });
    });
});
</script>

</body>

</html>